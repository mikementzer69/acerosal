<?php

namespace App\Http\Controllers\Inventario;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

use App\Models\Inventario\Compra;
use App\Models\Inventario\CompraProducto;
use App\Models\Inventario\CompraCosto;
use App\Models\Inventario\CompraFamilia;
use App\Models\Inventario\Proveedor;
use App\Models\Inventario\Familia;
use App\Models\Inventario\Costos;
use App\Models\Inventario\Producto;
use App\Models\Inventario\Lote;
use App\Models\Inventario\Pieza;
use App\Models\Inventario\CompraBorrador;
use App\Models\Inventario\InventarioBorrador;
use App\Services\SimpleXlsxExporter;
use Barryvdh\DomPDF\Facade\Pdf;

class CompraController extends Controller
{
    public function anular($id)
    {
        $idEmpresa = session('idEmpresa');

        $compra = Compra::where('id_empresa', $idEmpresa)->findOrFail($id);

        if ((int) $compra->eliminado === 1) {
            return redirect()->back()->with('error', 'Esta compra ya se encuentra anulada.');
        }

        // VALIDACIÓN ESTRICTA: Solo se pueden anular compras que NO hayan sido descargadas a bodega
        $tieneLotes = Lote::where('id_compra', $compra->id_compra)
            ->where('id_empresa', $idEmpresa)
            ->where('eliminado', 0)
            ->exists();

        $tieneMovimientos = Schema::hasTable('movimientos_inventario')
            && DB::table('movimientos_inventario')
                ->where('id_compra', $compra->id_compra)
                ->where('id_empresa', $idEmpresa)
                ->exists();

        if ($tieneLotes || $tieneMovimientos || (int) ($compra->nueva_compra ?? 1) === 0) {
            return redirect()->back()->with(
                'error',
                'No se puede anular esta compra porque ya fue descargada a bodega / inventario.'
            );
        }

        try {
            DB::transaction(function () use ($compra, $idEmpresa) {
                $compra->eliminado = 1;
                $compra->nueva_compra = 0;
                if (Schema::hasColumn('compras', 'estado')) {
                    $compra->estado = 'ANULADA';
                }
                $compra->save();

                foreach (['compra_producto', 'compra_familia', 'compra_costo'] as $tabla) {
                    if (Schema::hasTable($tabla) && Schema::hasColumn($tabla, 'eliminado')) {
                        DB::table($tabla)
                            ->where('id_compra', $compra->id_compra)
                            ->where('id_empresa', $idEmpresa)
                            ->update(['eliminado' => 1]);
                    }
                }

                if (Schema::hasTable('inventario_borradores')) {
                    DB::table('inventario_borradores')
                        ->where('id_compra', $compra->id_compra)
                        ->where('id_empresa', $idEmpresa)
                        ->delete();
                }
            });

            return redirect()->route('compras.index')->with(
                'success',
                "Compra #{$compra->numero_factura} anulada correctamente."
            );
        } catch (\Throwable $e) {
            Log::error('Error anulando compra #' . $id . ': ' . $e->getMessage());
            return redirect()->back()->with('error', 'No se pudo anular la compra: ' . $e->getMessage());
        }
    }

    public function show($id)
    {
        $compra = Compra::with([
            'proveedor',
            'compraProductos.producto',
            'compraCostos.costo',
            'compraFamilias.familia'
        ])
        ->where('id_empresa', session('idEmpresa')) // 🔐 Filtro de seguridad
        ->findOrFail($id);

        return view('compras.show', compact('compra'));
    }

    public function detalle($id)
    {
        $compra = Compra::with([
            'proveedor',
            'productos.producto',
            'costos.costo',
            'familias.familia'
        ])
        ->where('id_empresa', session('idEmpresa')) // 🔐 Filtro de seguridad
        ->findOrFail($id);

        return view('compras.detalle', compact('compra'));
    }

    public function index(Request $request)
    {
        $idEmpresa = session('idEmpresa');
        $query = Compra::with('proveedor')
            ->withCount(['lotes as lotes_activos_count' => function ($q) use ($idEmpresa) {
                $q->where('id_empresa', $idEmpresa)->where('eliminado', 0);
            }])
            ->where('id_empresa', $idEmpresa)
            ->orderBy('fecha_ingreso', 'desc')
            ->orderBy('id_compra', 'desc');

        if ($request->filled('busqueda')) {
            $busqueda = trim($request->busqueda);
            $query->where(function ($q) use ($busqueda) {
                $q->where('numero_factura', 'like', "%{$busqueda}%")
                  ->orWhereHas('proveedor', function ($qp) use ($busqueda) {
                      $qp->where('nombre', 'like', "%{$busqueda}%");
                  });
            });
        }

        $compras = $query->paginate(15)->withQueryString();

        $borradores = CompraBorrador::where('id_usuario', session('idUsuario'))
            ->where('id_empresa', $idEmpresa)
            ->get();

        return view('compras.index', compact('compras', 'borradores'));
    }

    public function create(Request $request)
    {
        // 🔐 Filtramos los catálogos por empresa (excepto familias que es global)
        $proveedores = Proveedor::where('eliminado', 0)
            ->orderBy('nombre')
            ->get();

        $familias = Familia::where('id_empresa', session('idEmpresa'))->where('inactivo', 0)->orderBy('nombre')->get();

        $costos = Costos::where('inactivo', 0)
            ->orderBy('nombre')
            ->get();

        $draftJson = null;
        $idBorrador = null;

        if ($request->has('draft')) {
            $borrador = CompraBorrador::where('id_borrador', $request->draft)
                ->where('id_usuario', session('idUsuario'))
                ->where('id_empresa', session('idEmpresa'))
                ->first();
            
            if ($borrador) {
                $draftJson = $borrador->datos_json;
                $idBorrador = $borrador->id_borrador;
            }
        }

        return view('compras.crear', compact('proveedores', 'familias', 'costos', 'draftJson', 'idBorrador'));
    }

    public function guardarBorrador(Request $request)
    {
        $idUsuario = session('idUsuario');
        $idEmpresa = session('idEmpresa');
        $datos = $request->datos;
        $idBorrador = $datos['id_borrador'] ?? null;

        if ($idBorrador) {
            CompraBorrador::where('id_borrador', $idBorrador)
                ->where('id_usuario', $idUsuario)
                ->where('id_empresa', $idEmpresa)
                ->update(['datos_json' => json_encode($datos)]);
                
            return response()->json(['success' => true, 'id_borrador' => $idBorrador]);
        } else {
            $borrador = CompraBorrador::create([
                'id_usuario' => $idUsuario,
                'id_empresa' => $idEmpresa,
                'datos_json' => json_encode($datos)
            ]);
            
            return response()->json(['success' => true, 'id_borrador' => $borrador->id_borrador]);
        }
    }

