<?php

namespace App\Http\Controllers\Inventario;

use App\Http\Controllers\Controller;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Barryvdh\DomPDF\Facade\Pdf;

use function Symfony\Component\String\s;

class InventarioAjusteController extends Controller
{
    // 1. Obtener todos los productos (Protegido por empresa)
    public function getProductos() {
        return DB::table('productos')
            ->where('id_empresa', session('idEmpresa'))
            ->select('id_producto', 'descripcion', 'codigo')
            ->get();
    }

    public function storeReingreso(Request $request)
    {
        $request->validate([
            'id_lote'  => 'required|integer',
            'cantidad' => 'required|numeric|min:0.0001',
            'motivo'   => 'required|string|max:255'
        ]);

        DB::beginTransaction();
        try {
            $idEmpresa = session('idEmpresa');

            // 1. Obtener datos del Lote y Producto filtrados por empresa
            $lote = DB::table('lotes')
                ->where('id_lote', $request->id_lote)
                ->where('id_empresa', $idEmpresa)
                ->first();

            if (!$lote) {
                throw new \Exception("El lote seleccionado no existe.");
            }

            $producto = DB::table('productos')
                ->where('id_producto', $lote->id_producto)
                ->where('id_empresa', $idEmpresa)
                ->first();

            if (!$producto) {
                throw new \Exception("El producto asociado al lote no existe.");
            }

            $precioUnitario = $producto->precio_unitario_bodega ?? 0;

            // 2. Generar identidad automática (Filtrado por empresa)
            $conteoPiezas = DB::table('piezas')
                ->where('id_lote', $lote->id_lote)
                ->where('id_empresa', $idEmpresa)
                ->count();

            $nuevoCorrelativo = str_pad($conteoPiezas + 1, 3, "0", STR_PAD_LEFT);
            $nuevoCodigoPieza = $producto->codigo . "-" . $lote->codigo . "-" . $nuevoCorrelativo;

            // 3. Cálculo de peso con precisión
            $factorPeso = floatval($producto->peso_lb_mts ?? 0);
            if ($factorPeso <= 0 && !empty($lote->relacion_cantidad_peso)) {
                $factorPeso = floatval($lote->relacion_cantidad_peso);
            }
            $metrosReingreso = round(floatval($request->cantidad), 4);
            $pesoReingreso = round($metrosReingreso * $factorPeso, 4);

            // 4. Crear la nueva pieza (Lleva el id_empresa)
            $idNuevaPieza = DB::table('piezas')->insertGetId([
                'id_lote'                 => $lote->id_lote,
                'id_producto'             => $lote->id_producto,
                'codigo'                  => $nuevoCodigoPieza,
                'cantidad_metros_inicial' => $metrosReingreso,
                'cantidad_metros_actual'  => $metrosReingreso,
                'peso_libras_inicial'     => $pesoReingreso,
                'peso_libras_actual'      => $pesoReingreso,
                'cantidad_metros_recortados' => 0,
                'peso_libras_recortados'    => 0,
                'cantidad_comprometida'     => 0,
                'estado'                    => 'ACTIVA',
                'id_empresa'                => $idEmpresa,
                'eliminado'                 => 0,
                'finalizado'                => 0,
                'created_at'                => now(),
                'updated_at'                => now()
            ]);

            // 5. Actualizar totales en cascada (metros, libras y conteo de piezas)
            $this->actualizarTotales($lote->id_lote, $lote->id_producto);

            // 6. REGISTRO EN EL KARDEX (Protegido por empresa)
            DB::table('movimientos_inventario')->insert([
                'id_pieza'                => $idNuevaPieza,
                'id_producto'             => $lote->id_producto,
                'id_empresa'              => $idEmpresa,
                'tipo'                    => 'reingreso_por_corte',
                'cantidad'                => $metrosReingreso,
                'cantidad_total_retirada' => $metrosReingreso,
                'cantidad_solicitada'     => $metrosReingreso,
                'peso'                    => $pesoReingreso,
                'peso_neto_libras'        => $pesoReingreso,
                'precio_unitario_bodega'  => $precioUnitario,
                'saldo_metros'            => $metrosReingreso,
                'saldo_libras'            => $pesoReingreso,
                'fecha'                   => now(),
                'comentario'              => "Reingreso de retal: " . $request->motivo,
                'origen'                  => 'LOCALIZADOR_REINGRESO',
                'id_usuario'              => session('idUsuario'),
                'eliminado'               => 0,
                'created_at'              => now()
            ]);

            DB::commit();
            return response()->json([
                'status'  => 'success',
                'message' => "Pieza {$nuevoCodigoPieza} creada exitosamente con {$metrosReingreso} mts."
            ]);

        } catch (\Exception $e) {
            DB::rollback();
            return response()->json(['status' => 'error', 'message' => $e->getMessage()]);
        }
    }

    /**
     * Función auxiliar para recalcular totales en cascada en lotes y productos
     * (metros, libras y conteo real de piezas activas).
     */
    private function actualizarTotales($id_lote, $id_producto) {
        $idEmpresa = session('idEmpresa');

        // Sumar Lote (Solo piezas no eliminadas de esta empresa)
        $totL = DB::table('piezas')
            ->where('id_lote', $id_lote)
            ->where('id_empresa', $idEmpresa)
            ->where('eliminado', 0)
            ->selectRaw('COALESCE(SUM(cantidad_metros_actual), 0) as mts, COALESCE(SUM(peso_libras_actual), 0) as lbs, COUNT(CASE WHEN cantidad_metros_actual > 0.0001 THEN 1 END) as pz')
            ->first();

        DB::table('lotes')
            ->where('id_lote', $id_lote)
            ->where('id_empresa', $idEmpresa)
            ->update([
                'cantidad_total_metros' => round((float) ($totL->mts ?? 0), 4),
                'peso_total_libras'     => max(0, round((float) ($totL->lbs ?? 0), 4)),
                'total_piezas'          => (int) ($totL->pz ?? 0),
                'updated_at'            => now(),
            ]);

        // Sumar Producto (Solo lotes no eliminados de esta empresa)
        $totP = DB::table('lotes')
            ->where('id_producto', $id_producto)
            ->where('id_empresa', $idEmpresa)
            ->where('eliminado', 0)
            ->selectRaw('COALESCE(SUM(cantidad_total_metros), 0) as mts, COALESCE(SUM(peso_total_libras), 0) as lbs, COALESCE(SUM(total_piezas), 0) as pz')
            ->first();

        DB::table('productos')
            ->where('id_producto', $id_producto)
            ->where('id_empresa', $idEmpresa)
            ->update([
                'stock_metros'      => round((float) ($totP->mts ?? 0), 4),
                'peso_total_libras' => max(0, round((float) ($totP->lbs ?? 0), 4)),
                'stock_actual'      => (int) ($totP->pz ?? 0),
            ]);
    }

