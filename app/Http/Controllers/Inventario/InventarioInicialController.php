<?php

namespace App\Http\Controllers\Inventario;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class InventarioInicialController extends Controller
{

    public function index()
    {
        // 1. Traemos las familias filtradas por la empresa logueada
        $familias = DB::table('familias')
            ->where('id_empresa', session('idEmpresa'))
            ->where('inactivo', 0)
            ->orderBy('nombre')
            ->get(['id_familia', 'nombre']);

        $productos = [];

        // --- CÁLCULO DEL SIGUIENTE CÓDIGO (Tu lógica original INI-001) ---
        $codigosExistentes = DB::table('lotes')
            ->where('id_empresa', session('idEmpresa'))
            ->where('codigo', 'LIKE', 'INI-%')
            ->pluck('codigo');

        $maxNumeroIni = $codigosExistentes->map(function ($codigo) {
            return (int) substr($codigo, 4);
        })->max();

        $siguienteNumero = $maxNumeroIni ? ($maxNumeroIni + 1) : 1;
        $siguienteCodigo = 'INI-' . str_pad($siguienteNumero, 3, '0', STR_PAD_LEFT);

        return view('inventario.ajustes.inventario_inicial', compact('familias', 'productos', 'siguienteCodigo'));
    }

    /**
     * NUEVO MÉTODO: Obtener productos por familia filtrados por empresa
     */
    public function getProductosPorFamilia($id_familia)
    {
        try {
            $productos = DB::table('productos')
                ->where('id_familia', $id_familia)
                ->where('id_empresa', session('idEmpresa'))
                ->where('eliminado', 0)
                ->get(['id_producto', 'codigo', 'descripcion', 'peso_lb_mts', 'milimetros', 'pulgadas']);

            return response()->json($productos);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function store(Request $request)
    {
        // 1. Validaciones
        $request->validate([
            'id_producto' => 'required|exists:productos,id_producto',
            'codigo_lote' => 'required|string',
            'fecha'       => 'required|date',
            'metros'      => 'required|array|min:1',
            'libras'      => 'required|array|min:1',
        ]);

        $metros = $request->input('metros');
        $libras = $request->input('libras');

        // === MAGIA DE FORMATO ===
        $codigoLoteFinal = $request->codigo_lote;
        if (is_numeric($request->codigo_lote)) {
            $codigoLoteFinal = 'INI-' . str_pad($request->codigo_lote, 3, '0', STR_PAD_LEFT);
        } else {
            $codigoLoteFinal = strtoupper($request->codigo_lote);
        }

        try {
            DB::beginTransaction();

            // A. DATOS DEL PRODUCTO - El blindaje se hace solo por productos.id_empresa
            $infoProducto = DB::table('productos')
                ->join('familias', 'productos.id_familia', '=', 'familias.id_familia')
                ->where('productos.id_producto', $request->id_producto)
                ->where('productos.id_empresa', session('idEmpresa'))
                ->select('productos.codigo', 'productos.peso_lb_mts', 'productos.precio_unitario_bodega')
                ->first();

            if (!$infoProducto) {
                throw new \Exception("El producto seleccionado no pertenece a su empresa o no existe.");
            }

            if (floatval($infoProducto->peso_lb_mts ?? 0) <= 0) {
                throw new \Exception("El producto '{$infoProducto->codigo}' no tiene configurado su Peso (LB/MTS). Configúrelo primero en el catálogo de Productos antes de ingresar inventario.");
            }

            // B. CORRELATIVO LOTE
            $ultimoCorrelativo = DB::table('lotes')
                ->where('id_empresa', session('idEmpresa'))
                ->max('correlativo');

            $nuevoCorrelativo = $ultimoCorrelativo ? ($ultimoCorrelativo + 1) : 1;

            // C. TOTALES
            $totalMetros = array_sum($metros);
            $totalLibras = array_sum($libras);
            $totalPiezas = count($metros);

            // ---------------------------------------------------------
            // 2. CREAR EL LOTE
            // ---------------------------------------------------------
            $idLote = DB::table('lotes')->insertGetId([
                'id_empresa'             => session('idEmpresa'),
                'id_producto'            => $request->id_producto,
                'id_compra'              => null,
                'correlativo'            => $nuevoCorrelativo,
                'codigo'                 => $codigoLoteFinal,
                'fecha_ingreso'          => $request->fecha,
                'peso_total_libras'      => $totalLibras,
                'unidad_medida_peso'     => 'LB',
                'cantidad_total_metros'  => $totalMetros,
                'unidad_medida_longitud' => 'MTS',
                'relacion_cantidad_peso' => $infoProducto->peso_lb_mts ?? 0,
                'total_piezas'           => $totalPiezas,
                'eliminado'              => 0,
                'created_at'             => now(),
                'updated_at'             => now()
            ]);

            // ---------------------------------------------------------
            // 3. RECORRER Y GUARDAR PIEZAS
            // ---------------------------------------------------------
            foreach ($metros as $index => $m) {
                $correlativoPieza = str_pad($index + 1, 3, '0', STR_PAD_LEFT);
                $codigoPieza = "{$infoProducto->codigo}-{$codigoLoteFinal}-{$correlativoPieza}";
                $pesoPieza = $libras[$index];

                $idPieza = DB::table('piezas')->insertGetId([
                    'id_empresa'                 => session('idEmpresa'),
                    'id_producto'                => $request->id_producto,
                    'id_lote'                    => $idLote,
                    'codigo'                     => $codigoPieza,
                    'cantidad_metros_inicial'    => $m,
                    'peso_libras_inicial'        => $pesoPieza,
                    'cantidad_metros_actual'     => $m,
                    'peso_libras_actual'         => $pesoPieza,
                    'cantidad_metros_recortados' => 0,
                    'peso_libras_recortados'     => 0,
                    'cantidad_comprometida'      => 0,
                    'retirado'                   => 0,
                    'finalizado'                 => 0,
                    'estado'                     => 'ACTIVA',
                    'eliminado'                  => 0,
                    'created_at'                 => now(),
                    'updated_at'                 => now()
                ]);

                // -----------------------------------------------------
                // 4. REGISTRAR MOVIMIENTO (KÁRDEX)
                // -----------------------------------------------------
                DB::table('movimientos_inventario')->insert([
                    'id_pieza'               => $idPieza,
                    'id_empresa'             => session('idEmpresa'),
                    'id_producto'            => $request->id_producto,
                    'id_corte'               => null,
                    'id_compra'              => null,
                    'no_orden'               => null,
                    'origen'                 => 'INICIAL',
                    'tipo'                   => 'entrada',
                    'cantidad'               => $m,
                    'cantidad_solicitada'    => $m,
                    'cantidad_total_retirada'=> $m,
                    'tolerancia_aplicada'    => 0,
                    'peso'                   => $pesoPieza,
                    'peso_neto_libras'       => $pesoPieza,
                    'precio_unitario_bodega' => $infoProducto->precio_unitario_bodega ?? 0,
                    'saldo_metros'           => $m,
                    'saldo_libras'           => $pesoPieza,
                    'fecha'                  => $request->fecha . ' ' . now()->format('H:i:s'),
                    'id_usuario'             => session('idUsuario') ?? 1,
                    'comentario'             => "Carga inicial Lote: " . $codigoLoteFinal,
                    'eliminado'              => 0
                ]);
            }

            // 5. ACTUALIZAR STOCK MAESTRO
            DB::table('productos')
                ->where('id_producto', $request->id_producto)
                ->where('id_empresa', session('idEmpresa'))
                ->update([
                    'stock_metros'      => DB::raw("stock_metros + $totalMetros"),
                    'peso_total_libras' => DB::raw("peso_total_libras + $totalLibras"),
                    'stock_actual'      => DB::raw("stock_actual + $totalPiezas")
                ]);

            DB::commit();

            return response()->json([
                'status' => 'success',
                'message' => 'Inventario cargado correctamente.'
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Error en Inventario Inicial: " . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }
    /**
     * Lee los nombres de las hojas de un archivo Excel (.xlsx) para permitir elegir cuál cargar.
     */
    public function leerHojasExcel(Request $request)
    {
        $request->validate([
            'archivo_csv' => 'required|file'
        ]);

        $archivo = $request->file('archivo_csv');
        $ext = strtolower($archivo->getClientOriginalExtension());

        if ($ext !== 'xlsx') {
            return response()->json([
                'status' => 'success',
                'es_excel' => false,
                'hojas' => [],
                'hoja_sugerida' => 0
            ]);
        }

        try {
            $hojas = $this->obtenerHojasXlsx($archivo->getRealPath());
            $nombreEmpresa = mb_strtoupper(trim((string) session('nombreEmpresa', '')), 'UTF-8');
            $hojaSugerida = 0;

            if ($nombreEmpresa !== '') {
                foreach ($hojas as $idx => $h) {
                    $nombreHoja = mb_strtoupper(trim($h['name']), 'UTF-8');
                    if ($nombreHoja === $nombreEmpresa || str_contains($nombreEmpresa, $nombreHoja) || str_contains($nombreHoja, $nombreEmpresa)) {
                        $hojaSugerida = $idx;
                        break;
                    }
                }
            }

            return response()->json([
                'status' => 'success',
                'es_excel' => true,
                'hojas' => array_map(fn($h, $i) => ['index' => $i, 'name' => trim($h['name'])], $hojas, array_keys($hojas)),
                'hoja_sugerida' => $hojaSugerida
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'No se pudieron leer las hojas del archivo Excel: ' . $e->getMessage()
            ], 422);
        }
    }

    /**
     * Carga masiva de inventario inicial desde Excel (.xlsx) o CSV (.csv).
     * Agrupa todas las filas del mismo código en 1 solo Lote por producto,
     * crea las piezas físicas + movimientos de kárdex y actualiza stock_actual,
     * stock_metros y peso_total_libras en productos para la empresa logueada.
     */
    public function importarCSV(Request $request)
    {
        $request->validate([
            'archivo_csv' => 'required|file',
            'hoja'        => 'nullable|integer|min:0',
            'fecha'       => 'nullable|date'
        ]);

        $idEmpresa = session('idEmpresa');
        if (!$idEmpresa) {
            return response()->json([
                'status' => 'error',
                'message' => 'No hay una empresa activa en sesión. Inicie sesión nuevamente.'
            ], 422);
        }

        @set_time_limit(0);
        @ini_set('memory_limit', '512M');

        $archivo = $request->file('archivo_csv');
        $ext = strtolower($archivo->getClientOriginalExtension());
        $indiceHoja = (int) $request->input('hoja', 0);
        $fechaIngreso = $request->input('fecha') ?: now()->format('Y-m-d');
        $fechaHoraMovimiento = $fechaIngreso . ' ' . now()->format('H:i:s');
        $idUsuario = session('idUsuario') ?? 1;

        if (!in_array($ext, ['xlsx', 'csv', 'txt'], true)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Formato no soportado. Suba un archivo Excel (.xlsx) o CSV (.csv).'
            ], 422);
        }

        try {
            // 1. Leer filas del archivo (.xlsx o .csv)
            $filas = $ext === 'xlsx'
                ? $this->leerFilasXlsx($archivo->getRealPath(), $indiceHoja)
                : $this->leerFilasCsv($archivo->getRealPath());

            if (empty($filas)) {
                throw new \Exception('El archivo está vacío o la hoja seleccionada no contiene datos.');
            }

            // 2. Detectar columnas por encabezado (o formato legado de 3 columnas sin encabezado)
            [$colCodigo, $colLongitud, $colCantidad, $indiceInicioDatos] = $this->detectarColumnas($filas);

            // 3. Cargar catálogo de productos de la empresa logueada (1 sola consulta)
            $productosDB = DB::table('productos')
                ->where('id_empresa', $idEmpresa)
                ->where('eliminado', 0)
                ->get(['id_producto', 'codigo', 'descripcion', 'peso_lb_mts', 'precio_unitario_bodega']);

            $productosPorCodigo = [];
            $productosPorId = [];
            foreach ($productosDB as $prod) {
                $clave = mb_strtoupper(trim((string) $prod->codigo), 'UTF-8');
                $productosPorCodigo[$clave] = $prod;
                $productosPorId[$prod->id_producto] = $prod;
            }

            // 4. Agrupar filas válidas por producto (1 lote por producto) y registrar omitidas
            $gruposPorProducto = [];
            $omitidas = [];
            $filasProcesadas = 0;

            foreach ($filas as $idx => $fila) {
                if ($idx < $indiceInicioDatos) {
                    continue;
                }

                $numFila = $idx + 1;
                $rawCodigo = $this->normalizarCodigo($fila[$colCodigo] ?? null);
                $rawLongitud = $fila[$colLongitud] ?? null;
                $rawCantidad = $fila[$colCantidad] ?? null;

                $vacioCodigo = ($rawCodigo === '');
                $vacioLongitud = ($rawLongitud === null || trim((string) $rawLongitud) === '');
                $vacioCantidad = ($rawCantidad === null || trim((string) $rawCantidad) === '');

                // Ignorar líneas completamente vacías al final
                if ($vacioCodigo && $vacioLongitud && $vacioCantidad) {
                    continue;
                }

                $longitud = $this->parseNumero($rawLongitud);
                $cantidadFloat = $this->parseNumero($rawCantidad);
                $cantidad = (int) round($cantidadFloat);

                if ($vacioCodigo) {
                    $omitidas[] = [
                        'fila' => $numFila,
                        'codigo' => '(vacío)',
                        'longitud' => $rawLongitud,
                        'cantidad' => $rawCantidad,
                        'motivo' => 'Código de producto vacío'
                    ];
                    continue;
                }

                $claveCodigo = mb_strtoupper($rawCodigo, 'UTF-8');
                if (!isset($productosPorCodigo[$claveCodigo])) {
                    $omitidas[] = [
                        'fila' => $numFila,
                        'codigo' => $rawCodigo,
                        'longitud' => $rawLongitud,
                        'cantidad' => $rawCantidad,
                        'motivo' => 'Código no existe en productos de la empresa activa'
                    ];
                    continue;
                }

                if ($longitud <= 0) {
                    $omitidas[] = [
                        'fila' => $numFila,
                        'codigo' => $rawCodigo,
                        'longitud' => $rawLongitud,
                        'cantidad' => $rawCantidad,
                        'motivo' => 'Longitud vacía o menor/igual a 0'
                    ];
                    continue;
                }

                if ($cantidad <= 0) {
                    $omitidas[] = [
                        'fila' => $numFila,
                        'codigo' => $rawCodigo,
                        'longitud' => $rawLongitud,
                        'cantidad' => $rawCantidad,
                        'motivo' => 'Cantidad de barras vacía o menor/igual a 0'
                    ];
                    continue;
                }

                $producto = $productosPorCodigo[$claveCodigo];

                if (floatval($producto->peso_lb_mts ?? 0) <= 0) {
                    $omitidas[] = [
                        'fila' => $numFila,
                        'codigo' => $rawCodigo,
                        'longitud' => $rawLongitud,
                        'cantidad' => $rawCantidad,
                        'motivo' => 'Producto sin Peso (LB/MTS) configurado en catálogo (peso_lb_mts = 0)'
                    ];
                    continue;
                }

                $gruposPorProducto[$producto->id_producto][] = [
                    'longitud' => $longitud,
                    'cantidad' => $cantidad,
                    'fila'     => $numFila
                ];
                $filasProcesadas++;
            }

            if (empty($gruposPorProducto)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'No se encontraron filas válidas para cargar en la empresa activa.',
                    'omitidas' => $omitidas
                ], 422);
            }

            // 5. Ejecutar carga en transacción
            DB::beginTransaction();

            $maxNumeroIni = DB::table('lotes')
                ->where('id_empresa', $idEmpresa)
                ->where('codigo', 'LIKE', 'INI-%')
                ->select(DB::raw("MAX(CAST(SUBSTRING(codigo, 5) AS UNSIGNED)) as max_codigo"))
                ->value('max_codigo');

            $siguienteNumeroLote = $maxNumeroIni ? ((int) $maxNumeroIni + 1) : 1;

            // Correlativo por producto dentro de la empresa (igual que InventarioController)
            $correlativosPorProd = DB::table('lotes')
                ->where('id_empresa', $idEmpresa)
                ->select('id_producto', DB::raw('MAX(correlativo) as max_corr'))
                ->groupBy('id_producto')
                ->pluck('max_corr', 'id_producto')
                ->toArray();

            $ahora = now();
            $lotesCreados = 0;
            $piezasCreadas = 0;
            $totalMetrosGeneral = 0.0;
            $totalLibrasGeneral = 0.0;
            $kardexBatch = [];

            foreach ($gruposPorProducto as $idProducto => $items) {
                $infoProducto = $productosPorId[$idProducto];
                $pesoLbMts = (float) ($infoProducto->peso_lb_mts ?? 0);
                $precioBodega = (float) ($infoProducto->precio_unitario_bodega ?? 0);

                // Totales del lote único para este producto
                $totalPiezasLote = 0;
                $totalMetrosLote = 0.0;
                $totalLibrasLote = 0.0;

                foreach ($items as $it) {
                    $m = $it['longitud'];
                    $qty = $it['cantidad'];
                    $totalPiezasLote += $qty;
                    $totalMetrosLote += ($m * $qty);
                    $totalLibrasLote += (($m * $pesoLbMts) * $qty);
                }

                $codigoLoteFinal = 'INI-' . str_pad($siguienteNumeroLote, 3, '0', STR_PAD_LEFT);
                $siguienteNumeroLote++;

                $nuevoCorrelativo = ((int) ($correlativosPorProd[$idProducto] ?? 0)) + 1;
                $correlativosPorProd[$idProducto] = $nuevoCorrelativo;

                // Crear el Lote (1 por producto)
                $idLote = DB::table('lotes')->insertGetId([
                    'id_empresa'             => $idEmpresa,
                    'id_producto'            => $idProducto,
                    'id_compra'              => null,
                    'correlativo'            => $nuevoCorrelativo,
                    'codigo'                 => $codigoLoteFinal,
                    'fecha_ingreso'          => $fechaIngreso,
                    'peso_total_libras'      => round($totalLibrasLote, 4),
                    'unidad_medida_peso'     => 'LB',
                    'cantidad_total_metros'  => round($totalMetrosLote, 4),
                    'diferencia_metros'      => 0,
                    'diferencia_libras'      => 0,
                    'unidad_medida_longitud' => 'MTS',
                    'relacion_cantidad_peso' => $pesoLbMts,
                    'total_piezas'           => $totalPiezasLote,
                    'eliminado'              => 0,
                    'created_at'             => $ahora,
                    'updated_at'             => $ahora
                ]);
                $lotesCreados++;

                // Crear las Piezas secuenciales dentro del Lote y acumular Kárdex
                $indicePieza = 1;
                foreach ($items as $it) {
                    $m = $it['longitud'];
                    $qty = $it['cantidad'];
                    $pesoUnitario = round($m * $pesoLbMts, 4);

                    for ($i = 0; $i < $qty; $i++) {
                        $correlativoPieza = str_pad($indicePieza, 3, '0', STR_PAD_LEFT);
                        $codigoPieza = "{$infoProducto->codigo}-{$codigoLoteFinal}-{$correlativoPieza}";
                        $indicePieza++;

                        $idPieza = DB::table('piezas')->insertGetId([
                            'id_empresa'                 => $idEmpresa,
                            'id_producto'                => $idProducto,
                            'id_lote'                    => $idLote,
                            'codigo'                     => $codigoPieza,
                            'cantidad_metros_inicial'    => $m,
                            'peso_libras_inicial'        => $pesoUnitario,
                            'cantidad_metros_actual'     => $m,
                            'peso_libras_actual'         => $pesoUnitario,
                            'cantidad_metros_recortados' => 0,
                            'peso_libras_recortados'     => 0,
                            'cantidad_comprometida'      => 0,
                            'retirado'                   => 0,
                            'finalizado'                 => 0,
                            'estado'                     => 'ACTIVA',
                            'eliminado'                  => 0,
                            'created_at'                 => $ahora,
                            'updated_at'                 => $ahora
                        ]);

                        $kardexBatch[] = [
                            'id_pieza'                => $idPieza,
                            'id_empresa'              => $idEmpresa,
                            'id_producto'             => $idProducto,
                            'id_corte'                => null,
                            'id_compra'               => null,
                            'no_orden'                => null,
                            'origen'                  => 'INICIAL',
                            'tipo'                    => 'entrada',
                            'cantidad'                => $m,
                            'cantidad_solicitada'     => $m,
                            'cantidad_total_retirada' => $m,
                            'tolerancia_aplicada'     => 0,
                            'peso'                    => $pesoUnitario,
                            'peso_neto_libras'        => $pesoUnitario,
                            'precio_unitario_bodega'  => $precioBodega,
                            'saldo_metros'            => $m,
                            'saldo_libras'            => $pesoUnitario,
                            'fecha'                   => $fechaHoraMovimiento,
                            'id_usuario'              => $idUsuario,
                            'comentario'              => "Carga inicial Lote: {$codigoLoteFinal} (Masiva)",
                            'eliminado'               => 0,
                            'created_at'              => $ahora
                        ];

                        if (count($kardexBatch) >= 500) {
                            DB::table('movimientos_inventario')->insert($kardexBatch);
                            $kardexBatch = [];
                        }

                        $piezasCreadas++;
                    }
                }

                // Actualizar stock maestro del producto (igual que un Ingreso)
                $metrosSum = round($totalMetrosLote, 4);
                $librasSum = round($totalLibrasLote, 4);
                DB::table('productos')
                    ->where('id_producto', $idProducto)
                    ->where('id_empresa', $idEmpresa)
                    ->update([
                        'stock_actual'      => DB::raw("COALESCE(stock_actual, 0) + {$totalPiezasLote}"),
                        'stock_metros'      => DB::raw("COALESCE(stock_metros, 0) + {$metrosSum}"),
                        'peso_total_libras' => DB::raw("COALESCE(peso_total_libras, 0) + {$librasSum}")
                    ]);

                $totalMetrosGeneral += $totalMetrosLote;
                $totalLibrasGeneral += $totalLibrasLote;
            }

            if (!empty($kardexBatch)) {
                DB::table('movimientos_inventario')->insert($kardexBatch);
            }

            DB::commit();

            return response()->json([
                'status'  => 'success',
                'message' => 'Proceso de carga inicial finalizado correctamente.',
                'resumen' => [
                    'empresa'                => session('nombreEmpresa') ?? ('Empresa #' . $idEmpresa),
                    'lotes_creados'          => $lotesCreados,
                    'piezas_creadas'         => $piezasCreadas,
                    'productos_actualizados' => count($gruposPorProducto),
                    'total_metros'           => round($totalMetrosGeneral, 2),
                    'total_libras'           => round($totalLibrasGeneral, 2),
                    'filas_procesadas'       => $filasProcesadas,
                    'filas_omitidas'         => count($omitidas)
                ],
                'omitidas' => $omitidas
            ]);

        } catch (\Exception $e) {
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }
            Log::error("Error en Carga Masiva Inicial: " . $e->getMessage());
            return response()->json([
                'status'  => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Detecta los índices de columnas Código, Longitud y Cantidad en la fila de encabezados,
     * o usa el formato legado de 3 columnas (codigo, longitud, cantidad) sin encabezado.
     */
    private function detectarColumnas(array $filas): array
    {
        $primeraFila = $filas[0] ?? [];
        $colCodigo = null;
        $colLongitud = null;
        $colCantidad = null;

        foreach ($primeraFila as $idx => $valor) {
            $norm = $this->normalizarHeader((string) $valor);
            if ($norm === '') {
                continue;
            }

            if ($colCodigo === null && str_contains($norm, 'codigo') && !str_contains($norm, 'calidad')) {
                $colCodigo = $idx;
                continue;
            }
            if ($colLongitud === null && str_contains($norm, 'longitud')) {
                $colLongitud = $idx;
                continue;
            }
            if ($colCantidad === null && (str_contains($norm, 'cantidad') || str_contains($norm, 'barras') || str_contains($norm, 'piezas'))) {
                $colCantidad = $idx;
                continue;
            }
        }

        if ($colCodigo !== null && $colLongitud !== null && $colCantidad !== null) {
            return [$colCodigo, $colLongitud, $colCantidad, 1];
        }

        // Fallback: formato legado de 3 columnas sin encabezado (codigo, longitud, cantidad)
        if (count($primeraFila) >= 3 && $this->parseNumero($primeraFila[1] ?? null) > 0 && $this->parseNumero($primeraFila[2] ?? null) > 0) {
            return [0, 1, 2, 0];
        }

        throw new \Exception('No se pudieron identificar las columnas requeridas en el archivo. Asegúrese de incluir los encabezados: Código, Longitud (mts) y Cantidad (barras).');
    }

    private function normalizarHeader(string $texto): string
    {
        $texto = mb_strtolower(trim($texto), 'UTF-8');
        $buscar = ['á', 'é', 'í', 'ó', 'ú', 'ü', 'ñ'];
        $reemplazar = ['a', 'e', 'i', 'o', 'u', 'u', 'n'];
        return str_replace($buscar, $reemplazar, $texto);
    }

    private function normalizarCodigo($valor): string
    {
        if ($valor === null) {
            return '';
        }
        $str = trim((string) $valor);
        // Si Excel guardó un entero como "1811001.0"
        if (preg_match('/^\d+\.0+$/', $str)) {
            $str = preg_replace('/\.0+$/', '', $str);
        }
        return $str;
    }

    private function parseNumero($valor): float
    {
        if ($valor === null || $valor === '') {
            return 0.0;
        }
        if (is_numeric($valor)) {
            return (float) $valor;
        }
        $limpio = trim((string) $valor);
        $limpio = str_replace([' ', ','], ['', '.'], $limpio);
        return is_numeric($limpio) ? (float) $limpio : 0.0;
    }

    private function leerFilasCsv(string $rutaArchivo): array
    {
        $contenido = file_get_contents($rutaArchivo);
        if ($contenido === false) {
            throw new \Exception('No se pudo leer el archivo CSV.');
        }

        // Quitar BOM UTF-8 si existe
        $contenido = preg_replace('/^\xEF\xBB\xBF/', '', $contenido);
        $lineas = preg_split('/\r\n|\n|\r/', $contenido);

        // Detectar separador en la primera línea no vacía
        $separador = ',';
        foreach ($lineas as $linea) {
            if (trim($linea) !== '') {
                $separador = substr_count($linea, ';') > substr_count($linea, ',') ? ';' : ',';
                break;
            }
        }

        $filas = [];
        foreach ($lineas as $linea) {
            if (trim($linea) === '') {
                $filas[] = [];
                continue;
            }
            $filas[] = str_getcsv($linea, $separador);
        }

        return $filas;
    }

    private function obtenerHojasXlsx(string $rutaArchivo): array
    {
        $zip = new \ZipArchive();
        if ($zip->open($rutaArchivo) !== true) {
            throw new \Exception('No se pudo abrir el archivo Excel (.xlsx).');
        }

        try {
            $wbXmlStr = $zip->getFromName('xl/workbook.xml');
            $relsXmlStr = $zip->getFromName('xl/_rels/workbook.xml.rels');

            if ($wbXmlStr === false || $relsXmlStr === false) {
                throw new \Exception('El archivo .xlsx no tiene una estructura válida.');
            }

            $relsXml = simplexml_load_string($relsXmlStr);
            $relsMap = [];
            foreach ($relsXml->Relationship as $rel) {
                $id = (string) $rel['Id'];
                $target = ltrim((string) $rel['Target'], '/');
                if (!str_starts_with($target, 'xl/')) {
                    $target = 'xl/' . $target;
                }
                $relsMap[$id] = $target;
            }

            $wbXml = simplexml_load_string($wbXmlStr);
            $wbXml->registerXPathNamespace('main', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
            $wbXml->registerXPathNamespace('r', 'http://schemas.openxmlformats.org/officeDocument/2006/relationships');

            $hojas = [];
            foreach ($wbXml->sheets->sheet as $sheet) {
                $attrs = $sheet->attributes();
                $rAttrs = $sheet->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships');
                $rId = (string) $rAttrs['id'];
                if (isset($relsMap[$rId])) {
                    $hojas[] = [
                        'name'   => (string) $attrs['name'],
                        'target' => $relsMap[$rId]
                    ];
                }
            }

            return $hojas;
        } finally {
            $zip->close();
        }
    }

    private function leerFilasXlsx(string $rutaArchivo, int $indiceHoja = 0): array
    {
        $hojas = $this->obtenerHojasXlsx($rutaArchivo);
        if (!isset($hojas[$indiceHoja])) {
            throw new \Exception("La hoja seleccionada (#{$indiceHoja}) no existe en el archivo Excel.");
        }

        $zip = new \ZipArchive();
        if ($zip->open($rutaArchivo) !== true) {
            throw new \Exception('No se pudo abrir el archivo Excel (.xlsx).');
        }

        try {
            // 1. Leer Shared Strings si existe
            $sharedStrings = [];
            $ssStr = $zip->getFromName('xl/sharedStrings.xml');
            if ($ssStr !== false) {
                $ssXml = simplexml_load_string($ssStr);
                if ($ssXml !== false) {
                    foreach ($ssXml->si as $si) {
                        if (isset($si->t)) {
                            $sharedStrings[] = (string) $si->t;
                        } else {
                            $texto = '';
                            foreach ($si->r as $r) {
                                $texto .= (string) $r->t;
                            }
                            $sharedStrings[] = $texto;
                        }
                    }
                }
            }

            // 2. Leer XML de la hoja seleccionada
            $sheetXmlStr = $zip->getFromName($hojas[$indiceHoja]['target']);
            if ($sheetXmlStr === false) {
                throw new \Exception('No se pudo leer el contenido de la hoja seleccionada.');
            }

            $sheetXml = simplexml_load_string($sheetXmlStr);
            if ($sheetXml === false || !isset($sheetXml->sheetData)) {
                return [];
            }

            $filas = [];
            foreach ($sheetXml->sheetData->row as $row) {
                $rowNum = isset($row['r']) ? ((int) $row['r'] - 1) : count($filas);
                // Rellenar filas saltadas para mantener números de fila reales de Excel
                while (count($filas) < $rowNum) {
                    $filas[] = [];
                }

                $filaActual = [];
                $colFallback = 0;

                foreach ($row->c as $c) {
                    $coord = (string) $c['r'];
                    if ($coord !== '' && preg_match('/^([A-Z]+)/', $coord, $m)) {
                        $colIdx = $this->letrasColumnaAIndice($m[1]);
                    } else {
                        $colIdx = $colFallback;
                    }
                    $colFallback = $colIdx + 1;

                    $tipo = (string) $c['t'];
                    $valor = null;

                    if ($tipo === 's') {
                        $ssIdx = (int) $c->v;
                        $valor = $sharedStrings[$ssIdx] ?? '';
                    } elseif ($tipo === 'inlineStr') {
                        if (isset($c->is->t)) {
                            $valor = (string) $c->is->t;
                        } else {
                            $texto = '';
                            if (isset($c->is->r)) {
                                foreach ($c->is->r as $r) {
                                    $texto .= (string) $r->t;
                                }
                            }
                            $valor = $texto;
                        }
                    } elseif (isset($c->v)) {
                        $valor = (string) $c->v;
                    }

                    $filaActual[$colIdx] = $valor;
                }

                $filas[$rowNum] = $filaActual;
            }

            return $filas;
        } finally {
            $zip->close();
        }
    }

    private function letrasColumnaAIndice(string $letras): int
    {
        $indice = 0;
        $len = strlen($letras);
        for ($i = 0; $i < $len; $i++) {
            $indice = $indice * 26 + (ord($letras[$i]) - ord('A') + 1);
        }
        return $indice - 1;
    }

    /**
     * Buscador rápido por código, descripción o medida (mm / pulgadas) para Carga Inicial.
     */
    public function buscarProductos(Request $request)
    {
        $q = trim((string) $request->input('q', ''));
        $idEmpresa = session('idEmpresa');

        if (mb_strlen($q) < 1) {
            return response()->json([]);
        }

        $like = '%' . $q . '%';

        $productos = DB::table('productos as p')
            ->leftJoin('familias as f', function ($join) {
                $join->on('p.id_familia', '=', 'f.id_familia')
                     ->on('p.id_empresa', '=', 'f.id_empresa');
            })
            ->where('p.id_empresa', $idEmpresa)
            ->where('p.eliminado', 0)
            ->where(function ($sub) use ($like) {
                $sub->where('p.codigo', 'like', $like)
                    ->orWhere('p.descripcion', 'like', $like)
                    ->orWhere('p.milimetros', 'like', $like)
                    ->orWhere('p.pulgadas', 'like', $like)
                    ->orWhere('f.nombre', 'like', $like);
            })
            ->select(
                'p.id_producto',
                'p.id_familia',
                'p.codigo',
                'p.descripcion',
                'p.milimetros',
                'p.pulgadas',
                'p.peso_lb_mts',
                'f.nombre as familia_nombre'
            )
            ->orderBy('p.codigo')
            ->limit(30)
            ->get();

        return response()->json($productos);
    }
}
