<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MayorizacionController extends Controller
{
    public function index()
    {
        return view('mayorizacion.index');
    }

    public function generar(Request $request)
    {
        $request->validate([
            'anio' => 'required|integer|min:2000|max:2100',
            'mes'  => 'required|integer|between:1,12',
        ]);

        $idEmpresa = (int) session('idEmpresa');
        $anio      = (int) $request->anio;
        $mes       = (int) $request->mes;

        // Período anterior para arrastrar saldo_inicial
        $prevAnio = $mes === 1 ? ($anio - 1) : $anio;
        $prevMes  = $mes === 1 ? 12 : ($mes - 1);

        $cuentasAfectadas = 0;
        $partidasAprobadas = 0;

        DB::transaction(function () use ($idEmpresa, $anio, $mes, $prevAnio, $prevMes, &$cuentasAfectadas, &$partidasAprobadas) {
            // Contar partidas aprobadas del mes
            $partidasAprobadas = DB::table('asientos')
                ->where('idEmpresa', $idEmpresa)
                ->whereYear('fecha', $anio)
                ->whereMonth('fecha', $mes)
                ->where('estado', 'aprobado')
                ->where('activo', 1)
                ->count();

            // Sumar SOLO partidas APROBADAS del período
            $movs = DB::table('asiento_detalles as ad')
                ->join('asientos as a', 'a.id', '=', 'ad.asiento_id')
                ->where('a.idEmpresa', $idEmpresa)
                ->whereYear('a.fecha', $anio)
                ->whereMonth('a.fecha', $mes)
                ->where('a.estado', 'aprobado')
                ->where('a.activo', 1)
                ->groupBy('ad.cuenta_id')
                ->select(
                    'ad.cuenta_id',
                    DB::raw('COALESCE(SUM(ad.debe), 0) as total_debe'),
                    DB::raw('COALESCE(SUM(ad.haber), 0) as total_haber')
                )
                ->get()
                ->keyBy('cuenta_id');

            // Saldos finales del mes anterior -> saldo inicial del mes actual
            $saldosPrev = DB::table('saldos_mensuales')
                ->where('idEmpresa', $idEmpresa)
                ->where('anio', $prevAnio)
                ->where('mes', $prevMes)
                ->pluck('saldo_final', 'cuenta_id')
                ->toArray();

            $cuentasIds = array_unique(array_merge(
                array_keys($movs->toArray()),
                array_keys($saldosPrev)
            ));

            if (empty($cuentasIds)) {
                return;
            }

            $tiposCuenta = DB::table('cuentas')
                ->where('idEmpresa', $idEmpresa)
                ->whereIn('id', $cuentasIds)
                ->pluck('tipo', 'id')
                ->toArray();

            // Limpiar cálculo previo del mismo mes para evitar residuos si se anuló/re-aprobó
            DB::table('saldos_mensuales')
                ->where('idEmpresa', $idEmpresa)
                ->where('anio', $anio)
                ->where('mes', $mes)
                ->delete();

            $now = now();
            $inserts = [];

            foreach ($cuentasIds as $cuentaId) {
                $mov = $movs->get($cuentaId);
                $saldoInicial = round((float) ($saldosPrev[$cuentaId] ?? 0), 2);
                $totalDebe    = round((float) ($mov->total_debe ?? 0), 2);
                $totalHaber   = round((float) ($mov->total_haber ?? 0), 2);

                $tipo = $tiposCuenta[$cuentaId] ?? 'activo';
                $esDeudora = in_array($tipo, ['activo', 'costo', 'gasto'], true);

                $saldoFinal = $esDeudora
                    ? round($saldoInicial + $totalDebe - $totalHaber, 2)
                    : round($saldoInicial + $totalHaber - $totalDebe, 2);

                $inserts[] = [
                    'idEmpresa'     => $idEmpresa,
                    'cuenta_id'     => (int) $cuentaId,
                    'anio'          => $anio,
                    'mes'           => $mes,
                    'saldo_inicial' => $saldoInicial,
                    'total_debe'    => $totalDebe,
                    'total_haber'   => $totalHaber,
                    'saldo_final'   => $saldoFinal,
                    'created_at'    => $now,
                    'updated_at'    => $now,
                ];
            }

            foreach (array_chunk($inserts, 200) as $chunk) {
                DB::table('saldos_mensuales')->insert($chunk);
            }

            $cuentasAfectadas = count($inserts);
        });

        return back()->with(
            'msg',
            "Mayorización generada para {$mes}/{$anio}: {$partidasAprobadas} partida(s) aprobada(s) procesadas, {$cuentasAfectadas} cuenta(s) actualizadas en saldos_mensuales."
        );
    }
}
