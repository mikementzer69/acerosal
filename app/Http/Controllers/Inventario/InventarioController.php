<?php

namespace App\Http\Controllers\Inventario;

use App\Models\Inventario\Producto;
use App\Http\Controllers\Controller;
use App\Models\Inventario\Compra;
use App\Models\Inventario\CompraProducto;
use App\Models\Inventario\Lote;
use App\Models\Inventario\Pieza;
use App\Models\Inventario\MovimientoInventario;
use App\Models\Inventario\InventarioBorrador;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

use function Symfony\Component\String\s;

class InventarioController extends Controller
{

    public function producto($id)
    {
        // Buscamos el producto
        $producto = Producto::with([
            // Cargamos los lotes ordenados por fecha (del más nuevo al más viejo)
            'lotes' => function($query) {
                $query->orderBy('fecha_ingreso', 'desc');
            },
            // Y dentro de cada lote, cargamos sus piezas
            'lotes.piezas'
        ])->findOrFail($id);

        return view('inventario.producto_detalle', compact('producto'));
    }

    public function verFacturaTerminada($id)
    {
        // Buscamos la compra con sus lotes y sus piezas de un solo golpe
// 🔥 CAMBIO: Agregamos 'lotes.producto' para poder leer el nombre y las medidas
    $compra = Compra::with(['proveedor', 'lotes.piezas', 'lotes.producto'])
        ->where('id_empresa', session('idEmpresa'))
        ->findOrFail($id);
        return view('inventario.ver_estatico', compact('compra'));
    }

    public function siguienteCodigoLote(Request $request, $idProducto)
    {
        // 1. Buscamos el número más alto (correlativo) para ESTE producto en ESTA empresa
        // No filtramos por eliminado para respetar el índice único unq_producto_empresa_lote
        $ultimoCorrelativo = Lote::where('id_producto', $idProducto)
            ->where('id_empresa', session('idEmpresa'))
            ->max('correlativo');

        $offset = max(0, (int) $request->query('offset', 0));
        $nuevoNumero = ($ultimoCorrelativo ?? 0) + 1 + $offset;

        return response()->json([
            'correlativo' => $nuevoNumero,
            'codigo' => 'L' . str_pad($nuevoNumero, 5, '0', STR_PAD_LEFT)
        ]);
    }

    public function automatico(Request $request)
    {
        $idEmpresa = session('idEmpresa');
        $query = Compra::with('proveedor')
            ->where('eliminado', 0)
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

        if ($request->filled('estado')) {
            if ($request->estado === 'pendiente') {
                $query->where('nueva_compra', 1);
            } elseif ($request->estado === 'ingresado') {
                $query->where('nueva_compra', 0);
            }
        }

        $comprasNuevas = $query->paginate(12)->withQueryString();

        return view('inventario.automatico', compact('comprasNuevas'));
    }