    public function eliminarBorrador(Request $request, $id)
    {
        $idUsuario = session('idUsuario');
        $idEmpresa = session('idEmpresa');

        CompraBorrador::where('id_borrador', $id)
            ->where('id_usuario', $idUsuario)
            ->where('id_empresa', $idEmpresa)
            ->delete();

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['success' => true]);
        }
        
        return redirect()->back()->with('success', 'Borrador descartado correctamente.');
    }

    public function store(Request $request)
    {
        $request->validate([
            'id_proveedor'           => 'required|integer',
            'tipo_facturacion'       => 'required|string',
            'numero_factura'         => 'nullable|string',
            'fecha_ingreso'          => 'required|date',
            'fecha_emision_factura'  => 'required|date',
            'tasa_cambio'            => 'required|numeric',
        ]);

        if (!$request->has('familias_seleccionadas') || !$request->has('id_producto')) {
            return back()->with('error', 'Debe seleccionar familias y productos.')->withInput();
        }

        // ✨ MAGO: Si eligieron múltiple y no llenaron el campo factura general, le ponemos un comodín.
        $numeroFacturaGeneral = $request->numero_factura;
        if ($request->tipo_facturacion == 'multiple') {
            $numeroFacturaGeneral = 'FACTURAS MÚLTIPLES';
        } elseif (empty($numeroFacturaGeneral)) {
             return back()->with('error', 'El número de factura general es obligatorio.')->withInput();
        }

        DB::beginTransaction();

        try {
            // A. CREAR ENCABEZADO (Con sello de empresa)
            $compra = Compra::create([
                'id_proveedor'           => $request->id_proveedor,
                'id_empresa'             => session('idEmpresa'),
                'numero_factura'         => $numeroFacturaGeneral,
                'fecha_ingreso'          => $request->fecha_ingreso,
                'fecha_emision_factura'  => $request->fecha_emision_factura,
                'tasa_cambio'            => $request->tasa_cambio,
                'peso_total_libras'      => 0,
                'peso_total_kg'          => 0,
                'total_costos_adicionales' => 0,
                'costos_adicionales_libra' => 0,
                'importe_total_factura'  => 0,
                'total_factura'          => 0,
                'nueva_compra'           => 1,
            ]);

            $totalKG = 0; $totalLB = 0; $totalEU = 0; $totalUSD = 0;
            $productosPorFamilia = [];
            $productosProcesados = 0;

            // B. PROCESAR PRODUCTOS
            for ($i = 0; $i < count($request->id_producto); $i++) {
                if (!$request->id_producto[$i]) continue;
                
                $productosProcesados++;

                $idProd = $request->id_producto[$i];
                $idFam  = $request->familia_producto[$i];
                $kg     = floatval($request->peso_kg[$i]);
                $lb     = floatval($request->peso_lb[$i]);
                $cant   = floatval($request->cantidad[$i]);
                $usd    = floatval($request->importe_usd[$i]);

                $eu     = isset($request->importe_eur[$i]) ? floatval($request->importe_eur[$i]) : 0;
                $p_eu   = isset($request->precio_kg_eur[$i]) ? floatval($request->precio_kg_eur[$i]) : 0;

                CompraProducto::create([
                    'id_compra'      => $compra->id_compra,
                    'id_producto'    => $idProd,
                    'cantidad'       => $cant,
                    'precio_kg_eu'   => $p_eu,
                    'precio_kg_usd'  => $request->precio_kg_usd[$i],
                    'peso_kg'        => $kg,
                    'peso_libra'     => $lb,
                    'importe_eu'     => $eu,
                    'importe_dolares'=> $usd,
                    'id_empresa'     => session('idEmpresa'),
                    'id_usuario'     => session('idUsuario'),
                ]);

                $totalKG += $kg; $totalLB += $lb; $totalEU += $eu; $totalUSD += $usd;

                if (!isset($productosPorFamilia[$idFam])) {
                    $productosPorFamilia[$idFam] = ['kg' => 0, 'lb' => 0, 'eur' => 0, 'usd' => 0, 'cantidad' => 0];
                }
                $productosPorFamilia[$idFam]['kg'] += $kg;
                $productosPorFamilia[$idFam]['lb'] += $lb;
                $productosPorFamilia[$idFam]['eur'] += $eu;
                $productosPorFamilia[$idFam]['usd'] += $usd;
                $productosPorFamilia[$idFam]['cantidad'] += $cant;
            }

            if ($productosProcesados === 0) {
                throw new \Exception("No se procesó ningún producto válido. Asegúrese de haber seleccionado un producto de la lista (verifique que existan productos en esta empresa).");
            }

            // C. COSTOS ADICIONALES
            $totalCostosUSD = 0;
            if ($request->has('valor_usd')) {
                for ($j = 0; $j < count($request->valor_usd); $j++) {
                    if (empty($request->id_costo[$j])) continue;

                    $vUSD = floatval($request->valor_usd[$j]);
                    $totalCostosUSD += $vUSD;

                    CompraCosto::create([
                        'id_compra' => $compra->id_compra,
                        'id_costo'  => $request->id_costo[$j],
                        'valor_usd' => $vUSD,
                        'valor_eu'  => $request->valor_eu[$j] ?? 0,
                        'id_empresa' => session('idEmpresa'),
                        'id_usuario' => session('idUsuario')
                    ]);
                }
            }

            // D. CÁLCULOS POR FAMILIA
            $costoPorLibra = $totalLB > 0 ? ($totalCostosUSD / $totalLB) : 0;
            foreach ($productosPorFamilia as $idF => $v) {
                $pLB = $v['lb'];
                $iUSD = $v['usd'];
                $pCIF = $pLB > 0 ? ($iUSD / $pLB) : 0;
                $pBodega = $pCIF + $costoPorLibra;

                $facturaFamilia = $numeroFacturaGeneral;
                if ($request->tipo_facturacion == 'multiple' && isset($request->factura_familia[$idF])) {
                    $facturaFamilia = $request->factura_familia[$idF];
                }

                CompraFamilia::create([
                    'id_compra'              => $compra->id_compra,
                    'id_familia'             => $idF,
                    'numero_factura'         => $facturaFamilia, // ✨ MAGO: NUEVO CAMPO. ¡Asegurate de agregarlo a la migración/base de datos!
                    'cantidad_total'         => $v['cantidad'],
                    'peso_total_kg'          => $v['kg'],
                    'peso_total_libras'      => $pLB,
                    'importe_total_eu'       => $v['eur'],
                    'importe_total_dolares'  => $iUSD,
                    'precio_cif'             => $pCIF,
                    'precio_unitario_bodega' => $pBodega,
                    'total_familia'          => $pBodega * $pLB,
                    'id_empresa'             => session('idEmpresa'),
                    'id_usuario'             => session('idUsuario'),
                ]);
            }

            // E. ACTUALIZAR TOTALES
            $compra->update([
                'peso_total_libras'        => $totalLB,
                'peso_total_kg'            => $totalKG,
                'total_costos_adicionales' => $totalCostosUSD,
                'costos_adicionales_libra' => $costoPorLibra,
                'importe_total_factura'    => $totalUSD,
                'total_factura'            => $totalUSD + $totalCostosUSD,
            ]);

            // F. ELIMINAR BORRADOR (Si venía de un borrador)
            if ($request->has('id_borrador') && !empty($request->id_borrador)) {
                CompraBorrador::where('id_borrador', $request->id_borrador)
                    ->where('id_usuario', session('idUsuario'))
                    ->where('id_empresa', session('idEmpresa'))
                    ->delete();
            }

            DB::commit();
            return redirect()->route('compras.index')->with('success', 'Compra registrada correctamente.');

        } catch (\Exception $ex) {
            DB::rollback();
            Log::error("Error en Compra Store: " . $ex->getMessage());
            return back()->with('error', 'Error al procesar la compra: ' . $ex->getMessage())->withInput();
        }
    }

    public function productosPorFamilia($id)
    {
        $productos = Producto::where('id_familia', $id)
            ->where('id_empresa', session('idEmpresa')) // 🔐 Blindaje Empresa
            ->where('eliminado', 0)
            ->get(['id_producto', 'descripcion', 'milimetros', 'pulgadas', 'codigo', 'peso_lb_mts']);

        $respuesta = $productos->map(function($p) {
            return [
                'id_producto' => $p->id_producto,
                'descripcion' => $p->descripcion,
                'peso_lb_mts' => (float) $p->peso_lb_mts,
                'milimetros'  => $p->milimetros,
                'pulgadas'    => $p->pulgadas,
            ];
        });

        return response()->json($respuesta);
    }

    /**
     * Devuelve el peso_lb_mts (y medidas) vigentes de una lista de productos
     * para recalcular compras en borrador sin recargar la página.
     */
    public function pesosProductos(Request $request)
    {
        $ids = array_values(array_unique(array_filter(
            (array) $request->input('ids', []),
            fn($v) => is_numeric($v) && (int) $v > 0
        )));

        if (empty($ids)) {
            return response()->json(['success' => true, 'productos' => new \stdClass()]);
        }

        $productos = Producto::where('id_empresa', session('idEmpresa'))
            ->whereIn('id_producto', $ids)
            ->get(['id_producto', 'descripcion', 'peso_lb_mts', 'milimetros', 'pulgadas'])
            ->keyBy('id_producto')
            ->map(function ($p) {
                return [
                    'id_producto' => (int) $p->id_producto,
                    'descripcion' => $p->descripcion,
                    'peso_lb_mts' => (float) $p->peso_lb_mts,
                    'milimetros'  => $p->milimetros,
                    'pulgadas'    => $p->pulgadas,
                ];
            });

        return response()->json([
            'success'   => true,
            'productos' => $productos,
        ]);
    }

    /**
     * Sincroniza y guarda directamente en BD las cantidades (metros) de una compra
     * usando el peso_lb_mts vigente en la tabla productos (solo si no ha sido descargada a bodega).
     */
    public function sincronizarPesosCompra($id)
    {
        $idEmpresa = session('idEmpresa');
        $compra = Compra::where('id_empresa', $idEmpresa)->findOrFail($id);

        if ((int) $compra->eliminado === 1) {
            return response()->json(['success' => false, 'message' => 'La compra está anulada.'], 422);
        }

        $tieneLotes = Lote::where('id_compra', $compra->id_compra)
            ->where('id_empresa', $idEmpresa)
            ->where('eliminado', 0)
            ->exists();
        $tieneMovimientos = Schema::hasTable('movimientos_inventario')
            && DB::table('movimientos_inventario')
                ->where('id_compra', $compra->id_compra)
                ->where('id_empresa', $idEmpresa)
                ->exists();

        if ($tieneLotes || $tieneMovimientos || (int) ($compra->nueva_compra ?? 1) === 0) {
            return response()->json([
                'success' => false,
                'message' => 'Esta compra ya fue descargada a bodega y no puede recalcularse.',
            ], 422);
        }

        $cambios = [];
        $actualizadosPorProducto = [];
        $actualizadosPorDetalle = [];

        DB::transaction(function () use ($compra, $idEmpresa, &$cambios, &$actualizadosPorProducto, &$actualizadosPorDetalle) {
            $detalles = CompraProducto::with('producto')
                ->where('id_compra', $compra->id_compra)
                ->where('id_empresa', $idEmpresa)
                ->get();

            $cantidadPorFamilia = [];

            foreach ($detalles as $det) {
                $prod = $det->producto;
                if (!$prod) {
                    continue;
                }

                $pesoLbM = (float) ($prod->peso_lb_mts ?? 0);
                $pesoKg = (float) ($det->peso_kg ?? 0);
                $pesoLb = $pesoKg > 0 ? round($pesoKg * 2.20462262, 4) : (float) ($det->peso_libra ?? 0);
                $cantAntes = (float) ($det->cantidad ?? 0);
                $cantNueva = $cantAntes;

                if ($pesoKg > 0 && $pesoLbM > 0) {
                    $cantCalculada = round($pesoLb / $pesoLbM, 4);
                    if (abs($cantCalculada - $cantAntes) > 0.0001) {
                        $cantNueva = $cantCalculada;
                        DB::table('compra_producto')
                            ->where('id_compra_producto', $det->id_compra_producto)
                            ->update([
                                'cantidad'   => $cantNueva,
                                'peso_libra' => $pesoLb,
                            ]);

                        $cambios[] = [
                            'id_producto' => (int) $det->id_producto,
                            'codigo'      => $prod->codigo ?? '',
                            'descripcion' => $prod->descripcion ?? ('Producto #' . $det->id_producto),
                            'cant_antes'  => number_format($cantAntes, 4, '.', ''),
                            'cant_despues'=> number_format($cantNueva, 4, '.', ''),
                            'peso_lb_mts' => number_format($pesoLbM, 4, '.', ''),
                            'milimetros'  => $prod->milimetros ?? '',
                            'pulgadas'    => $prod->pulgadas ?? '',
                        ];
                    }
                }

                $infoDetalle = [
                    'cantidad'    => number_format($cantNueva, 4, '.', ''),
                    'peso_lb_mts' => $pesoLbM,
                    'milimetros'  => $prod->milimetros ?? '',
                    'pulgadas'    => $prod->pulgadas ?? '',
                ];
                $actualizadosPorProducto[$det->id_producto] = $infoDetalle;
                $actualizadosPorDetalle[$det->id_compra_producto] = $infoDetalle;

                $idFam = (int) ($prod->id_familia ?? 0);
                if ($idFam > 0) {
                    $cantidadPorFamilia[$idFam] = ($cantidadPorFamilia[$idFam] ?? 0) + $cantNueva;
                }
            }

            foreach ($cantidadPorFamilia as $idFam => $cantTotal) {
                DB::table('compra_familia')
                    ->where('id_compra', $compra->id_compra)
                    ->where('id_familia', $idFam)
                    ->where('id_empresa', $idEmpresa)
                    ->update(['cantidad_total' => round($cantTotal, 4)]);
            }
        });

        return response()->json([
            'success'              => true,
            'cambios'              => $cambios,
            'actualizados'         => $actualizadosPorProducto,
            'actualizados_detalle' => $actualizadosPorDetalle,
        ]);
    }

    public function edit($id)
    {
        $compra = Compra::with([
            'proveedor',
            'compraFamilias.familia',
            'compraProductos.producto',
            'compraCostos.costo'
        ])
        ->where('id_empresa', session('idEmpresa')) // 🔐 Blindaje Empresa
        ->findOrFail($id);

        $proveedores = Proveedor::all();
        $familias    = Familia::where('id_empresa', session('idEmpresa'))->where('inactivo', 0)->orderBy('nombre')->get();
        $costos      = Costos::all();

        $idEmpresa = session('idEmpresa');
        $tieneLotes = Lote::where('id_compra', $compra->id_compra)
            ->where('id_empresa', $idEmpresa)
            ->where('eliminado', 0)
            ->exists();
        $tieneMovimientos = Schema::hasTable('movimientos_inventario')
            && DB::table('movimientos_inventario')
                ->where('id_compra', $compra->id_compra)
                ->where('id_empresa', $idEmpresa)
                ->exists();
        $puedeAnular = (int) $compra->eliminado === 0
            && !$tieneLotes
            && !$tieneMovimientos
            && (int) ($compra->nueva_compra ?? 1) === 1;

        return view('compras.edit', compact('compra', 'proveedores', 'familias', 'costos', 'puedeAnular'));
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'id_proveedor' => 'required',
            'fecha_ingreso' => 'required|date',
            'tasa_cambio' => 'required|numeric',
        ]);

        $idEmpresa = session('idEmpresa');
        $idUsuario = session('idUsuario');

        // 🔐 Verificamos propiedad antes de actualizar
        $compra = Compra::where('id_empresa', $idEmpresa)->findOrFail($id);

        if ((int) $compra->eliminado === 1) {
            return redirect()->back()->with('error', 'No se puede modificar una compra anulada.');
        }

        // Verificamos si ya fue descargada a bodega
        $tieneLotes = Lote::where('id_compra', $compra->id_compra)
            ->where('id_empresa', $idEmpresa)
            ->where('eliminado', 0)
            ->exists();
        $tieneMovimientos = Schema::hasTable('movimientos_inventario')
            && DB::table('movimientos_inventario')
                ->where('id_compra', $compra->id_compra)
                ->where('id_empresa', $idEmpresa)
                ->exists();
        $puedeModificarDetalle = !$tieneLotes
            && !$tieneMovimientos
            && (int) ($compra->nueva_compra ?? 1) === 1;

        try {
            $payloadDetalle = null;
            if ($request->filled('payload_detalle_json')) {
                $decoded = json_decode($request->input('payload_detalle_json'), true);
                if (is_array($decoded)) {
                    $payloadDetalle = $decoded;
                }
            }

            $idsProductos = $payloadDetalle ? ($payloadDetalle['id_producto'] ?? []) : $request->input('id_producto', []);
            if (empty($idsProductos) || count(array_filter($idsProductos)) === 0) {
                return back()->with('error', 'No puede registrar una compra sin productos.')->withInput();
            }

            DB::beginTransaction();

            $tipoFacturacion = $request->input('tipo_facturacion', $compra->tipo_facturacion ?? 'unica');
            $numeroFacturaGeneral = trim((string) $request->numero_factura);
            if ($tipoFacturacion === 'multiple' && $numeroFacturaGeneral === '') {
                $numeroFacturaGeneral = 'FACTURAS MÚLTIPLES';
            }

            $compra->id_proveedor = $request->id_proveedor;
            $compra->numero_factura = $numeroFacturaGeneral ?: $compra->numero_factura;
            $compra->fecha_ingreso = $request->fecha_ingreso;
            $compra->fecha_emision_factura = $request->fecha_emision_factura;
            $compra->tasa_cambio = $request->tasa_cambio;
            if (Schema::hasColumn('compras', 'tipo_facturacion')) {
                $compra->tipo_facturacion = $tipoFacturacion;
            }
            $compra->save();

            // Si aún NO se descarga a bodega, actualizamos también productos, costos, familias y totales
            if ($puedeModificarDetalle) {
                CompraProducto::where('id_compra', $compra->id_compra)
                    ->where('id_empresa', $idEmpresa)
                    ->delete();
                CompraCosto::where('id_compra', $compra->id_compra)
                    ->where('id_empresa', $idEmpresa)
                    ->delete();
                CompraFamilia::where('id_compra', $compra->id_compra)
                    ->where('id_empresa', $idEmpresa)
                    ->delete();

                $tasa = (float) $request->tasa_cambio ?: 1;
                $totalKG = 0;
                $totalLB = 0;
                $totalEU = 0;
                $totalUSD = 0;
                $productosPorFamilia = [];
                $productosProcesados = 0;

                $familiasProductos = $payloadDetalle ? ($payloadDetalle['familia_producto'] ?? []) : $request->input('familia_producto', []);
                $cantidades = $payloadDetalle ? ($payloadDetalle['cantidad'] ?? []) : $request->input('cantidad', []);
                $pesosKg = $payloadDetalle ? ($payloadDetalle['peso_kg'] ?? []) : $request->input('peso_kg', []);
                $preciosEur = $payloadDetalle ? ($payloadDetalle['precio_kg_eur'] ?? []) : $request->input('precio_kg_eur', []);
                $preciosUsd = $payloadDetalle ? ($payloadDetalle['precio_kg_usd'] ?? []) : $request->input('precio_kg_usd', []);

                for ($i = 0; $i < count($idsProductos); $i++) {
                    $idProd = (int) ($idsProductos[$i] ?? 0);
                    if ($idProd <= 0) {
                        continue;
                    }

                    $idFam = (int) ($familiasProductos[$i] ?? 0);
                    if ($idFam <= 0) {
                        $idFam = (int) (Producto::where('id_producto', $idProd)->value('id_familia') ?? 0);
                    }

                    $kg = (float) ($pesosKg[$i] ?? 0);
                    $lb = round($kg * 2.20462262, 4);
                    $cant = (float) ($cantidades[$i] ?? 0);
                    $pEu = (float) ($preciosEur[$i] ?? 0);
                    $pUsd = $pEu > 0 ? round($pEu * $tasa, 4) : (float) ($preciosUsd[$i] ?? 0);
                    $eu = round($kg * $pEu, 2);
                    $usd = round($kg * $pUsd, 2);

                    CompraProducto::create([
                        'id_compra'       => $compra->id_compra,
                        'id_producto'     => $idProd,
                        'cantidad'        => $cant,
                        'precio_kg_eu'    => $pEu,
                        'precio_kg_usd'   => $pUsd,
                        'peso_kg'         => $kg,
                        'peso_libra'      => $lb,
                        'importe_eu'      => $eu,
                        'importe_dolares' => $usd,
                        'id_empresa'      => $idEmpresa,
                        'id_usuario'      => $idUsuario,
                    ]);

                    $productosProcesados++;
                    $totalKG += $kg;
                    $totalLB += $lb;
                    $totalEU += $eu;
                    $totalUSD += $usd;

                    if (!isset($productosPorFamilia[$idFam])) {
                        $productosPorFamilia[$idFam] = ['kg' => 0, 'lb' => 0, 'eur' => 0, 'usd' => 0, 'cantidad' => 0];
                    }
                    $productosPorFamilia[$idFam]['kg'] += $kg;
                    $productosPorFamilia[$idFam]['lb'] += $lb;
                    $productosPorFamilia[$idFam]['eur'] += $eu;
                    $productosPorFamilia[$idFam]['usd'] += $usd;
                    $productosPorFamilia[$idFam]['cantidad'] += $cant;
                }

                if ($productosProcesados === 0) {
                    throw new \Exception('No se procesó ningún producto válido.');
                }

                // Costos adicionales
                $totalCostosUSD = 0;
                $idsCostos = $payloadDetalle ? ($payloadDetalle['id_costo'] ?? []) : $request->input('id_costo', []);
                $valoresUsd = $payloadDetalle ? ($payloadDetalle['valor_usd'] ?? []) : $request->input('valor_usd', []);
                $valoresEu = $payloadDetalle ? ($payloadDetalle['valor_eu'] ?? []) : $request->input('valor_eu', []);
                for ($j = 0; $j < count($valoresUsd); $j++) {
                    if (empty($idsCostos[$j])) {
                        continue;
                    }
                    $vUSD = (float) $valoresUsd[$j];
                    $totalCostosUSD += $vUSD;

                    CompraCosto::create([
                        'id_compra'  => $compra->id_compra,
                        'id_costo'   => $idsCostos[$j],
                        'valor_usd'  => $vUSD,
                        'valor_eu'   => (float) ($valoresEu[$j] ?? 0),
                        'id_empresa' => $idEmpresa,
                        'id_usuario' => $idUsuario,
                    ]);
                }

                // Totales por familia
                $costoPorLibra = $totalLB > 0 ? ($totalCostosUSD / $totalLB) : 0;
                $facturasFamilia = $request->input('factura_familia', []);
                foreach ($productosPorFamilia as $idF => $v) {
                    $pLB = $v['lb'];
                    $iUSD = $v['usd'];
                    $pCIF = $pLB > 0 ? ($iUSD / $pLB) : 0;
                    $pBodega = $pCIF + $costoPorLibra;
                    $facturaFam = ($tipoFacturacion === 'multiple' && !empty($facturasFamilia[$idF]))
                        ? $facturasFamilia[$idF]
                        : $numeroFacturaGeneral;

                    CompraFamilia::create([
                        'id_compra'              => $compra->id_compra,
                        'id_familia'             => $idF,
                        'numero_factura'         => $facturaFam,
                        'cantidad_total'         => $v['cantidad'],
                        'peso_total_kg'          => $v['kg'],
                        'peso_total_libras'      => $pLB,
                        'importe_total_eu'       => $v['eur'],
                        'importe_total_dolares'  => $iUSD,
                        'precio_cif'             => $pCIF,
                        'precio_unitario_bodega' => $pBodega,
                        'total_familia'          => $pBodega * $pLB,
                        'id_empresa'             => $idEmpresa,
                        'id_usuario'             => $idUsuario,
                    ]);
                }

                $compra->update([
                    'peso_total_libras'        => $totalLB,
                    'peso_total_kg'            => $totalKG,
                    'total_costos_adicionales' => $totalCostosUSD,
                    'costos_adicionales_libra' => $costoPorLibra,
                    'importe_total_factura'    => $totalUSD,
                    'total_factura'            => $totalUSD + $totalCostosUSD,
                ]);
            }

            DB::commit();

            $mensaje = $puedeModificarDetalle
                ? 'Compra actualizada correctamente (productos, cantidades, costos y totales).'
                : 'Compra actualizada (solo datos generales, ya fue descargada a bodega).';

            return redirect()->route('compras.index')->with('success', $mensaje);

        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                             ->with('error', 'Error al actualizar: ' . $e->getMessage())
                             ->withInput();
        }
    }

    /**
     * Exportar Borrador de Compra a PDF.
     */
    public function exportarBorradorPdf($id)
    {
        $borrador = CompraBorrador::where('id_borrador', $id)
            ->where('id_empresa', session('idEmpresa'))
            ->firstOrFail();

        $datos = $this->prepararDatosExportacionBorrador($borrador);
        $slug = preg_replace('/[^A-Za-z0-9_-]/', '_', $datos['numero_factura'] ?: ('Borrador_' . $id));

        return Pdf::loadView('compras.pdf_compra', compact('datos'))
            ->setPaper('letter', 'portrait')
            ->download("Borrador_Compra_{$slug}.pdf");
    }

    /**
     * Exportar Borrador de Compra a Excel (.xlsx).
     */
    public function exportarBorradorExcel($id)
    {
        $borrador = CompraBorrador::where('id_borrador', $id)
            ->where('id_empresa', session('idEmpresa'))
            ->firstOrFail();

        $datos = $this->prepararDatosExportacionBorrador($borrador);
        $slug = preg_replace('/[^A-Za-z0-9_-]/', '_', $datos['numero_factura'] ?: ('Borrador_' . $id));

        return $this->generarRespuestaExcelCompra($datos, "Borrador_Compra_{$slug}.xlsx");
    }

    /**
     * Exportar Compra Registrada a PDF.
     */
    public function exportarCompraPdf($id)
    {
        $compra = Compra::with([
            'proveedor',
            'compraFamilias.familia',
            'compraProductos.producto.familia',
            'compraCostos.costo',
        ])
            ->where('id_empresa', session('idEmpresa'))
            ->findOrFail($id);

        $datos = $this->prepararDatosExportacionCompra($compra);
        $slug = preg_replace('/[^A-Za-z0-9_-]/', '_', $compra->numero_factura ?: ('Compra_' . $id));

        return Pdf::loadView('compras.pdf_compra', compact('datos'))
            ->setPaper('letter', 'portrait')
            ->download("Compra_{$slug}.pdf");
    }

    /**
     * Exportar Compra Registrada a Excel (.xlsx).
     */
    public function exportarCompraExcel($id)
    {
        $compra = Compra::with([
            'proveedor',
            'compraFamilias.familia',
            'compraProductos.producto.familia',
            'compraCostos.costo',
        ])
            ->where('id_empresa', session('idEmpresa'))
            ->findOrFail($id);

        $datos = $this->prepararDatosExportacionCompra($compra);
        $slug = preg_replace('/[^A-Za-z0-9_-]/', '_', $compra->numero_factura ?: ('Compra_' . $id));

        return $this->generarRespuestaExcelCompra($datos, "Compra_{$slug}.xlsx");
    }

    private function prepararDatosExportacionCompra(Compra $compra): array
    {
        $familias = [];
        $totalKg = 0.0;
        $totalLb = 0.0;
        $totalEur = 0.0;
        $totalUsd = 0.0;

        foreach ($compra->compraFamilias as $f) {
            $kg = (float) $f->peso_total_kg;
            $lb = (float) $f->peso_total_libras;
            $eur = (float) $f->importe_total_eu;
            $usd = (float) $f->importe_total_dolares;
            $totalKg += $kg;
            $totalLb += $lb;
            $totalEur += $eur;
            $totalUsd += $usd;

            $familias[] = [
                'nombre'          => $f->familia->nombre ?? ('Familia #' . $f->id_familia),
                'numero_factura'  => $f->numero_factura ?: $compra->numero_factura,
                'peso_kg'         => $kg,
                'peso_lb'         => $lb,
                'importe_eur'     => $eur,
                'importe_usd'     => $usd,
                'precio_cif'      => (float) $f->precio_cif,
                'costo_bodega_lb' => (float) $f->precio_unitario_bodega,
                'total_familia'   => (float) $f->total_familia,
            ];
        }

        $idEmpresa = (int) ($compra->id_empresa ?: session('idEmpresa'));

        // Obtener metros físicos ingresados: primero desde piezas reales (si ya ingresó a bodega),
        // y si aún está pendiente, desde el último borrador de ingreso a inventario (inventario_borradores).
        $metrosFisicosPorProducto = [];
        $piezasIngresadas = DB::table('piezas as pz')
            ->join('lotes as l', 'l.id_lote', '=', 'pz.id_lote')
            ->where('l.id_compra', $compra->id_compra)
            ->where('l.id_empresa', $idEmpresa)
            ->where('l.eliminado', 0)
            ->where('pz.eliminado', 0)
            ->groupBy('pz.id_producto')
            ->select('pz.id_producto', DB::raw('SUM(pz.cantidad_metros_inicial) as total_metros'))
            ->get();

        foreach ($piezasIngresadas as $pi) {
            $metrosFisicosPorProducto[(int) $pi->id_producto] = (float) $pi->total_metros;
        }

        if (empty($metrosFisicosPorProducto) && Schema::hasTable('inventario_borradores')) {
            $borradorInv = InventarioBorrador::where('id_compra', $compra->id_compra)
                ->where('id_empresa', $idEmpresa)
                ->orderByDesc('updated_at')
                ->orderByDesc('id_borrador')
                ->first();

            if ($borradorInv && !empty($borradorInv->datos_json)) {
                $decodedInv = json_decode((string) $borradorInv->datos_json, true);
                if (!empty($decodedInv['piezasVisuales']) && is_array($decodedInv['piezasVisuales'])) {
                    foreach ($decodedInv['piezasVisuales'] as $idProdKey => $grupos) {
                        if (!is_array($grupos)) {
                            continue;
                        }
                        $sumaMetros = 0.0;
                        foreach ($grupos as $g) {
                            $sumaMetros += (float) ($g['Cantidad'] ?? 0) * (float) ($g['MetrosUnitario'] ?? 0);
                        }
                        $metrosFisicosPorProducto[(int) $idProdKey] = $sumaMetros;
                    }
                }
            }
        }

        $productos = [];
        $totalCantidad = 0.0;
        $totalMetrosFisicos = 0.0;
        $totalDifMetros = 0.0;
        foreach ($compra->compraProductos as $p) {
            $idProd = (int) $p->id_producto;
            $cant = (float) $p->cantidad;
            $pesoLb = (float) $p->peso_libra;
            $pesoLbMtsMedida = (float) ($p->producto->peso_lb_mts ?? 0);
            $tieneFisico = array_key_exists($idProd, $metrosFisicosPorProducto);
            $metrosFisicos = $tieneFisico ? (float) $metrosFisicosPorProducto[$idProd] : 0.0;
            $pesoLbMtsReal = $metrosFisicos > 0 ? ($pesoLb / $metrosFisicos) : 0.0;
            $difMetros = $tieneFisico ? ($metrosFisicos - $cant) : 0.0;

            $totalCantidad += $cant;
            $totalMetrosFisicos += $metrosFisicos;
            $totalDifMetros += $difMetros;

            $productos[] = [
                'familia'            => $p->producto->familia->nombre ?? '-',
                'codigo'             => $p->producto->codigo ?? '-',
                'descripcion'        => $p->producto->descripcion ?? ('Producto #' . $p->id_producto),
                'cantidad'           => $cant,
                'peso_kg'            => (float) $p->peso_kg,
                'peso_lb'            => $pesoLb,
                'precio_kg_eur'      => (float) $p->precio_kg_eu,
                'precio_kg_usd'      => (float) $p->precio_kg_usd,
                'importe_eur'        => (float) $p->importe_eu,
                'importe_usd'        => (float) $p->importe_dolares,
                'peso_lb_mts_medida' => $pesoLbMtsMedida,
                'peso_lb_mts_real'   => $pesoLbMtsReal,
                'metros_fisicos'     => $metrosFisicos,
                'dif_metros'         => $difMetros,
            ];
        }

        $costos = [];
        $totalCostosUsd = 0.0;
        foreach ($compra->compraCostos as $c) {
            $vUsd = (float) $c->valor_usd;
            $totalCostosUsd += $vUsd;
            $costos[] = [
                'nombre'    => $c->costo->nombre ?? ('Costo #' . $c->id_costo),
                'valor_eur' => (float) ($c->valor_eu ?? 0),
                'valor_usd' => $vUsd,
            ];
        }

        $costoPorLb = $totalLb > 0 ? ($totalCostosUsd / $totalLb) : 0.0;

        return [
            'es_borrador'      => false,
            'id_compra'        => $compra->id_compra,
            'empresa_nombre'   => strtoupper((string) (session('nombreEmpresa') ?? 'ACEROSAL')),
            'numero_factura'   => $compra->numero_factura ?: 'S/N',
            'tipo_facturacion' => $compra->numero_factura === 'FACTURAS MÚLTIPLES' ? 'multiple' : 'unica',
            'proveedor_nombre' => $compra->proveedor->nombre ?? 'Proveedor no asignado',
            'fecha_ingreso'    => $compra->fecha_ingreso ?: '-',
            'fecha_emision'    => $compra->fecha_emision_factura ?: '-',
            'moneda'           => ((float) $compra->tasa_cambio != 1.0 && $totalEur > 0) ? 'EUR' : 'USD',
            'tasa_cambio'      => (float) ($compra->tasa_cambio ?: 1),
            'generado_en'      => now()->format('d/m/Y H:i'),
            'familias'         => $familias,
            'productos'        => $productos,
            'costos'           => $costos,
            'totales'          => [
                'cantidad'          => round($totalCantidad, 4),
                'peso_kg'           => round($totalKg, 4),
                'peso_lb'           => round($totalLb, 4),
                'metros_fisicos'    => round($totalMetrosFisicos, 4),
                'dif_metros'        => round($totalDifMetros, 4),
                'importe_eur'       => round($totalEur, 2),
                'importe_usd'       => round($totalUsd, 2),
                'total_costos_usd'  => round($totalCostosUsd, 2),
                'costo_por_lb'      => round($costoPorLb, 4),
                'total_factura_usd' => round($totalUsd + $totalCostosUsd, 2),
            ],
        ];
    }

    private function prepararDatosExportacionBorrador(CompraBorrador $borrador): array
    {
        $idEmpresa = session('idEmpresa');
        $raw = json_decode((string) $borrador->datos_json, true) ?: [];

        $proveedorNombre = 'Sin proveedor seleccionado';
        if (!empty($raw['id_proveedor'])) {
            $prov = Proveedor::find($raw['id_proveedor']);
            if ($prov) {
                $proveedorNombre = $prov->nombre;
            }
        }

        // Mapas de respaldo para nombres de productos y costos
        $costosMap = Costos::pluck('nombre', 'id_costo')->toArray();
        $idsProds = [];
        foreach (($raw['familias'] ?? []) as $fam) {
            foreach (($fam['productos'] ?? []) as $pr) {
                if (!empty($pr['id_producto'])) {
                    $idsProds[] = (int) $pr['id_producto'];
                }
            }
        }
        $prodsMap = !empty($idsProds)
            ? Producto::where('id_empresa', $idEmpresa)->whereIn('id_producto', array_unique($idsProds))->get()->keyBy('id_producto')
            : collect();

        $costos = [];
        $totalCostosUsd = 0.0;
        foreach (($raw['costos'] ?? []) as $c) {
            $idC = $c['id_costo'] ?? null;
            $vUsd = (float) ($c['valor_usd'] ?? 0);
            if (empty($idC) && $vUsd <= 0) {
                continue;
            }
            $totalCostosUsd += $vUsd;
            $costos[] = [
                'nombre'    => $costosMap[$idC] ?? ('Costo #' . ($idC ?: '-')),
                'valor_eur' => (float) ($c['valor_eu'] ?? 0),
                'valor_usd' => $vUsd,
            ];
        }

        $totalKg = 0.0;
        $totalLb = 0.0;
        $totalEur = 0.0;
        $totalUsd = 0.0;
        $totalCantidad = 0.0;
        $totalMetrosFisicos = 0.0;
        $totalDifMetros = 0.0;
        $productos = [];
        $familiasTemp = [];

        foreach (($raw['familias'] ?? []) as $fam) {
            $nomFam = $fam['nombre'] ?? ('Familia #' . ($fam['id_familia'] ?? '-'));
            $facFam = !empty($fam['factura']) ? $fam['factura'] : ($raw['numero_factura'] ?? 'SIN NÚMERO');
            $fKg = 0.0;
            $fLb = 0.0;
            $fEur = 0.0;
            $fUsd = 0.0;

            foreach (($fam['productos'] ?? []) as $pr) {
                $idP = !empty($pr['id_producto']) ? (int) $pr['id_producto'] : 0;
                $prodObj = $idP ? $prodsMap->get($idP) : null;
                $cant = (float) ($pr['cantidad'] ?? 0);
                $kg = (float) ($pr['peso_kg'] ?? 0);
                $lb = (float) ($pr['peso_lb'] ?? 0);
                $eur = (float) ($pr['importe_eur'] ?? 0);
                $usd = (float) ($pr['importe_usd'] ?? 0);
                $pesoLbMtsMedida = (float) ($prodObj->peso_lb_mts ?? 0);

                $fKg += $kg;
                $fLb += $lb;
                $fEur += $eur;
                $fUsd += $usd;
                $totalCantidad += $cant;

                $productos[] = [
                    'familia'            => $nomFam,
                    'codigo'             => $prodObj->codigo ?? '-',
                    'descripcion'        => $prodObj->descripcion ?? ($idP ? "Producto #{$idP}" : 'Producto sin seleccionar'),
                    'cantidad'           => $cant,
                    'peso_kg'            => $kg,
                    'peso_lb'            => $lb,
                    'precio_kg_eur'      => (float) ($pr['precio_kg_eur'] ?? 0),
                    'precio_kg_usd'      => (float) ($pr['precio_kg_usd'] ?? 0),
                    'importe_eur'        => $eur,
                    'importe_usd'        => $usd,
                    'peso_lb_mts_medida' => $pesoLbMtsMedida,
                    'peso_lb_mts_real'   => 0.0,
                    'metros_fisicos'     => 0.0,
                    'dif_metros'         => 0.0,
                ];
            }

            $totalKg += $fKg;
            $totalLb += $fLb;
            $totalEur += $fEur;
            $totalUsd += $fUsd;

            $familiasTemp[] = [
                'nombre'         => $nomFam,
                'numero_factura' => $facFam,
                'peso_kg'        => $fKg,
                'peso_lb'        => $fLb,
                'importe_eur'    => $fEur,
                'importe_usd'    => $fUsd,
            ];
        }

        $costoPorLb = $totalLb > 0 ? ($totalCostosUsd / $totalLb) : 0.0;
        $familias = [];
        foreach ($familiasTemp as $ft) {
            $cif = $ft['peso_lb'] > 0 ? ($ft['importe_usd'] / $ft['peso_lb']) : 0.0;
            $bodega = $cif + $costoPorLb;
            $familias[] = array_merge($ft, [
                'precio_cif'      => $cif,
                'costo_bodega_lb' => $bodega,
                'total_familia'   => $bodega * $ft['peso_lb'],
            ]);
        }

        return [
            'es_borrador'      => true,
            'id_compra'        => $borrador->id_borrador,
            'empresa_nombre'   => strtoupper((string) (session('nombreEmpresa') ?? 'ACEROSAL')),
            'numero_factura'   => !empty($raw['numero_factura']) ? $raw['numero_factura'] : ('BORRADOR #' . $borrador->id_borrador),
            'tipo_facturacion' => $raw['tipo_facturacion'] ?? 'unica',
            'proveedor_nombre' => $proveedorNombre,
            'fecha_ingreso'    => $raw['fecha_ingreso'] ?? '-',
            'fecha_emision'    => $raw['fecha_emision_factura'] ?? '-',
            'moneda'           => $raw['moneda'] ?? 'USD',
            'tasa_cambio'      => (float) ($raw['tasa_cambio'] ?? 1),
            'generado_en'      => now()->format('d/m/Y H:i'),
            'familias'         => $familias,
            'productos'        => $productos,
            'costos'           => $costos,
            'totales'          => [
                'cantidad'          => round($totalCantidad, 4),
                'peso_kg'           => round($totalKg, 4),
                'peso_lb'           => round($totalLb, 4),
                'metros_fisicos'    => round($totalMetrosFisicos, 4),
                'dif_metros'        => round($totalDifMetros, 4),
                'importe_eur'       => round($totalEur, 2),
                'importe_usd'       => round($totalUsd, 2),
                'total_costos_usd'  => round($totalCostosUsd, 2),
                'costo_por_lb'      => round($costoPorLb, 4),
                'total_factura_usd' => round($totalUsd + $totalCostosUsd, 2),
            ],
        ];
    }

    private function generarRespuestaExcelCompra(array $datos, string $filename)
    {
        $exporter = new SimpleXlsxExporter();

        // HOJA 1: RESUMEN COMPRA (Datos Generales + Familias + Costos)
        $r1 = [];
        $m1 = ['A1:I1', 'A2:I2', 'A3:I3'];
        $etiquetaEstado = $datos['es_borrador'] ? 'BORRADOR DE COMPRA (EN REVISIÓN)' : 'COMPRA REGISTRADA #' . $datos['id_compra'];

        $r1[] = [['v' => $datos['empresa_nombre'], 's' => SimpleXlsxExporter::STYLE_TITLE]];
        $r1[] = [['v' => "{$etiquetaEstado} — Factura: {$datos['numero_factura']}", 's' => SimpleXlsxExporter::STYLE_SUBTITLE]];
        $r1[] = [['v' => "Proveedor: {$datos['proveedor_nombre']} | Ingreso: {$datos['fecha_ingreso']} | Emisión: {$datos['fecha_emision']} | Tasa: " . number_format($datos['tasa_cambio'], 4), 's' => SimpleXlsxExporter::STYLE_NORMAL]];
        $r1[] = [];

        $secFam = count($r1) + 1;
        $r1[] = array_fill(0, 9, ['v' => '', 's' => SimpleXlsxExporter::STYLE_SECTION_HDR]);
        $r1[count($r1) - 1][0]['v'] = 'RESUMEN POR CALIDAD / FAMILIA';
        $m1[] = "A{$secFam}:I{$secFam}";

        $r1[] = [
            ['v' => 'Calidad / Familia', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'N° Factura', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Peso KG', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Peso LB', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Importe EUR', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Importe USD', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'CIF / lb (USD)', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Bodega / lb (USD)', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Total Familia (USD)', 's' => SimpleXlsxExporter::STYLE_TH],
        ];

        foreach ($datos['familias'] as $f) {
            $r1[] = [
                ['v' => $f['nombre'], 's' => SimpleXlsxExporter::STYLE_TD_LEFT],
                ['v' => $f['numero_factura'], 's' => SimpleXlsxExporter::STYLE_TD_CENTER],
                ['v' => round($f['peso_kg'], 4), 's' => SimpleXlsxExporter::STYLE_TD_DEC4, 't' => 'n'],
                ['v' => round($f['peso_lb'], 4), 's' => SimpleXlsxExporter::STYLE_TD_DEC4, 't' => 'n'],
                ['v' => round($f['importe_eur'], 2), 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
                ['v' => round($f['importe_usd'], 2), 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
                ['v' => round($f['precio_cif'], 4), 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
                ['v' => round($f['costo_bodega_lb'], 4), 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
                ['v' => round($f['total_familia'], 2), 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
            ];
        }

        $totFamRow = count($r1) + 1;
        $r1[] = [
            ['v' => 'TOTALES', 's' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['v' => '', 's' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['v' => $datos['totales']['peso_kg'], 's' => SimpleXlsxExporter::STYLE_TOTAL_DEC4, 't' => 'n'],
            ['v' => $datos['totales']['peso_lb'], 's' => SimpleXlsxExporter::STYLE_TOTAL_DEC4, 't' => 'n'],
            ['v' => $datos['totales']['importe_eur'], 's' => SimpleXlsxExporter::STYLE_TOTAL_CURR, 't' => 'n'],
            ['v' => $datos['totales']['importe_usd'], 's' => SimpleXlsxExporter::STYLE_TOTAL_CURR, 't' => 'n'],
            ['v' => 0, 's' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['v' => $datos['totales']['costo_por_lb'], 's' => SimpleXlsxExporter::STYLE_TOTAL_CURR, 't' => 'n'],
            ['v' => $datos['totales']['total_factura_usd'], 's' => SimpleXlsxExporter::STYLE_TOTAL_CURR, 't' => 'n'],
        ];
        $m1[] = "A{$totFamRow}:B{$totFamRow}";

        $r1[] = [];
        $secCos = count($r1) + 1;
        $r1[] = array_fill(0, 3, ['v' => '', 's' => SimpleXlsxExporter::STYLE_SECTION_HDR]);
        $r1[count($r1) - 1][0]['v'] = 'COSTOS ADICIONALES (FLETE / ADUANA / OTROS)';
        $m1[] = "A{$secCos}:C{$secCos}";

        $r1[] = [
            ['v' => 'Concepto', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Valor EUR', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Valor USD', 's' => SimpleXlsxExporter::STYLE_TH],
        ];
        foreach ($datos['costos'] as $c) {
            $r1[] = [
                ['v' => $c['nombre'], 's' => SimpleXlsxExporter::STYLE_TD_LEFT],
                ['v' => round($c['valor_eur'], 2), 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
                ['v' => round($c['valor_usd'], 2), 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
            ];
        }
        $r1[] = [
            ['v' => 'TOTAL COSTOS ADICIONALES', 's' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['v' => '', 's' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['v' => $datos['totales']['total_costos_usd'], 's' => SimpleXlsxExporter::STYLE_TOTAL_CURR, 't' => 'n'],
        ];

        $exporter->addSheet('Resumen Compra', [28, 18, 13, 13, 14, 14, 14, 15, 17], $r1, $m1);

        // HOJA 2: DETALLE DE PRODUCTOS
        $r2 = [];
        $m2 = ['A1:N1', 'A2:N2'];
        $r2[] = [['v' => $datos['empresa_nombre'], 's' => SimpleXlsxExporter::STYLE_TITLE]];
        $r2[] = [['v' => "Detalle de Productos — {$etiquetaEstado} ({$datos['numero_factura']})", 's' => SimpleXlsxExporter::STYLE_SUBTITLE]];
        $r2[] = [];
        $r2[] = [
            ['v' => 'Calidad / Familia', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Código', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Producto', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Cantidad', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Peso KG', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Peso LB', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Precio KG (EUR)', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Precio KG (USD)', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Importe EUR', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Importe USD', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Peso LB/m Medida', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Peso LB/m Real (Físico)', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Metros Físicos', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Dif. Metros', 's' => SimpleXlsxExporter::STYLE_TH],
        ];
        foreach ($datos['productos'] as $p) {
            $r2[] = [
                ['v' => $p['familia'], 's' => SimpleXlsxExporter::STYLE_TD_LEFT],
                ['v' => $p['codigo'], 's' => SimpleXlsxExporter::STYLE_TD_CENTER],
                ['v' => $p['descripcion'], 's' => SimpleXlsxExporter::STYLE_TD_LEFT],
                ['v' => round($p['cantidad'], 4), 's' => SimpleXlsxExporter::STYLE_TD_DEC4, 't' => 'n'],
                ['v' => round($p['peso_kg'], 4), 's' => SimpleXlsxExporter::STYLE_TD_DEC4, 't' => 'n'],
                ['v' => round($p['peso_lb'], 4), 's' => SimpleXlsxExporter::STYLE_TD_DEC4, 't' => 'n'],
                ['v' => round($p['precio_kg_eur'], 4), 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
                ['v' => round($p['precio_kg_usd'], 4), 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
                ['v' => round($p['importe_eur'], 2), 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
                ['v' => round($p['importe_usd'], 2), 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
                ['v' => round($p['peso_lb_mts_medida'] ?? 0, 4), 's' => SimpleXlsxExporter::STYLE_TD_DEC4, 't' => 'n'],
                ['v' => round($p['peso_lb_mts_real'] ?? 0, 4), 's' => SimpleXlsxExporter::STYLE_TD_DEC4, 't' => 'n'],
                ['v' => round($p['metros_fisicos'] ?? 0, 4), 's' => SimpleXlsxExporter::STYLE_TD_DEC4, 't' => 'n'],
                ['v' => round($p['dif_metros'] ?? 0, 4), 's' => SimpleXlsxExporter::STYLE_TD_DEC4, 't' => 'n'],
            ];
        }
        $totProdRow = count($r2) + 1;
        $r2[] = [
            ['v' => 'TOTALES PRODUCTOS', 's' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['v' => '', 's' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['v' => '', 's' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['v' => $datos['totales']['cantidad'] ?? 0, 's' => SimpleXlsxExporter::STYLE_TOTAL_DEC4, 't' => 'n'],
            ['v' => $datos['totales']['peso_kg'], 's' => SimpleXlsxExporter::STYLE_TOTAL_DEC4, 't' => 'n'],
            ['v' => $datos['totales']['peso_lb'], 's' => SimpleXlsxExporter::STYLE_TOTAL_DEC4, 't' => 'n'],
            ['v' => '', 's' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['v' => '', 's' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['v' => $datos['totales']['importe_eur'], 's' => SimpleXlsxExporter::STYLE_TOTAL_CURR, 't' => 'n'],
            ['v' => $datos['totales']['importe_usd'], 's' => SimpleXlsxExporter::STYLE_TOTAL_CURR, 't' => 'n'],
            ['v' => '', 's' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['v' => '', 's' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['v' => $datos['totales']['metros_fisicos'] ?? 0, 's' => SimpleXlsxExporter::STYLE_TOTAL_DEC4, 't' => 'n'],
            ['v' => $datos['totales']['dif_metros'] ?? 0, 's' => SimpleXlsxExporter::STYLE_TOTAL_DEC4, 't' => 'n'],
        ];
        $m2[] = "A{$totProdRow}:C{$totProdRow}";

        $exporter->addSheet('Detalle Productos', [24, 14, 38, 13, 13, 13, 14, 14, 14, 14, 18, 22, 16, 14], $r2, $m2);

        return response($exporter->generateBinary(), 200, [
            'Content-Type'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control'       => 'max-age=0',
        ]);
    }
}