    public function obtenerKardex($id_pieza)
    {
       return DB::table('movimientos_inventario as m')
        ->join('users as u', 'm.id_usuario', '=', 'u.id')
        ->join('piezas as pi', 'm.id_pieza', '=', 'pi.id_pieza')
        ->join('productos as p', 'pi.id_producto', '=', 'p.id_producto')
        ->join('familias as f', 'p.id_familia', '=', 'f.id_familia')
        ->where('m.id_pieza', $id_pieza)
        ->where('m.id_empresa', session('idEmpresa'))
        ->where('pi.id_empresa', session('idEmpresa'))
        ->where('p.id_empresa', session('idEmpresa'))
        ->select(
            'm.*',
            'u.name as nombre_usuario',
            'f.nombre as familia_nombre',
            'p.descripcion as producto_nombre',
            'p.milimetros',
            'p.pulgadas'
        )
        ->orderBy('m.fecha', 'desc')
        ->get();
    }

    public function getLotes($id_producto) {
        return DB::table('lotes')
            ->where('id_producto', $id_producto)
            ->where('id_empresa', session('idEmpresa'))
            ->where('eliminado', 0)
            ->select('id_lote', 'codigo', 'fecha_ingreso')
            ->get();
    }

    public function getPiezas($id_lote) {
        return DB::table('piezas')
            ->where('id_lote', $id_lote)
            ->where('id_empresa', session('idEmpresa'))
            ->where('eliminado', 0)
            ->where('finalizado', 0)
            ->select('id_pieza', 'codigo', 'cantidad_metros_actual')
            ->get();
    }

    public function index()
    {
        $idEmpresa = session('idEmpresa');

        $familias = DB::table('familias')
            ->where('id_empresa', $idEmpresa)
            ->where('inactivo', 0)
            ->orderBy('nombre')
            ->get();

        $stockPiezas = DB::table('piezas')
            ->select('id_producto', DB::raw('SUM(cantidad_metros_actual) as metros_disponibles'))
            ->where('id_empresa', $idEmpresa)
            ->where('eliminado', 0)
            ->groupBy('id_producto');

        $productos = DB::table('productos as p')
            ->leftJoinSub($stockPiezas, 's', 's.id_producto', '=', 'p.id_producto')
            ->where('p.id_empresa', $idEmpresa)
            ->where('p.eliminado', 0)
            ->select(
                'p.id_producto',
                'p.id_familia',
                'p.codigo',
                'p.descripcion',
                'p.milimetros',
                'p.pulgadas',
                'p.peso_lb_mts',
                DB::raw('IFNULL(s.metros_disponibles, 0) as metros_disponibles')
            )
            ->orderBy('p.descripcion')
            ->get();

        return view('inventario.ajustes.ajuste_individual', compact('productos', 'familias'));
    }

    public function buscarPieza(Request $request)
    {
        $idEmpresa = session('idEmpresa');
        $query = DB::table('piezas')
            ->join('productos', function ($join) {
                $join->on('piezas.id_producto', '=', 'productos.id_producto')
                     ->on('piezas.id_empresa', '=', 'productos.id_empresa');
            })
            ->leftJoin('lotes', function ($join) {
                $join->on('piezas.id_lote', '=', 'lotes.id_lote')
                     ->on('piezas.id_empresa', '=', 'lotes.id_empresa');
            })
            ->where('piezas.id_empresa', $idEmpresa)
            ->where('piezas.eliminado', 0);

        if ($request->filled('id_pieza')) {
            $query->where('piezas.id_pieza', (int) $request->id_pieza);
        } elseif ($request->filled('codigo')) {
            $query->where('piezas.codigo', trim((string) $request->codigo));
        } else {
            return response()->json(['status' => 'error', 'message' => 'Debe indicar una pieza o código a buscar.']);
        }

        $pieza = $query->select(
            'piezas.*',
            'productos.descripcion as nombre_producto',
            'productos.peso_lb_mts',
            'lotes.codigo as codigo_lote',
            'lotes.relacion_cantidad_peso'
        )->first();

        if (!$pieza) {
            return response()->json(['status' => 'error', 'message' => 'No se encontró ninguna pieza activa con ese identificador o código.']);
        }

        return response()->json(['status' => 'success', 'data' => $pieza]);
    }