    public function detalleCompra($id)
    {
        try {
            $idEmpresa = session('idEmpresa');
            $compra = Compra::with(['proveedor', 'empresa'])
                ->where('id_empresa', $idEmpresa)
                ->findOrFail($id);

            // Determinamos el estado para el JS: 1 es Pendiente, 0 es Ingresado
            $estadoCompra = ($compra->nueva_compra == 1) ? 'PENDIENTE' : 'INGRESADO';

            $filasCompra = CompraProducto::with(['producto.familia'])
                ->where('id_compra', $id)
                ->where('id_empresa', $idEmpresa)
                ->where('eliminado', 0)
                ->orderBy('id_compra_producto', 'asc')
                ->get();

            // Contar apariciones por id_producto para distinguir medidas repetidas en distintos renglones
            $conteoPorProducto = [];
            foreach ($filasCompra as $fila) {
                $pid = (int) $fila->id_producto;
                $conteoPorProducto[$pid] = ($conteoPorProducto[$pid] ?? 0) + 1;
            }

            // Consultar el último correlativo de lote por producto en una sola consulta
            $idsProductosCompra = array_keys($conteoPorProducto);
            $maxCorrelativos = [];
            if (!empty($idsProductosCompra)) {
                $maxCorrelativos = Lote::where('id_empresa', $idEmpresa)
                    ->whereIn('id_producto', $idsProductosCompra)
                    ->select('id_producto', DB::raw('MAX(correlativo) as max_corr'))
                    ->groupBy('id_producto')
                    ->pluck('max_corr', 'id_producto')
                    ->toArray();
            }

            // Si la compra ya fue ingresada, cargar sus lotes ordenados para emparejar cada renglón con su lote real
            $lotesIngresadosPorProducto = [];
            if ($estadoCompra === 'INGRESADO') {
                $lotesCompra = Lote::with('piezas')
                    ->where('id_compra', $id)
                    ->where('id_empresa', $idEmpresa)
                    ->where('eliminado', 0)
                    ->orderBy('id_lote', 'asc')
                    ->get();

                foreach ($lotesCompra as $loteIng) {
                    $lotesIngresadosPorProducto[(int) $loteIng->id_producto][] = $loteIng;
                }
            }

            $aparicionActualPorProd = [];
            $detalle = $filasCompra->map(function ($cp) use (
                $estadoCompra,
                $conteoPorProducto,
                $maxCorrelativos,
                $lotesIngresadosPorProducto,
                &$aparicionActualPorProd
            ) {
                $idProd = (int) $cp->id_producto;
                $aparicionActualPorProd[$idProd] = ($aparicionActualPorProd[$idProd] ?? 0) + 1;
                $indiceAparicion = $aparicionActualPorProd[$idProd];
                $totalApariciones = $conteoPorProducto[$idProd] ?? 1;

                $corrSugerido = ((int) ($maxCorrelativos[$idProd] ?? 0)) + $indiceAparicion;
                $codSugerido = 'L' . str_pad($corrSugerido, 5, '0', STR_PAD_LEFT);

                $piezasReales = [];
                if ($estadoCompra === 'INGRESADO') {
                    $loteCorrespondiente = $lotesIngresadosPorProducto[$idProd][$indiceAparicion - 1] ?? null;
                    if ($loteCorrespondiente) {
                        $codSugerido = $loteCorrespondiente->codigo;
                        $corrSugerido = (int) $loteCorrespondiente->correlativo;
                        $piezasReales = $loteCorrespondiente->piezas->map(function ($p) {
                            return [
                                'Codigo' => $p->codigo,
                                'Cantidad_Metros_Inicial' => (float) $p->cantidad_metros_inicial,
                                'Peso_Libras_Inicial' => (float) $p->peso_libras_inicial,
                            ];
                        })->values()->all();
                    }
                }

                return [
                    'idCompraProducto'      => (int) $cp->id_compra_producto,
                    'loteKey'               => (string) $cp->id_compra_producto,
                    'idProductos'           => $idProd,
                    'Codigo'                => $cp->producto->codigo ?? '',
                    'Descripcion'           => $cp->producto->descripcion ?? '',
                    'Familia'               => $cp->producto->familia->nombre ?? '',
                    'Milimetros'            => $cp->producto->milimetros ?? '0.00',
                    'Pulgadas'              => $cp->producto->pulgadas ?? '-',
                    'Peso_KG'               => (float) $cp->peso_kg,
                    'Precio_KG_EUR'         => (float) $cp->precio_kg_eu,
                    'Precio_KG_USD'         => (float) $cp->precio_kg_usd,
                    'Peso_Total_Libras'     => (float) $cp->peso_libra,
                    'Cantidad_Total_Metros' => (float) $cp->cantidad,
                    'Codigo_Lote_Sugerido'  => $codSugerido,
                    'Correlativo_Sugerido'  => $corrSugerido,
                    'Aparicion_Indice'      => $indiceAparicion,
                    'Aparicion_Total'       => $totalApariciones,
                    'piezas'                => $piezasReales,
                    'Total_Piezas'          => count($piezasReales),
                ];
            })->values()->all();

            // Buscamos si existe un borrador para esta compra (priorizando el usuario actual)
            $idUsuarioActual = session('idUsuario') ?? 1;
            $borrador = InventarioBorrador::where('id_compra', $id)
                ->where('id_empresa', $idEmpresa)
                ->orderByRaw('CASE WHEN id_usuario = ? THEN 0 ELSE 1 END', [$idUsuarioActual])
                ->orderByDesc('id_borrador')
                ->first();

            $borradorData = null;
            if ($borrador && !empty($borrador->datos_json)) {
                $decoded = json_decode($borrador->datos_json, true);
                if (is_array($decoded)) {
                    $borradorData = $this->normalizarBorradorInventario($decoded, $detalle);
                }
            }

            return response()->json([
                'success' => true,
                'compra' => [
                    'Numero_Factura' => $compra->numero_factura,
                    'Fecha_EmisionF' => $compra->fecha_emision_factura ?? $compra->fecha_emision,
                    'Fecha_Ingreso'  => $compra->fecha_ingreso,
                    'Proveedor'      => optional($compra->proveedor)->nombre,
                    'Empresa'        => optional($compra->empresa)->nombre,
                    'Estado'         => $estadoCompra, // 👈 LA LLAVE PARA EL JS
                ],
                'detalle' => $detalle,
                'borrador' => $borradorData,
                'id_borrador' => $borrador ? $borrador->id_borrador : null,
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Normaliza un borrador de inventario (tanto esquema nuevo por id_compra_producto
     * como borradores anteriores guardados por id_producto) para sincronizar pesos/metros
     * y conservar piezas digitadas sin colisionar cuando una medida se repite en la compra.
     */
    private function normalizarBorradorInventario(array $decoded, array $detalle): array
    {
        $lotesRaw = is_array($decoded['lotes'] ?? null) ? $decoded['lotes'] : [];
        $piezasRaw = is_array($decoded['piezasVisuales'] ?? null) ? $decoded['piezasVisuales'] : [];

        // Detectar si el borrador ya viene con el esquema nuevo (indexado por loteKey / id_compra_producto)
        $esEsquemaNuevo = ((int) ($decoded['version_esquema'] ?? 0)) >= 2;
        if (!$esEsquemaNuevo && !empty($lotesRaw)) {
            $primerLote = reset($lotesRaw);
            if (is_array($primerLote) && (isset($primerLote['Lote_Key']) || isset($primerLote['Id_Compra_Producto']))) {
                $esEsquemaNuevo = true;
            }
        }

        $lotesNormalizados = [];
        $piezasNormalizadas = [];
        $codigosUsadosPorProd = [];

        $recalcularGrupos = function (array $grupos, float $relacion): array {
            $salida = [];
            $conteoAcumulado = 0;
            foreach ($grupos as $g) {
                if (!is_array($g)) {
                    continue;
                }
                $cant = (int) ($g['Cantidad'] ?? 0);
                $metrosUnit = (float) ($g['MetrosUnitario'] ?? 0);
                if ($cant <= 0 || $metrosUnit <= 0) {
                    continue;
                }
                $inicio = $conteoAcumulado + 1;
                $fin = $conteoAcumulado + $cant;
                $conteoAcumulado = $fin;

                $pesoUnit = $relacion * $metrosUnit;
                $salida[] = [
                    'CodigoVisual'   => $cant === 1
                        ? str_pad((string) $inicio, 3, '0', STR_PAD_LEFT)
                        : (str_pad((string) $inicio, 3, '0', STR_PAD_LEFT) . ' - ' . str_pad((string) $fin, 3, '0', STR_PAD_LEFT)),
                    'Cantidad'       => $cant,
                    'MetrosUnitario' => $metrosUnit,
                    'PesoUnitario'   => $pesoUnit,
                    'PesoTotal'      => $pesoUnit * $cant,
                ];
            }
            return $salida;
        };

        if ($esEsquemaNuevo) {
            foreach ($detalle as $dItem) {
                $key = (string) $dItem['loteKey'];
                $idProd = (int) $dItem['idProductos'];
                $pesoLb = (float) $dItem['Peso_Total_Libras'];
                $metros = (float) $dItem['Cantidad_Total_Metros'];
                $relacion = $metros > 0 ? ($pesoLb / $metros) : 0.0;

                $loteDraft = is_array($lotesRaw[$key] ?? null) ? $lotesRaw[$key] : [];
                $gruposDraft = is_array($piezasRaw[$key] ?? null) ? $piezasRaw[$key] : [];

                $codigoCandidato = trim((string) ($loteDraft['Codigo'] ?? ''));
                if ($codigoCandidato === '' || isset($codigosUsadosPorProd[$idProd][$codigoCandidato])) {
                    $codigoCandidato = $dItem['Codigo_Lote_Sugerido'];
                }
                $codigosUsadosPorProd[$idProd][$codigoCandidato] = true;

                $gruposLimpios = $recalcularGrupos($gruposDraft, $relacion);
                $totalPiezas = array_sum(array_column($gruposLimpios, 'Cantidad'));

                $lotesNormalizados[$key] = [
                    'Lote_Key'               => $key,
                    'Id_Compra_Producto'     => (int) $dItem['idCompraProducto'],
                    'Id_Productos'           => $idProd,
                    'Codigo_Producto'        => $dItem['Codigo'],
                    'Codigo'                 => $codigoCandidato,
                    'Fecha_Ingreso'          => $loteDraft['Fecha_Ingreso'] ?? now()->toDateString(),
                    'Peso_Total_Libras'      => $pesoLb,
                    'Cantidad_Total_Metros'  => $metros,
                    'Relacion_Cantidad_Peso' => $relacion,
                    'Total_Piezas'           => $totalPiezas,
                ];
                $piezasNormalizadas[$key] = $gruposLimpios;
            }
        } else {
            // Migración transparente desde borrador legado (indexado por id_producto)
            $itemsPorProducto = [];
            foreach ($detalle as $dItem) {
                $itemsPorProducto[(int) $dItem['idProductos']][] = $dItem;
            }

            foreach ($itemsPorProducto as $idProd => $listaItems) {
                $prodKeyLegacy = (string) $idProd;
                $loteLegacy = is_array($lotesRaw[$prodKeyLegacy] ?? null) ? $lotesRaw[$prodKeyLegacy] : [];
                $gruposLegacy = is_array($piezasRaw[$prodKeyLegacy] ?? null) ? $piezasRaw[$prodKeyLegacy] : [];

                // Si la medida aparece varias veces en la compra, asignamos las piezas guardadas
                // al renglón cuyos metros facturados sean más cercanos a los metros digitados en el borrador.
                $indiceDestinoGrupos = 0;
                if (count($listaItems) > 1 && !empty($gruposLegacy)) {
                    $sumaMetrosLegacy = 0.0;
                    foreach ($gruposLegacy as $g) {
                        $sumaMetrosLegacy += ((int) ($g['Cantidad'] ?? 0)) * ((float) ($g['MetrosUnitario'] ?? 0));
                    }
                    $menorDiferencia = null;
                    foreach ($listaItems as $idx => $candidato) {
                        $dif = abs(((float) $candidato['Cantidad_Total_Metros']) - $sumaMetrosLegacy);
                        if ($menorDiferencia === null || $dif < $menorDiferencia) {
                            $menorDiferencia = $dif;
                            $indiceDestinoGrupos = $idx;
                        }
                    }
                }

                foreach ($listaItems as $idx => $dItem) {
                    $key = (string) $dItem['loteKey'];
                    $pesoLb = (float) $dItem['Peso_Total_Libras'];
                    $metros = (float) $dItem['Cantidad_Total_Metros'];
                    $relacion = $metros > 0 ? ($pesoLb / $metros) : 0.0;

                    // Para medidas únicas conservamos el código del borrador (ej. L00107);
                    // para medidas repetidas usamos los códigos consecutivos sugeridos para evitar duplicados.
                    if (count($listaItems) === 1 && !empty($loteLegacy['Codigo'])) {
                        $codigoAsignado = trim((string) $loteLegacy['Codigo']);
                    } else {
                        $codigoAsignado = $dItem['Codigo_Lote_Sugerido'];
                    }
                    if (isset($codigosUsadosPorProd[$idProd][$codigoAsignado])) {
                        $codigoAsignado = $dItem['Codigo_Lote_Sugerido'];
                    }
                    $codigosUsadosPorProd[$idProd][$codigoAsignado] = true;

                    $gruposEsteItem = ($idx === $indiceDestinoGrupos)
                        ? $recalcularGrupos($gruposLegacy, $relacion)
                        : [];
                    $totalPiezas = array_sum(array_column($gruposEsteItem, 'Cantidad'));

                    $lotesNormalizados[$key] = [
                        'Lote_Key'               => $key,
                        'Id_Compra_Producto'     => (int) $dItem['idCompraProducto'],
                        'Id_Productos'           => $idProd,
                        'Codigo_Producto'        => $dItem['Codigo'],
                        'Codigo'                 => $codigoAsignado,
                        'Fecha_Ingreso'          => $loteLegacy['Fecha_Ingreso'] ?? now()->toDateString(),
                        'Peso_Total_Libras'      => $pesoLb,
                        'Cantidad_Total_Metros'  => $metros,
                        'Relacion_Cantidad_Peso' => $relacion,
                        'Total_Piezas'           => $totalPiezas,
                    ];
                    $piezasNormalizadas[$key] = $gruposEsteItem;
                }
            }
        }

        return [
            'version_esquema' => 2,
            'lotes'           => $lotesNormalizados,
            'piezasVisuales'  => $piezasNormalizadas,
        ];
    }

    public function verificarCodigoLote(Request $request)
    {
        $idProducto = (int) $request->query('idProducto');
        $codigo = trim($request->query('codigo', ''));

        if (!$idProducto || $codigo === '') {
            return response()->json(['existe' => false]);
        }

        $existe = Lote::where('id_producto', $idProducto)
            ->where('id_empresa', session('idEmpresa'))
            ->where('codigo', $codigo)
            ->where('eliminado', 0)
            ->exists();

        return response()->json(['existe' => $existe]);
    }

public function guardarAutomatico(Request $request)
{
    $idCompra = (int) $request->input('id_compra', 0);

    // 1. Validaciones preventivas
    if ($idCompra <= 0) {
        return response()->json(['success' => false, 'message' => 'Falta el ID de compra.']);
    }

    $lotes = json_decode($request->input('lotes', '[]'), true);
    $todasLasPiezas = json_decode($request->input('piezas', '[]'), true);

    if (empty($lotes)) {
        return response()->json(['success' => false, 'message' => 'No se recibieron lotes para procesar.']);
    }

    // 2. INICIO DEL BLINDAJE TOTAL
    DB::beginTransaction();

    try {
        // A. Bloquear la compra
        $compra = Compra::where('id_empresa', session('idEmpresa'))
            ->where('id_compra', $idCompra)
            ->lockForUpdate()
            ->first();

        if (!$compra) {
            throw new \Exception("Compra no encontrada.");
        }

        if ($compra->nueva_compra == 0) {
            throw new \Exception("Esta compra ya fue procesada anteriormente.");
        }

        foreach ($lotes as $lote) {
            $idProd = (int) ($lote['Id_Productos'] ?? 0);
            $loteKey = (string) ($lote['Lote_Key'] ?? $lote['Id_Compra_Producto'] ?? $idProd);
            $codigoLote = trim($lote['Codigo'] ?? '');

            if ($idProd <= 0 || $codigoLote === '') {
                throw new \Exception("Datos incompletos en uno de los lotes.");
            }

            // B. Bloquear el Producto
            $producto = DB::table('productos')
                ->where('id_producto', $idProd)
                ->where('id_empresa', session('idEmpresa'))
                ->lockForUpdate()
                ->first();

            if (!$producto) {
                throw new \Exception("El producto con ID {$idProd} no existe.");
            }

            // C. Obtener costo de bodega inicial (antes del recalculo)
            $precioDeCosto = DB::table('compra_familia')
                ->where('id_compra', $idCompra)
                ->where('id_familia', $producto->id_familia)
                ->value('precio_unitario_bodega') ?? 0;

            // D. Cálculo de correlativo único consecutivo por producto y empresa
            $ultimoCorrelativo = Lote::where('id_producto', $idProd)
                ->where('id_empresa', session('idEmpresa'))
                ->max('correlativo');
            $nuevoCorrelativo = ($ultimoCorrelativo ?? 0) + 1;

            // Evitar colisión de código de lote si existen varios lotes del mismo producto
            $codigoExistente = Lote::where('id_producto', $idProd)
                ->where('id_empresa', session('idEmpresa'))
                ->where('codigo', $codigoLote)
                ->where('eliminado', 0)
                ->exists();
            if ($codigoExistente) {
                $codigoLote = 'L' . str_pad($nuevoCorrelativo, 5, '0', STR_PAD_LEFT);
            }

            // E. CALCULAR DIFERENCIAS ANTES DE CREAR EL LOTE
            if (array_key_exists($loteKey, $todasLasPiezas)) {
                $piezasEsteLote = $todasLasPiezas[$loteKey] ?? [];
            } else {
                $piezasEsteLote = $todasLasPiezas[$idProd] ?? [];
            }

            if (empty($piezasEsteLote)) {
                throw new \Exception("El lote {$codigoLote} del producto {$producto->codigo} no tiene piezas asignadas.");
            }
            $sumaMetrosReales = 0;
            $sumaLibrasReales = 0;
            $relacionPeso = (float) ($lote['Relacion_Cantidad_Peso'] ?? 0);
            
            foreach ($piezasEsteLote as $pz) {
                $m = (float) $pz['Cantidad_Metros_Inicial'];
                $sumaMetrosReales += $m;
                $sumaLibrasReales += ($relacionPeso * $m);
            }

            $difMetros = (float) ($lote['Cantidad_Total_Metros'] ?? 0) - $sumaMetrosReales;
            $difLibras = (float) ($lote['Peso_Total_Libras'] ?? 0) - $sumaLibrasReales;

            // F. CREAR LOTE
            $loteModel = Lote::create([
                'id_compra'              => $idCompra,
                'id_empresa'             => session('idEmpresa'),
                'id_producto'            => $idProd,
                'codigo'                 => $codigoLote,
                'correlativo'            => $nuevoCorrelativo,
                'fecha_ingreso'          => $lote['Fecha_Ingreso'] ?? now(),
                'peso_total_libras'      => (float) ($lote['Peso_Total_Libras'] ?? 0),
                'cantidad_total_metros'  => (float) ($lote['Cantidad_Total_Metros'] ?? 0),
                'diferencia_metros'      => $difMetros,
                'diferencia_libras'      => $difLibras,
                'relacion_cantidad_peso' => $relacionPeso,
                'total_piezas'           => count($piezasEsteLote),
                'unidad_medida_peso'     => 'LB',
                'unidad_medida_longitud' => 'M',
                'eliminado'              => 0,
            ]);

            // G. CREAR PIEZAS Y KARDEX
            $itPieza = 1;

            foreach ($piezasEsteLote as $pieza) {
                $metros = (float) $pieza['Cantidad_Metros_Inicial'];
                $rel    = (float) ($lote['Relacion_Cantidad_Peso'] ?? 0);
                $peso   = $rel * $metros;

                $codigoPieza = $producto->codigo . '-' . $codigoLote . '-' . str_pad($itPieza, 3, '0', STR_PAD_LEFT);

                $nuevaPieza = Pieza::create([
                    'id_empresa'                 => session('idEmpresa'),
                    'id_producto'                => $idProd,
                    'id_lote'                    => $loteModel->id_lote,
                    'codigo'                     => $codigoPieza,
                    'peso_libras_inicial'        => $peso,
                    'cantidad_metros_inicial'    => $metros,
                    'peso_libras_actual'         => $peso,
                    'cantidad_metros_actual'     => $metros,
                    'estado'                     => 'ACTIVA',
                    'eliminado'                  => 0,
                ]);

                // Kardex
               MovimientoInventario::create([
                    'id_pieza'               => $nuevaPieza->id_pieza,
                    'id_producto'            => $idProd,
                    'id_compra'              => $idCompra,
                    'origen'                 => 'COMPRA',
                    'tipo'                   => 'entrada',
                    'cantidad'               => $metros,
                    'peso'                   => $peso,
                    'saldo_metros'           => $metros,
                    'saldo_libras'           => $peso,
                    'precio_unitario_bodega' => $precioDeCosto,
                    'fecha'                  => now(),
                    'id_usuario'             => session('idUsuario') ?? 1,
                    'comentario'             => "Ingreso Automático Compra ID: {$idCompra}",
                    'id_empresa'             => session('idEmpresa'),
                    'eliminado'              => 0,
                ]);

                $itPieza++;
            }

            // H. ACTUALIZACIÓN DEL STOCK EN PRODUCTO
            // USAMOS LOS VALORES REALES (LO FÍSICO) PARA EL KARDEX Y MAESTRO, NO LO FACTURADO
            $cantidadPiezasLote = count($piezasEsteLote);

            DB::table('productos')
                ->where('id_producto', $idProd)
                ->where('id_empresa', session('idEmpresa'))
                ->update([
                    'stock_actual'      => DB::raw("stock_actual + $cantidadPiezasLote"),
                    'stock_metros'      => DB::raw("stock_metros + $sumaMetrosReales"),
                    'peso_total_libras' => DB::raw("peso_total_libras + $sumaLibrasReales"),
                ]);
        }

        // ---------------------------------------------------------------------
        // PASO CLAVE: LLAMAR AL PROCESADOR DE COSTOS
        // ---------------------------------------------------------------------
        // Instanciamos el controlador de costos y ejecutamos la lógica que vimos hoy
        $costoController = new \App\Http\Controllers\Inventario\CompraCostoController();
        $resultadoCosto = $costoController->procesarCostos($request);

        // Verificamos si el proceso de costo devolvió un error
        $dataCosto = $resultadoCosto->getData();
        if ($dataCosto->status === 'error') {
            throw new \Exception("Inventario guardado pero falló el costo: " . $dataCosto->message);
        }

        // H. Finalizar Compra (Ya se hace dentro de procesarCostos, pero lo aseguramos)
        $compra->update(['nueva_compra' => 0]);

        // I. Eliminar borradores de esta compra si existían
        InventarioBorrador::where('id_compra', $idCompra)
            ->where('id_empresa', session('idEmpresa'))
            ->delete();

        DB::commit();
        return response()->json(['success' => true, 'message' => 'Inventario y Costo Promedio actualizados correctamente.']);

    } catch (\Throwable $th) {
        DB::rollBack();
        Log::error("Fallo en Ingreso de Inventario: " . $th->getMessage());
        return response()->json(['success' => false, 'message' => 'Error: ' . $th->getMessage()]);
    }
}

    public function guardarBorrador(Request $request)
    {
        try {
            $idCompra = $request->input('id_compra');
            $lotes = $request->input('lotes', '[]');
            $piezasVisuales = $request->input('piezasVisuales', '{}');

            $datosJson = json_encode([
                'version_esquema' => 2,
                'lotes' => json_decode($lotes, true),
                'piezasVisuales' => json_decode($piezasVisuales, true)
            ]);

            $borrador = InventarioBorrador::updateOrCreate(
                [
                    'id_compra' => $idCompra,
                    'id_usuario' => session('idUsuario') ?? 1,
                    'id_empresa' => session('idEmpresa'),
                ],
                [
                    'datos_json' => $datosJson,
                ]
            );

            return response()->json([
                'success' => true,
                'message' => 'Borrador guardado exitosamente.',
                'id_borrador' => $borrador->id_borrador
            ]);
        } catch (\Exception $e) {
            Log::error("Error guardando borrador de inventario: " . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error al guardar el borrador: ' . $e->getMessage()
            ]);
        }
    }

    public function eliminarBorrador($id)
    {
        try {
            $borrador = InventarioBorrador::where('id_borrador', $id)
                ->where('id_usuario', session('idUsuario') ?? 1)
                ->where('id_empresa', session('idEmpresa'))
                ->first();

            if ($borrador) {
                $borrador->delete();
            }

            return response()->json(['success' => true, 'message' => 'Borrador eliminado.']);
        } catch (\Exception $e) {
            Log::error("Error eliminando borrador de inventario: " . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Error al eliminar.']);
        }
    }
}
