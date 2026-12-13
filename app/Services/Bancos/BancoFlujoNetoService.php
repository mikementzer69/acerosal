<?php

namespace App\Services\Bancos;

use App\Models\Cxp\CxpCuenta;
use App\Services\Cxc\CxcService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;

class BancoFlujoNetoService
{
    protected BancoService $bancoService;
    protected CxcService $cxcService;

    public function __construct(BancoService $bancoService, CxcService $cxcService)
    {
        $this->bancoService = $bancoService;
        $this->cxcService = $cxcService;
    }

    /**
     * Construye el Flujo de Efectivo Neto Consolidado (Tesorería 360°):
     * Saldo Real Bancos/Caja + Entradas Proyectadas CxC (Vencimientos/Promesas) - Salidas Proyectadas CxP.
     */
    public function construirFlujoNeto(array $filtros, int $idEmpresa): array
    {
        $hoy = now()->startOfDay();
        $agrupacionInput = strtolower(trim((string) ($filtros['agrupacion'] ?? 'mensual')));
        $agrupacion = in_array($agrupacionInput, ['mensual', 'semanal'], true) ? $agrupacionInput : 'mensual';

        $permitidos = $agrupacion === 'semanal' ? [1, 2, 4, 8, 12] : [1, 2, 3, 6, 12];
        $horizonte = (int) ($filtros['horizonte'] ?? ($agrupacion === 'semanal' ? 4 : 6));
        if (!in_array($horizonte, $permitidos, true)) {
            $horizonte = $agrupacion === 'semanal' ? 4 : 6;
        }

        $umbralMinimo = round(max(0.0, (float) ($filtros['umbral_minimo'] ?? 0)), 2);
        $incluirVencidoCxpEnP1 = !empty($filtros['incluir_cxp_vencida']);

        // 1. Saldo Real Disponible hoy (Bancos + Cajas)
        $resBancos = Schema::hasTable('bancos_cuentas')
            ? $this->bancoService->obtenerResumenDashboard($idEmpresa)
            : ['kpis' => ['total_bancos' => 0.0, 'total_cajas' => 0.0, 'total_disponible' => 0.0, 'cheques_transito_monto' => 0.0], 'tarjetas' => []];

        $saldoInicialHoy = round((float) ($resBancos['kpis']['total_disponible'] ?? 0), 2);

        // 2. Entradas proyectadas desde CxC (reutilizando exactamente los mismos períodos)
        $cfCxc = $this->cxcService->construirCashFlowYAlertas([
            'agrupacion'  => $agrupacion,
            'horizonte'   => $horizonte,
            'dias_alerta' => 15,
        ], $idEmpresa);

        // Indexar períodos con fechas inicio/fin
        $periodos = [];
        foreach ($cfCxc['periodos'] as $p) {
            $periodos[$p['key']] = [
                'key'                    => $p['key'],
                'etiqueta'               => $p['etiqueta'],
                'rango_fmt'              => $p['rango_fmt'],
                'inicio'                 => $p['inicio'],
                'fin'                    => $p['fin'],
                'saldo_inicial'          => 0.00,
                'entradas_cxc_promesas'  => round((float) $p['comprometido_promesas'], 2),
                'entradas_cxc_vigente'   => round((float) $p['vigente_sin_promesa'], 2),
                'entradas_cxc_total'     => round((float) $p['flujo_ajustado'], 2),
                'salidas_cxp_total'      => 0.00,
                'cant_docs_cxp'          => 0,
                'flujo_neto'             => 0.00,
                'saldo_final_proyectado' => 0.00,
                'alerta_liquidez'        => false,
            ];
        }

        $resolverBucket = function (Carbon $fecha) use ($periodos): ?string {
            $f = $fecha->copy()->startOfDay();
            foreach ($periodos as $k => $p) {
                if ($f->betweenIncluded($p['inicio'], $p['fin'])) {
                    return $k;
                }
            }
            return null;
        };

        // 3. Salidas proyectadas desde Cuentas por Pagar (CxP)
        $cxpVencidaMonto = 0.00;
        $cxpVencidaCount = 0;
        $cxpFueraHorizonte = 0.00;
        $cxpProximos15 = [];
        $limite15 = $hoy->copy()->addDays(15)->endOfDay();

        if (Schema::hasTable('cxp_cuentas')) {
            $cuentasCxp = CxpCuenta::with('proveedor')
                ->where('id_empresa', $idEmpresa)
                ->whereNotIn('estado', ['ANULADA', 'PAGADA'])
                ->where('saldo_pendiente', '>', 0.004)
                ->orderBy('fecha_vencimiento', 'asc')
                ->get();

            $primerKey = array_key_first($periodos);

            foreach ($cuentasCxp as $c) {
                $saldo = round((float) $c->saldo_pendiente, 2);
                $fVenc = $c->fecha_vencimiento ? Carbon::parse($c->fecha_vencimiento)->startOfDay() : $hoy->copy();

                if ($fVenc->lt($hoy)) {
                    $cxpVencidaMonto = round($cxpVencidaMonto + $saldo, 2);
                    $cxpVencidaCount++;
                    if ($incluirVencidoCxpEnP1 && $primerKey !== null) {
                        $periodos[$primerKey]['salidas_cxp_total'] = round($periodos[$primerKey]['salidas_cxp_total'] + $saldo, 2);
                        $periodos[$primerKey]['cant_docs_cxp']++;
                    }
                } else {
                    $bKey = $resolverBucket($fVenc);
                    if ($bKey !== null) {
                        $periodos[$bKey]['salidas_cxp_total'] = round($periodos[$bKey]['salidas_cxp_total'] + $saldo, 2);
                        $periodos[$bKey]['cant_docs_cxp']++;
                    } else {
                        $cxpFueraHorizonte = round($cxpFueraHorizonte + $saldo, 2);
                    }

                    if ($fVenc->lte($limite15)) {
                        $cxpProximos15[] = [
                            'id_cxp'            => $c->id_cxp,
                            'numero_documento'  => $c->numero_documento,
                            'proveedor_nombre'  => $c->proveedor?->nombre ?? ('Proveedor #' . $c->id_proveedor),
                            'categoria_gasto'   => $c->categoria_gasto ?: 'General',
                            'fecha_vencimiento' => $fVenc->format('d/m/Y'),
                            'dias_faltan'       => (int) $hoy->diffInDays($fVenc, false),
                            'saldo_pendiente'   => $saldo,
                        ];
                    }
                }
            }
        }

        // 4. Calcular saldo proyectado corrido y detectar alertas de liquidez
        $cursorSaldo = $saldoInicialHoy;
        $totales = [
            'entradas_cxc' => 0.00,
            'salidas_cxp'  => 0.00,
            'flujo_neto'   => 0.00,
        ];
        $periodosConAlerta = [];
        $saldoMinimoProyectado = $saldoInicialHoy;

        foreach ($periodos as &$p) {
            $p['saldo_inicial'] = $cursorSaldo;
            $p['flujo_neto'] = round($p['entradas_cxc_total'] - $p['salidas_cxp_total'], 2);
            $p['saldo_final_proyectado'] = round($p['saldo_inicial'] + $p['flujo_neto'], 2);
            $p['alerta_liquidez'] = $p['saldo_final_proyectado'] < $umbralMinimo;

            if ($p['alerta_liquidez']) {
                $periodosConAlerta[] = $p['etiqueta'];
            }
            if ($p['saldo_final_proyectado'] < $saldoMinimoProyectado) {
                $saldoMinimoProyectado = $p['saldo_final_proyectado'];
            }

            $totales['entradas_cxc'] = round($totales['entradas_cxc'] + $p['entradas_cxc_total'], 2);
            $totales['salidas_cxp'] = round($totales['salidas_cxp'] + $p['salidas_cxp_total'], 2);
            $totales['flujo_neto'] = round($totales['flujo_neto'] + $p['flujo_neto'], 2);

            $cursorSaldo = $p['saldo_final_proyectado'];
        }
        unset($p);

        return [
            'empresa'        => $cfCxc['empresa'],
            'generado_hora'  => now()->format('d/m/Y H:i'),
            'filtros'        => [
                'agrupacion'          => $agrupacion,
                'horizonte'           => $horizonte,
                'umbral_minimo'       => $umbralMinimo,
                'incluir_cxp_vencida' => $incluirVencidoCxpEnP1,
            ],
            'kpis'           => [
                'saldo_bancos_hoy'       => round((float) ($resBancos['kpis']['total_bancos'] ?? 0), 2),
                'saldo_cajas_hoy'        => round((float) ($resBancos['kpis']['total_cajas'] ?? 0), 2),
                'saldo_disponible_hoy'   => $saldoInicialHoy,
                'entradas_cxc_horizonte' => $totales['entradas_cxc'],
                'salidas_cxp_horizonte'  => $totales['salidas_cxp'],
                'flujo_neto_horizonte'   => $totales['flujo_neto'],
                'saldo_final_proyectado' => $cursorSaldo,
                'saldo_minimo_proyectado'=> $saldoMinimoProyectado,
                'cxp_vencida_monto'      => $cxpVencidaMonto,
                'cxp_vencida_count'      => $cxpVencidaCount,
                'cxc_mora_sin_promesa'   => round((float) ($cfCxc['kpis']['mora_sin_promesa_monto'] ?? 0), 2),
                'periodos_en_alerta'     => $periodosConAlerta,
            ],
            'periodos'        => array_values($periodos),
            'totales'         => $totales,
            'cxp_proximos_15' => $cxpProximos15,
            'cxc_proximos_15' => array_slice($cfCxc['proximos_vencer'] ?? [], 0, 15),
        ];
    }
}