    public function store(Request $request)
    {
        if ($request->tipo_ajuste === 'REINGRESO') {
            return $this->storeReingreso($request);
        }

        if ($request->tipo_ajuste === 'REAJUSTE_MEDIDA') {
            return $this->storeReajusteMedida($request);
        }

        if ($request->tipo_ajuste === 'ELIMINAR_PIEZA') {
            return $this->storeEliminarPieza($request);
        }

        $request->validate([
            'id_pieza'    => 'required|integer',
            'tipo_ajuste' => 'required|in:SUMA,RESTA',
            'cantidad'    => 'required|numeric|min:0.0001',
            'motivo'      => 'required|string|max:255'
        ]);

        DB::beginTransaction();
        try {
            $idEmpresa = session('idEmpresa');

            $pieza = DB::table('piezas')
                ->where('id_pieza', $request->id_pieza)
                ->where('id_empresa', $idEmpresa)
                ->where('eliminado', 0)
                ->lockForUpdate()->first();

            if (!$pieza) throw new \Exception("La pieza no existe o fue eliminada.");

            $lote = DB::table('lotes')
                ->where('id_lote', $pieza->id_lote)
                ->where('id_empresa', $idEmpresa)
                ->first();

            $producto = DB::table('productos')
                ->where('id_producto', $pieza->id_producto)
                ->where('id_empresa', $idEmpresa)
                ->first();

            $precioUnitario = $producto->precio_unitario_bodega ?? 0;

            $factorPeso = floatval($producto->peso_lb_mts ?? 0);
            if ($factorPeso <= 0 && !empty($lote->relacion_cantidad_peso)) {
                $factorPeso = floatval($lote->relacion_cantidad_peso);
            }
            $metrosAjuste = round(floatval($request->cantidad), 4);
            $pesoAjuste = round($metrosAjuste * $factorPeso, 4);

            $finalizado = (int) ($pieza->finalizado ?? 0);
            $estadoPieza = $pieza->estado ?? 'ACTIVA';

            if ($request->tipo_ajuste == 'RESTA') {
                if (round((float) $pieza->cantidad_metros_actual, 4) < $metrosAjuste) {
                    throw new \Exception("No hay suficiente metraje en la pieza para restar.");
                }
                $nuevoMetraje = round((float) $pieza->cantidad_metros_actual - $metrosAjuste, 4);
                $nuevoPeso = max(0, round((float) $pieza->peso_libras_actual - $pesoAjuste, 4));
                if ($nuevoMetraje <= 0.0001) {
                    $nuevoMetraje = 0;
                    $nuevoPeso = 0;
                    $finalizado = 1;
                }
            } else {
                $nuevoMetraje = round((float) $pieza->cantidad_metros_actual + $metrosAjuste, 4);
                $nuevoPeso = round((float) $pieza->peso_libras_actual + $pesoAjuste, 4);
                $finalizado = 0;
                $estadoPieza = 'ACTIVA';
            }

            // ACTUALIZACIÓN EN CASCADA CON FILTRO DE EMPRESA
            DB::table('piezas')
                ->where('id_pieza', $request->id_pieza)
                ->where('id_empresa', $idEmpresa)
                ->update([
                    'cantidad_metros_actual' => $nuevoMetraje,
                    'peso_libras_actual'     => max(0, $nuevoPeso),
                    'finalizado'             => $finalizado,
                    'estado'                 => $estadoPieza,
                    'updated_at'             => now()
                ]);

            $this->actualizarTotales($pieza->id_lote, $pieza->id_producto);

            DB::table('movimientos_inventario')->insert([
                'id_pieza'                => $pieza->id_pieza,
                'id_producto'             => $pieza->id_producto,
                'id_empresa'              => $idEmpresa,
                'tipo'                    => ($request->tipo_ajuste == 'RESTA') ? 'ajuste_salida' : 'ajuste_entrada',
                'cantidad'                => $metrosAjuste,
                'cantidad_solicitada'     => $metrosAjuste,
                'cantidad_total_retirada' => $metrosAjuste,
                'peso'                    => $pesoAjuste,
                'peso_neto_libras'        => $pesoAjuste,
                'precio_unitario_bodega'  => $precioUnitario,
                'saldo_metros'            => $nuevoMetraje,
                'saldo_libras'            => max(0, $nuevoPeso),
                'fecha'                   => now(),
                'comentario'              => "Ajuste individual: " . $request->motivo,
                'origen'                  => 'AJUSTE_MANUAL',
                'id_usuario'              => session('idUsuario'),
                'eliminado'               => 0,
                'created_at'              => now()
            ]);

            DB::commit();
            return response()->json(['status' => 'success', 'message' => 'Longitud, Peso y Kardex sincronizados correctamente.']);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => $e->getMessage()]);
        }
    }

    /**
     * Reajuste de medida real de una pieza ya ingresada (entrada o salida según nueva medida final).
     * Permite llevar la pieza a 0 (finalizada) y, opcionalmente, corregir también la medida inicial
     * cuando se trata de un error de digitación al ingresar la compra.
     */
    public function storeReajusteMedida(Request $request)
    {
        $request->validate([
            'id_pieza'         => 'required|integer',
            'cantidad'         => 'required|numeric|min:0',
            'motivo'           => 'required|string|max:255',
            'corregir_inicial' => 'nullable|boolean'
        ]);

        DB::beginTransaction();
        try {
            $idEmpresa = session('idEmpresa');
            $corregirInicial = $request->boolean('corregir_inicial');

            $pieza = DB::table('piezas')
                ->where('id_pieza', $request->id_pieza)
                ->where('id_empresa', $idEmpresa)
                ->where('eliminado', 0)
                ->lockForUpdate()
                ->first();

            if (!$pieza) {
                throw new \Exception("La pieza seleccionada no existe o ya fue eliminada.");
            }

            $lote = DB::table('lotes')
                ->where('id_lote', $pieza->id_lote)
                ->where('id_empresa', $idEmpresa)
                ->first();

            $producto = DB::table('productos')
                ->where('id_producto', $pieza->id_producto)
                ->where('id_empresa', $idEmpresa)
                ->first();

            $precioUnitario = $producto->precio_unitario_bodega ?? 0;

            $metrosAntes = round((float) $pieza->cantidad_metros_actual, 4);
            $pesoAntes = round((float) $pieza->peso_libras_actual, 4);
            $nuevaMedida = round((float) $request->cantidad, 4);
            if ($nuevaMedida <= 0.0001) {
                $nuevaMedida = 0;
            }
            $deltaMetros = round($nuevaMedida - $metrosAntes, 4);

            if (abs($deltaMetros) < 0.0001) {
                throw new \Exception("La nueva medida ({$nuevaMedida} m) es igual al metraje actual de la pieza. No hay diferencia que reajustar.");
            }

            $factorPeso = floatval($producto->peso_lb_mts ?? 0);
            if ($factorPeso <= 0 && !empty($lote->relacion_cantidad_peso)) {
                $factorPeso = floatval($lote->relacion_cantidad_peso);
            }

            $esEntrada = $deltaMetros > 0;
            $absDeltaMetros = abs($deltaMetros);

            if ($nuevaMedida == 0) {
                // Al bajar a 0, descargamos exactamente el peso restante y finalizamos la pieza
                $pesoDiferencia = $pesoAntes;
                $nuevoPesoActual = 0;
                $finalizado = 1;
                $estadoPieza = $pieza->estado ?? 'ACTIVA';
            } else {
                $pesoDiferencia = round($absDeltaMetros * $factorPeso, 4);
                $nuevoPesoActual = $esEntrada
                    ? round($pesoAntes + $pesoDiferencia, 4)
                    : max(0, round($pesoAntes - $pesoDiferencia, 4));
                $finalizado = 0;
                $estadoPieza = 'ACTIVA';
            }

            $updatePieza = [
                'cantidad_metros_actual' => $nuevaMedida,
                'peso_libras_actual'     => $nuevoPesoActual,
                'finalizado'             => $finalizado,
                'estado'                 => $estadoPieza,
                'updated_at'             => now()
            ];

            // Solo corregir medida/peso inicial si el usuario marcó que es corrección de ingreso de compra
            if ($corregirInicial) {
                $nuevoMetrosInicial = max($nuevaMedida, round((float) $pieza->cantidad_metros_inicial + $deltaMetros, 4));
                $nuevoPesoInicial = max($nuevoPesoActual, round((float) $pieza->peso_libras_inicial + ($esEntrada ? $pesoDiferencia : -$pesoDiferencia), 4));
                $updatePieza['cantidad_metros_inicial'] = $nuevoMetrosInicial;
                $updatePieza['peso_libras_inicial'] = $nuevoPesoInicial;
            }

            DB::table('piezas')
                ->where('id_pieza', $pieza->id_pieza)
                ->where('id_empresa', $idEmpresa)
                ->update($updatePieza);

            $this->actualizarTotales($pieza->id_lote, $pieza->id_producto);

            $signo = $esEntrada ? '+' : '-';
            $etiquetaTipo = $corregirInicial ? 'Reajuste medida (corrección ingreso)' : 'Reajuste medida';
            $comentario = sprintf(
                '%s %s (%.4fm -> %.4fm, dif: %s%.4fm): %s',
                $etiquetaTipo,
                $pieza->codigo,
                $metrosAntes,
                $nuevaMedida,
                $signo,
                $absDeltaMetros,
                $request->motivo
            );

            DB::table('movimientos_inventario')->insert([
                'id_pieza'                => $pieza->id_pieza,
                'id_producto'             => $pieza->id_producto,
                'id_empresa'              => $idEmpresa,
                'tipo'                    => $esEntrada ? 'ajuste_entrada' : 'ajuste_salida',
                'cantidad'                => $absDeltaMetros,
                'cantidad_solicitada'     => $absDeltaMetros,
                'cantidad_total_retirada' => $absDeltaMetros,
                'peso'                    => $pesoDiferencia,
                'peso_neto_libras'        => $pesoDiferencia,
                'precio_unitario_bodega'  => $precioUnitario,
                'saldo_metros'            => $nuevaMedida,
                'saldo_libras'            => $nuevoPesoActual,
                'fecha'                   => now(),
                'comentario'              => mb_substr($comentario, 0, 255, 'UTF-8'),
                'origen'                  => 'REAJUSTE_MEDIDA',
                'id_usuario'              => session('idUsuario'),
                'eliminado'               => 0,
                'created_at'              => now()
            ]);

            DB::commit();
            $extraFin = ($nuevaMedida == 0) ? ' Pieza finalizada en 0.' : '';
            $extraIni = $corregirInicial ? ' Medida inicial de ingreso corregida.' : '';
            return response()->json([
                'status'  => 'success',
                'message' => sprintf(
                    'Pieza %s reajustada de %.4f m a %.4f m (dif: %s%.4f m / %s%.4f lb).%s%s Lote, producto y Kardex actualizados.',
                    $pieza->codigo,
                    $metrosAntes,
                    $nuevaMedida,
                    $signo,
                    $absDeltaMetros,
                    $signo,
                    $pesoDiferencia,
                    $extraFin,
                    $extraIni
                )
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => $e->getMessage()]);
        }
    }

    /**
     * Elimina (borrado lógico) una pieza completa y descuenta sus metros, libras y conteo de piezas
     * en lote, producto y Kardex.
     */
    public function storeEliminarPieza(Request $request)
    {
        $request->validate([
            'id_pieza' => 'required|integer',
            'motivo'   => 'required|string|max:255'
        ]);

        DB::beginTransaction();
        try {
            $idEmpresa = session('idEmpresa');

            $pieza = DB::table('piezas')
                ->where('id_pieza', $request->id_pieza)
                ->where('id_empresa', $idEmpresa)
                ->where('eliminado', 0)
                ->lockForUpdate()
                ->first();

            if (!$pieza) {
                throw new \Exception("La pieza seleccionada no existe o ya fue eliminada.");
            }

            // Proteger integridad si la pieza ya tiene despachos o cotizaciones activas
            $enOrdenActiva = DB::table('ordenes_despacho_detalle as d')
                ->join('ordenes_despacho as o', 'o.id_orden_despacho', '=', 'd.id_orden_despacho')
                ->where('d.id_pieza', $pieza->id_pieza)
                ->where('d.id_empresa', $idEmpresa)
                ->where('o.estado', '!=', 'ANULADA')
                ->exists();

            if ($enOrdenActiva) {
                throw new \Exception("No se puede eliminar la pieza {$pieza->codigo} porque está vinculada a una Orden de Despacho o Cotización activa.");
            }

            $producto = DB::table('productos')
                ->where('id_producto', $pieza->id_producto)
                ->where('id_empresa', $idEmpresa)
                ->first();

            $precioUnitario = $producto->precio_unitario_bodega ?? 0;
            $metrosEliminar = round((float) $pieza->cantidad_metros_actual, 4);
            $pesoEliminar = round((float) $pieza->peso_libras_actual, 4);

            // 1. Marcar pieza eliminada y saldos en 0
            DB::table('piezas')
                ->where('id_pieza', $pieza->id_pieza)
                ->where('id_empresa', $idEmpresa)
                ->update([
                    'cantidad_metros_actual' => 0,
                    'peso_libras_actual'     => 0,
                    'estado'                 => 'ELIMINADA',
                    'finalizado'             => 1,
                    'eliminado'              => 1,
                    'updated_at'             => now()
                ]);

            // 2. Recalcular lote y producto (descuenta metros, libras y 1 pieza en total_piezas / stock_actual)
            $this->actualizarTotales($pieza->id_lote, $pieza->id_producto);

            // 3. Registrar salida en Kardex para mantener conciliación con Cierre Diario y Reportes
            if ($metrosEliminar > 0 || $pesoEliminar > 0) {
                $comentario = sprintf(
                    'Eliminación pieza completa %s (-%.4fm / -%.4flb): %s',
                    $pieza->codigo,
                    $metrosEliminar,
                    $pesoEliminar,
                    $request->motivo
                );

                DB::table('movimientos_inventario')->insert([
                    'id_pieza'                => $pieza->id_pieza,
                    'id_producto'             => $pieza->id_producto,
                    'id_empresa'              => $idEmpresa,
                    'tipo'                    => 'ajuste_salida',
                    'cantidad'                => $metrosEliminar,
                    'cantidad_solicitada'     => $metrosEliminar,
                    'cantidad_total_retirada' => $metrosEliminar,
                    'peso'                    => $pesoEliminar,
                    'peso_neto_libras'        => $pesoEliminar,
                    'precio_unitario_bodega'  => $precioUnitario,
                    'saldo_metros'            => 0,
                    'saldo_libras'            => 0,
                    'fecha'                   => now(),
                    'comentario'              => mb_substr($comentario, 0, 255, 'UTF-8'),
                    'origen'                  => 'ELIMINACION_PIEZA',
                    'id_usuario'              => session('idUsuario'),
                    'eliminado'               => 0,
                    'created_at'              => now()
                ]);
            }

            DB::commit();
            return response()->json([
                'status'  => 'success',
                'message' => sprintf(
                    'Pieza %s eliminada correctamente. Se descontaron %.4f m y %.4f lb del lote, producto y Kardex.',
                    $pieza->codigo,
                    $metrosEliminar,
                    $pesoEliminar
                )
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => $e->getMessage()]);
        }
    }

    /**
     * Garantiza que la tabla bitacora_lotes_eliminados exista (seguro para despliegues sin SSH migrate).
     */
    public static function asegurarTablaBitacoraLotesEliminados(): void
    {
        if (!Schema::hasTable('bitacora_lotes_eliminados')) {
            Schema::create('bitacora_lotes_eliminados', function (Blueprint $table) {
                $table->bigIncrements('id_bitacora');
                $table->integer('id_empresa')->index();
                $table->integer('id_producto')->index();
                $table->string('codigo_producto', 100)->nullable();
                $table->string('descripcion_producto', 255)->nullable();
                $table->integer('id_lote')->index();
                $table->string('codigo_lote', 100);
                $table->date('fecha_ingreso_lote')->nullable();
                $table->integer('total_piezas_eliminadas')->default(0);
                $table->decimal('metros_eliminados', 12, 4)->default(0);
                $table->decimal('libras_eliminadas', 12, 4)->default(0);
                $table->longText('detalle_piezas')->nullable();
                $table->string('motivo', 500);
                $table->integer('id_usuario')->nullable()->index();
                $table->string('nombre_usuario', 150)->nullable();
                $table->string('ip_origen', 45)->nullable();
                $table->dateTime('fecha_eliminacion');
                $table->timestamps();
            });
        }
    }

    /**
     * Elimina lógicamente un lote completo de Carga Inicial / Ajuste (solo Roles 1 y 4),
     * validando que no provenga de una Compra formal y que ninguna pieza tenga movimientos
     * de salida, recortes o cotizaciones/órdenes activas. Registra Kardex y Bitácora.
     */
    public function eliminarLote(Request $request)
    {
        if (!Auth::check() || !in_array((int) Auth::user()->id_rol, [1, 4], true)) {
            return response()->json([
                'status'  => 'error',
                'message' => '🚫 Acceso denegado: Solo Administrador o Superusuario pueden eliminar lotes.'
            ], 403);
        }

        $idLote = (int) $request->input('id_lote');
        $motivo = trim((string) $request->input('motivo', ''));

        if ($idLote <= 0) {
            return response()->json([
                'status'  => 'error',
                'message' => 'No se especificó un lote válido para eliminar.'
            ], 422);
        }

        if (mb_strlen($motivo, 'UTF-8') < 5) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Debe ingresar el motivo de eliminación (mínimo 5 caracteres) para guardar en la bitácora.'
            ], 422);
        }

        if (mb_strlen($motivo, 'UTF-8') > 500) {
            $motivo = mb_substr($motivo, 0, 500, 'UTF-8');
        }

        // Asegurar tabla de bitácora ANTES de abrir la transacción (DDL hace commit implícito en MySQL)
        self::asegurarTablaBitacoraLotesEliminados();

        DB::beginTransaction();
        try {
            $idEmpresa = session('idEmpresa');
            if (!$idEmpresa) {
                throw new \Exception('Sesión de empresa no válida. Recargue la página e intente de nuevo.');
            }

            $lote = DB::table('lotes')
                ->where('id_lote', $idLote)
                ->where('id_empresa', $idEmpresa)
                ->lockForUpdate()
                ->first();

            if (!$lote || (int) ($lote->eliminado ?? 0) === 1) {
                throw new \Exception('El lote seleccionado no existe o ya fue eliminado anteriormente.');
            }

            // 1. Bloquear si el lote pertenece a una Compra formal
            if (!empty($lote->id_compra) && (int) $lote->id_compra > 0) {
                throw new \Exception(
                    "No se puede eliminar el lote {$lote->codigo} porque proviene de una Compra formal registrada (Compra #{$lote->id_compra}). Solo se permite eliminar lotes de Carga Inicial o Ajuste."
                );
            }

            $piezas = DB::table('piezas')
                ->where('id_lote', $lote->id_lote)
                ->where('id_empresa', $idEmpresa)
                ->orderBy('id_pieza', 'asc')
                ->lockForUpdate()
                ->get();

            $idsPiezas = $piezas->pluck('id_pieza')->all();

            // 2. Bloquear si alguna pieza está en una Orden de Despacho o Cotización activa
            if (!empty($idsPiezas)) {
                $ordenVinculada = DB::table('ordenes_despacho_detalle as d')
                    ->join('ordenes_despacho as o', 'o.id_orden_despacho', '=', 'd.id_orden_despacho')
                    ->whereIn('d.id_pieza', $idsPiezas)
                    ->where('d.id_empresa', $idEmpresa)
                    ->where('o.estado', '!=', 'ANULADA')
                    ->select('o.numero_orden', 'o.estado')
                    ->first();

                if ($ordenVinculada) {
                    $tipoDoc = strtoupper(trim($ordenVinculada->estado ?? '')) === 'COTIZACION'
                        ? 'la Cotización'
                        : 'la Orden de Despacho';
                    throw new \Exception(
                        "No se puede eliminar el lote {$lote->codigo} porque tiene piezas vinculadas a {$tipoDoc} #{$ordenVinculada->numero_orden}."
                    );
                }

                // 3. Bloquear si alguna pieza ya tuvo cualquier movimiento de salida en el Kardex
                $movSalida = DB::table('movimientos_inventario as m')
                    ->leftJoin('piezas as pi', function ($join) {
                        $join->on('m.id_pieza', '=', 'pi.id_pieza')
                             ->on('m.id_empresa', '=', 'pi.id_empresa');
                    })
                    ->whereIn('m.id_pieza', $idsPiezas)
                    ->where('m.id_empresa', $idEmpresa)
                    ->where('m.eliminado', 0)
                    ->where(function ($q) {
                        $q->whereRaw("LOWER(m.tipo) LIKE '%salida%'")
                          ->orWhereRaw("LOWER(m.tipo) LIKE '%negativo%'")
                          ->orWhereNotNull('m.no_orden');
                    })
                    ->orderBy('m.id_movimiento', 'asc')
                    ->select('m.*', 'pi.codigo as pieza_codigo')
                    ->first();

                if ($movSalida) {
                    $codPz = $movSalida->pieza_codigo ?? "ID {$movSalida->id_pieza}";
                    $refOrden = !empty($movSalida->no_orden) ? " (Orden #{$movSalida->no_orden})" : '';
                    throw new \Exception(
                        "No se puede eliminar el lote {$lote->codigo} porque la pieza {$codPz} ya registra movimientos de salida{$refOrden}."
                    );
                }
            }

            // 4. Bloquear si alguna pieza ya fue recortada, reajustada o eliminada individualmente
            foreach ($piezas as $pz) {
                if ((int) ($pz->eliminado ?? 0) === 1) {
                    throw new \Exception(
                        "No se puede eliminar el lote {$lote->codigo} porque la pieza {$pz->codigo} ya fue dada de baja o modificada individualmente."
                    );
                }
                $mtsIni = round((float) ($pz->cantidad_metros_inicial ?? 0), 4);
                $mtsAct = round((float) ($pz->cantidad_metros_actual ?? 0), 4);
                if (abs($mtsAct - $mtsIni) > 0.0001) {
                    throw new \Exception(
                        "No se puede eliminar el lote {$lote->codigo} porque la pieza {$pz->codigo} ya presenta variación de medida (Inicial: " .
                        number_format($mtsIni, 4) . " m vs Actual: " . number_format($mtsAct, 4) . " m)."
                    );
                }
            }

            $producto = DB::table('productos')
                ->where('id_producto', $lote->id_producto)
                ->where('id_empresa', $idEmpresa)
                ->lockForUpdate()
                ->first();

            $precioUnitario = $producto->precio_unitario_bodega ?? 0;
            $ahora = now();
            $user = Auth::user();
            $idUsuario = $user->id_usuario ?? session('idUsuario');
            $nombreCompleto = trim(($user->nombre ?? '') . ' ' . ($user->apellidos ?? ''));
            $username = $user->username ?? session('nombreUsuario') ?? '';
            $nombreUsuario = $nombreCompleto !== ''
                ? ($username !== '' ? "{$nombreCompleto} ({$username})" : $nombreCompleto)
                : ($username !== '' ? $username : "Usuario #{$idUsuario}");

            $totalPiezasEliminadas = 0;
            $totalMetrosEliminados = 0.0;
            $totalLibrasEliminadas = 0.0;
            $detallePiezasSnapshot = [];

            // 5. Dar de baja lógica cada pieza y registrar contra-movimiento en Kardex
            foreach ($piezas as $pz) {
                $mts = round((float) $pz->cantidad_metros_actual, 4);
                $lbs = round((float) $pz->peso_libras_actual, 4);

                $totalPiezasEliminadas++;
                $totalMetrosEliminados += $mts;
                $totalLibrasEliminadas += $lbs;

                $detallePiezasSnapshot[] = [
                    'id_pieza'          => (int) $pz->id_pieza,
                    'codigo'            => $pz->codigo,
                    'metros_inicial'    => round((float) ($pz->cantidad_metros_inicial ?? $mts), 4),
                    'metros_eliminados' => $mts,
                    'libras_eliminadas' => $lbs,
                ];

                DB::table('piezas')
                    ->where('id_pieza', $pz->id_pieza)
                    ->where('id_empresa', $idEmpresa)
                    ->update([
                        'cantidad_metros_actual' => 0,
                        'peso_libras_actual'     => 0,
                        'estado'                 => 'ELIMINADA',
                        'finalizado'             => 1,
                        'eliminado'              => 1,
                        'updated_at'             => $ahora,
                    ]);

                if ($mts > 0 || $lbs > 0) {
                    $comentarioKardex = sprintf(
                        'Eliminación lote %s — pieza %s (-%.4fm / -%.2flb) [%s]: %s',
                        $lote->codigo,
                        $pz->codigo,
                        $mts,
                        $lbs,
                        $nombreUsuario,
                        $motivo
                    );

                    DB::table('movimientos_inventario')->insert([
                        'id_pieza'                => $pz->id_pieza,
                        'id_producto'             => $lote->id_producto,
                        'id_empresa'              => $idEmpresa,
                        'tipo'                    => 'ajuste_salida',
                        'cantidad'                => $mts,
                        'cantidad_solicitada'     => $mts,
                        'cantidad_total_retirada' => $mts,
                        'tolerancia_aplicada'     => 0,
                        'peso'                    => $lbs,
                        'peso_neto_libras'        => $lbs,
                        'precio_unitario_bodega'  => $precioUnitario,
                        'saldo_metros'            => 0,
                        'saldo_libras'            => 0,
                        'fecha'                   => $ahora,
                        'comentario'              => mb_substr($comentarioKardex, 0, 255, 'UTF-8'),
                        'origen'                  => 'ELIMINACION_LOTE',
                        'id_usuario'              => $idUsuario,
                        'eliminado'               => 0,
                        'created_at'              => $ahora,
                    ]);
                }
            }

            // 6. Marcar lote como eliminado y recalcular totales de lote y producto
            DB::table('lotes')
                ->where('id_lote', $lote->id_lote)
                ->where('id_empresa', $idEmpresa)
                ->update([
                    'cantidad_total_metros' => 0,
                    'peso_total_libras'     => 0,
                    'total_piezas'          => 0,
                    'eliminado'             => 1,
                ]);

            $this->actualizarTotales($lote->id_lote, $lote->id_producto);

            // 7. Guardar registro en bitacora_lotes_eliminados
            DB::table('bitacora_lotes_eliminados')->insert([
                'id_empresa'              => $idEmpresa,
                'id_producto'             => $lote->id_producto,
                'codigo_producto'         => $producto->codigo ?? null,
                'descripcion_producto'    => $producto->descripcion ?? null,
                'id_lote'                 => $lote->id_lote,
                'codigo_lote'             => $lote->codigo,
                'fecha_ingreso_lote'      => $lote->fecha_ingreso ?? null,
                'total_piezas_eliminadas' => $totalPiezasEliminadas,
                'metros_eliminados'       => round($totalMetrosEliminados, 4),
                'libras_eliminadas'       => round($totalLibrasEliminadas, 4),
                'detalle_piezas'          => json_encode($detallePiezasSnapshot, JSON_UNESCAPED_UNICODE),
                'motivo'                  => $motivo,
                'id_usuario'              => $idUsuario,
                'nombre_usuario'          => $nombreUsuario,
                'ip_origen'               => $request->ip(),
                'fecha_eliminacion'       => $ahora,
                'created_at'              => $ahora,
                'updated_at'              => $ahora,
            ]);

            DB::commit();

            return response()->json([
                'status'  => 'success',
                'message' => sprintf(
                    'Lote %s eliminado correctamente (%d piezas | %.4f m | %.2f lb). Se actualizó el inventario, Kardex y Bitácora.',
                    $lote->codigo,
                    $totalPiezasEliminadas,
                    $totalMetrosEliminados,
                    $totalLibrasEliminadas
                ),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::warning('Intento fallido o bloqueado al eliminar lote ID ' . $idLote . ': ' . $e->getMessage());
            return response()->json([
                'status'  => 'error',
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function exportarKardexPdf(Request $request)
    {
        $id_producto = $request->id_producto;
        $id_pieza    = $request->filled('id_pieza') ? (int) $request->id_pieza : null;
        $fechaInicio = $request->fecha_inicio;
        $fechaFin    = $request->fecha_fin;

        $saldoInicial = 0;
        if ($id_producto && $fechaInicio) {
            $saldoInicial = DB::table('movimientos_inventario')
                ->where('id_producto', $id_producto)
                ->where('id_empresa', session('idEmpresa'))
                ->where('eliminado', 0)
                ->when($id_pieza, fn($q) => $q->where('id_pieza', $id_pieza))
                ->where('fecha', '<', $fechaInicio . ' 00:00:00')
                ->select(DB::raw("
                    SUM(CASE
                        WHEN LOWER(tipo) LIKE '%entrada%'
                          OR LOWER(tipo) LIKE '%inicial%'
                          OR LOWER(tipo) LIKE '%positivo%'
                          OR LOWER(tipo) LIKE '%reingreso%'
                        THEN COALESCE(NULLIF(cantidad_total_retirada, 0), cantidad)
                        ELSE -COALESCE(NULLIF(cantidad_total_retirada, 0), cantidad)
                    END) as saldo_apertura
                "))
                ->value('saldo_apertura') ?? 0;
        }

        $query = DB::table('movimientos_inventario as m')
            ->leftJoin('users as u', 'm.id_usuario', '=', 'u.id')
            ->leftJoin('piezas as pi', function ($join) {
                $join->on('m.id_pieza', '=', 'pi.id_pieza')
                     ->on('m.id_empresa', '=', 'pi.id_empresa');
            })
            ->where('m.id_empresa', session('idEmpresa'))
            ->where('m.eliminado', 0)
            ->select(
                'm.*',
                'u.name as nombre_usuario',
                'pi.codigo as pieza_codigo',
                'pi.cantidad_metros_inicial as pieza_metros_inicial',
                'pi.cantidad_metros_actual as pieza_metros_actual'
            );

        if ($id_producto) {
            $query->where('m.id_producto', $id_producto);
        }
        if ($id_pieza) {
            $query->where('m.id_pieza', $id_pieza);
        }
        if ($fechaInicio && $fechaFin) {
            $query->whereBetween('m.fecha', [$fechaInicio . ' 00:00:00', $fechaFin . ' 23:59:59']);
        }

        $movimientos = $query->orderBy('m.fecha', 'asc')->orderBy('m.id_movimiento', 'asc')->get();

        $totalEntradas = 0; $totalSalidas = 0; $saldoAcumulado = $saldoInicial;

        foreach ($movimientos as $m) {
            $cant = $m->cantidad_total_retirada ?? $m->cantidad;
            $tipo = strtolower($m->tipo ?? '');
            $origen = strtolower($m->origen ?? '');
            $esMovEntrada = str_contains($tipo, 'entrada') || str_contains($tipo, 'inicial') || str_contains($origen, 'inicial') || str_contains($tipo, 'positivo') || str_contains($tipo, 'reingreso');

            if ($esMovEntrada) {
                $totalEntradas += $cant;
                $saldoAcumulado += $cant;
                $m->pieza_longitud_mostrar = ($m->saldo_metros !== null && floatval($m->saldo_metros) > 0)
                    ? floatval($m->saldo_metros)
                    : floatval($m->pieza_metros_inicial ?? $m->cantidad ?? 0);
            } else {
                $totalSalidas += $cant;
                $saldoAcumulado -= $cant;
                $retiradoPieza = floatval($m->cantidad_total_retirada ?? 0);
                if ($retiradoPieza <= 0) {
                    $retiradoPieza = floatval($m->cantidad ?? 0) + floatval($m->tolerancia_aplicada ?? 0);
                }
                $m->pieza_longitud_mostrar = ($m->saldo_metros !== null)
                    ? (floatval($m->saldo_metros) + $retiradoPieza)
                    : floatval($m->pieza_metros_inicial ?? $m->pieza_metros_actual ?? 0);
            }
            $m->saldo_dinamico_global = $saldoAcumulado;
        }

        $producto = DB::table('productos')
            ->where('id_producto', $id_producto)
            ->where('id_empresa', session('idEmpresa'))
            ->first();

        return Pdf::loadView('inventario.ajustes.pdf_kardex', [
            'movimientos'   => $movimientos,
            'producto'      => $producto,
            'totalEntradas' => $totalEntradas,
            'totalSalidas'  => $totalSalidas,
            'saldoInicial'  => $saldoInicial,
            'saldoFinal'    => $saldoAcumulado,
            'fechaInicio'   => $fechaInicio,
            'fechaFin'      => $fechaFin
        ])->setPaper('letter', 'landscape')
          ->download("Kardex_Acerosal_" . date('Ymd') . ".pdf");
    }

    public function indexKardex(Request $request)
    {
        $familias = DB::table('familias')
            ->where('id_empresa', session('idEmpresa'))
            ->where('inactivo', 0)
            ->orderBy('nombre')
            ->get();
        $idProducto = $request->id_producto;
        $idPieza = $request->filled('id_pieza') ? (int) $request->id_pieza : null;
        $fechaInicio = $request->fecha_inicio;
        $fechaFin = $request->fecha_fin;

        $idEmpresa = session('idEmpresa');
        $productos = [];
        if ($request->filled('id_familia')) {
            $stockPiezas = DB::table('piezas')
                ->select('id_producto', DB::raw('SUM(cantidad_metros_actual) as metros_disponibles'))
                ->where('id_empresa', $idEmpresa)
                ->where('eliminado', 0)
                ->groupBy('id_producto');

            $productos = DB::table('productos as p')
                ->leftJoinSub($stockPiezas, 's', 's.id_producto', '=', 'p.id_producto')
                ->where('p.id_familia', $request->id_familia)
                ->where('p.id_empresa', $idEmpresa)
                ->where('p.eliminado', 0)
                ->select(
                    'p.id_producto',
                    'p.codigo',
                    'p.descripcion',
                    'p.milimetros',
                    'p.pulgadas',
                    'p.peso_lb_mts',
                    DB::raw('IFNULL(s.metros_disponibles, 0) as metros_disponibles')
                )
                ->orderBy('p.descripcion')
                ->get();
        }

        // Al abrir el Kardex no se muestran movimientos: solo los filtros.
        // Se consulta únicamente cuando el usuario selecciona un producto
        // (el saldo solo tiene sentido por producto).
        $hayConsulta = $request->filled('id_producto');

        $saldoInicial = 0;
        $saldoFinal = 0;
        $totalEntradas = 0;
        $totalSalidas = 0;
        $movimientos = collect();

        if (!$hayConsulta) {
            return view('inventario.ajustes.kardex', compact(
                'movimientos', 'familias', 'productos', 'totalEntradas', 'totalSalidas',
                'saldoInicial', 'saldoFinal', 'hayConsulta'
            ));
        }

        // Clasificación de un movimiento como entrada (suma) o salida (resta)
        $esEntrada = function ($m) {
            $tipo = strtolower($m->tipo ?? '');
            $origen = strtolower($m->origen ?? '');
            return str_contains($tipo, 'entrada') || str_contains($tipo, 'inicial') ||
                   str_contains($origen, 'inicial') || str_contains($tipo, 'reingreso') ||
                   str_contains($tipo, 'positivo');
        };
        $cantidadDe = function ($m) {
            return (floatval($m->cantidad_total_retirada) > 0)
                ? floatval($m->cantidad_total_retirada)
                : floatval($m->cantidad);
        };

        // 1. SALDO INICIAL: todos los movimientos del producto (o pieza) antes de la fecha "Desde"
        if ($fechaInicio) {
            $previos = DB::table('movimientos_inventario')
                ->where('id_producto', $idProducto)
                ->where('id_empresa', session('idEmpresa'))
                ->where('eliminado', 0)
                ->when($idPieza, fn($q) => $q->where('id_pieza', $idPieza))
                ->where('fecha', '<', $fechaInicio . ' 00:00:00')
                ->get(['tipo', 'origen', 'cantidad', 'cantidad_total_retirada']);

            foreach ($previos as $m) {
                $saldoInicial += $esEntrada($m) ? $cantidadDe($m) : -$cantidadDe($m);
            }
        }

        // 2. MOVIMIENTOS DEL PERIODO
        $query = DB::table('movimientos_inventario as m')
            ->leftJoin('users as u', 'm.id_usuario', '=', 'u.id')
            ->leftJoin('productos as p', 'm.id_producto', '=', 'p.id_producto')
            ->leftJoin('familias as f', 'p.id_familia', '=', 'f.id_familia')
            ->leftJoin('piezas as pi', function ($join) {
                $join->on('m.id_pieza', '=', 'pi.id_pieza')
                     ->on('m.id_empresa', '=', 'pi.id_empresa');
            })
            ->where('m.id_empresa', session('idEmpresa'))
            ->where('m.eliminado', 0)
            ->where('m.id_producto', $idProducto)
            ->when($idPieza, fn($q) => $q->where('m.id_pieza', $idPieza))
            ->select(
                'm.*',
                'u.name as nombre_usuario',
                'f.nombre as familia_nombre',
                'p.descripcion as producto_nombre',
                'p.milimetros',
                'p.pulgadas',
                'pi.codigo as pieza_codigo',
                'pi.cantidad_metros_inicial as pieza_metros_inicial',
                'pi.cantidad_metros_actual as pieza_metros_actual'
            )
            ->orderBy('m.fecha', 'asc')
            ->orderBy('m.id_movimiento', 'asc');

        if ($fechaInicio) {
            $query->where('m.fecha', '>=', $fechaInicio . ' 00:00:00');
        }
        if ($fechaFin) {
            $query->where('m.fecha', '<=', $fechaFin . ' 23:59:59');
        }

        // 3. SALDO ACUMULADO sobre TODO el periodo (así no se reinicia entre páginas)
        $todos = $query->get();
        $saldoAcumulado = $saldoInicial;

        foreach ($todos as $m) {
            $cant = $cantidadDe($m);
            if ($esEntrada($m)) {
                $saldoAcumulado += $cant;
                $totalEntradas += $cant;
                $m->pieza_longitud_mostrar = ($m->saldo_metros !== null && floatval($m->saldo_metros) > 0)
                    ? floatval($m->saldo_metros)
                    : floatval($m->pieza_metros_inicial ?? $m->cantidad ?? 0);
            } else {
                $saldoAcumulado -= $cant;
                $totalSalidas += $cant;
                $retiradoPieza = floatval($m->cantidad_total_retirada ?? 0);
                if ($retiradoPieza <= 0) {
                    $retiradoPieza = floatval($m->cantidad ?? 0) + floatval($m->tolerancia_aplicada ?? 0);
                }
                $m->pieza_longitud_mostrar = ($m->saldo_metros !== null)
                    ? (floatval($m->saldo_metros) + $retiradoPieza)
                    : floatval($m->pieza_metros_inicial ?? $m->pieza_metros_actual ?? 0);
            }
            $m->saldo_dinamico_global = $saldoAcumulado;
        }
        $saldoFinal = $saldoAcumulado;

        // 4. PAGINACIÓN manual (100 por página) conservando el saldo correcto
        $porPagina = 100;
        $pagina = \Illuminate\Pagination\Paginator::resolveCurrentPage();
        $movimientos = new \Illuminate\Pagination\LengthAwarePaginator(
            $todos->forPage($pagina, $porPagina)->values(),
            $todos->count(),
            $porPagina,
            $pagina,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('inventario.ajustes.kardex', compact(
            'movimientos', 'familias', 'productos', 'totalEntradas', 'totalSalidas',
            'saldoInicial', 'saldoFinal', 'hayConsulta'
        ));
    }
}
