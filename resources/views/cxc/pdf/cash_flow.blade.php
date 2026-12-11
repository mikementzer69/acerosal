<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Proyección de Cash Flow CxC</title>
    <style>
        @page { margin: 1.1cm 1.1cm; }
        body { font-family: Helvetica, Arial, sans-serif; font-size: 8.8px; color: #111827; }
        .hdr { width: 100%; border-bottom: 1.8px solid #0f172a; padding-bottom: 6px; margin-bottom: 10px; }
        .comp { font-size: 13.5px; font-weight: bold; text-transform: uppercase; }
        .kpi-table { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        .kpi-table td { border: 1px solid #cbd5e1; padding: 5px 7px; background: #f8fafc; width: 20%; }
        .kpi-lbl { font-size: 7.5px; text-transform: uppercase; color: #475569; font-weight: bold; }
        .kpi-val { font-size: 11px; font-weight: bold; color: #0f172a; margin-top: 2px; }
        .sec { font-size: 9.8px; font-weight: bold; background: #e2e8f0; padding: 4px 6px; margin: 10px 0 4px 0; }
        table.grid { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        table.grid th { background: #0f172a; color: #fff; padding: 5px; text-align: left; font-size: 8.3px; }
        table.grid td { padding: 4.2px 5px; border-bottom: 0.6px solid #cbd5e1; font-size: 8.3px; }
        .num { text-align: right; }
        .center { text-align: center; }
    </style>
</head>
<body>
@php
    $emp = $datos['empresa'];
    $f = $datos['filtros'];
    $k = $datos['kpis'];
    $tf = $datos['totales_flujo'];
@endphp
    <table class="hdr">
        <tr>
            <td>
                <div class="comp">{{ $emp['nombre'] }}</div>
                <div style="font-size: 9.5px; font-weight: bold;">
                    PROYECCIÓN DE FLUJO DE EFECTIVO (CASH FLOW {{ strtoupper($f['agrupacion']) }}) — VENCIMIENTOS VS. PROMESAS DE PAGO
                </div>
            </td>
            <td style="text-align: right; font-size: 8px;">
                Generado: <strong>{{ $datos['generado_hora'] }}</strong><br>
                Valores expresados en USD
            </td>
        </tr>
    </table>

    <table class="kpi-table">
        <tr>
            <td>
                <div class="kpi-lbl">Cash Flow Proyectado</div>
                <div class="kpi-val">${{ number_format($tf['flujo_ajustado'], 2) }}</div>
            </td>
            <td>
                <div class="kpi-lbl">Promesas Activas</div>
                <div class="kpi-val">${{ number_format($k['promesas_vigentes_monto'], 2) }} ({{ $k['promesas_vigentes_count'] }})</div>
            </td>
            <td>
                <div class="kpi-lbl">Próx. Vencer ({{ $f['dias_alerta'] }}d)</div>
                <div class="kpi-val">${{ number_format($k['proximos_vencer_monto'], 2) }} ({{ $k['proximos_vencer_count'] }})</div>
            </td>
            <td>
                <div class="kpi-lbl">Promesas Incumplidas</div>
                <div class="kpi-val">${{ number_format($k['promesas_incumplidas_monto'], 2) }} ({{ $k['promesas_incumplidas_count'] }})</div>
            </td>
            <td>
                <div class="kpi-lbl">Mora Sin Promesa (Riesgo)</div>
                <div class="kpi-val">${{ number_format($k['mora_sin_promesa_monto'], 2) }} ({{ $k['mora_sin_promesa_count'] }})</div>
            </td>
        </tr>
    </table>

    <div class="sec">1. MATRIZ DE INGRESOS PROYECTADOS ({{ strtoupper($f['agrupacion']) }})</div>
    <table class="grid">
        <thead>
            <tr>
                <th>Período</th>
                <th>Rango</th>
                <th class="num">Flujo Teórico (Vencimientos)</th>
                <th class="num">Comprometido (Promesas)</th>
                <th class="num">Vigente sin Promesa</th>
                <th class="num">Cash Flow Proyectado Real</th>
                <th class="num">Variación vs Teórico</th>
            </tr>
        </thead>
        <tbody>
            @foreach($datos['periodos'] as $p)
                <tr>
                    <td><strong>{{ $p['etiqueta'] }}</strong></td>
                    <td>{{ $p['rango_fmt'] }}</td>
                    <td class="num">${{ number_format($p['teorico_vencimiento'], 2) }}</td>
                    <td class="num">${{ number_format($p['comprometido_promesas'], 2) }}</td>
                    <td class="num">${{ number_format($p['vigente_sin_promesa'], 2) }}</td>
                    <td class="num"><strong>${{ number_format($p['flujo_ajustado'], 2) }}</strong></td>
                    <td class="num">{{ $p['diferencia'] >= 0 ? '+' : '' }}${{ number_format($p['diferencia'], 2) }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr style="font-weight: bold; background: #e2e8f0; border-top: 1.3px solid #0f172a;">
                <td colspan="2">TOTAL PROYECTADO EN HORIZONTE</td>
                <td class="num">${{ number_format($tf['teorico_vencimiento'], 2) }}</td>
                <td class="num">${{ number_format($tf['comprometido_promesas'], 2) }}</td>
                <td class="num">${{ number_format($tf['vigente_sin_promesa'], 2) }}</td>
                <td class="num">${{ number_format($tf['flujo_ajustado'], 2) }}</td>
                <td class="num">{{ $tf['diferencia'] >= 0 ? '+' : '' }}${{ number_format($tf['diferencia'], 2) }}</td>
            </tr>
        </tfoot>
    </table>

    <div class="sec">2. ALERTAS PREVENTIVAS: FACTURAS PRÓXIMAS A VENCER ({{ $f['dias_alerta'] }} DÍAS)</div>
    <table class="grid">
        <thead>
            <tr>
                <th>Vencimiento</th>
                <th class="center">Días</th>
                <th>Documento</th>
                <th>Cliente</th>
                <th>Promesa Activa</th>
                <th class="num">Saldo Pendiente</th>
            </tr>
        </thead>
        <tbody>
            @forelse(array_slice($datos['proximos_vencer'], 0, 25) as $pv)
                <tr>
                    <td><strong>{{ $pv['fecha_vencimiento'] }}</strong></td>
                    <td class="center">{{ $pv['dias_para_vencer'] === 0 ? 'HOY' : $pv['dias_para_vencer'] . 'd' }}</td>
                    <td>{{ $pv['numero_documento'] }}</td>
                    <td>{{ $pv['cliente_codigo'] }} - {{ $pv['cliente_nombre'] }}</td>
                    <td>{{ $pv['promesa_activa'] ? ($pv['promesa_activa']['fecha_fmt'] . ' ($' . number_format($pv['promesa_activa']['monto'], 2) . ')') : 'Sin promesa' }}</td>
                    <td class="num"><strong>${{ number_format($pv['saldo_pendiente'], 2) }}</strong></td>
                </tr>
            @empty
                <tr><td colspan="6" class="center">Sin vencimientos próximos en este horizonte.</td></tr>
            @endforelse
        </tbody>
    </table>

    @if(count($datos['promesas_agenda']) > 0 || count($datos['promesas_incumplidas']) > 0)
    <div class="sec">3. AGENDA DE PROMESAS DE PAGO (ACTIVAS E INCUMPLIDAS)</div>
    <table class="grid">
        <thead>
            <tr>
                <th>Estado</th>
                <th>Fecha Promesa</th>
                <th>Documento</th>
                <th>Cliente</th>
                <th>Canal / Contacto</th>
                <th class="num">Monto Prometido</th>
            </tr>
        </thead>
        <tbody>
            @foreach(array_slice($datos['promesas_incumplidas'], 0, 15) as $pi)
                <tr>
                    <td><strong>INCUMPLIDA ({{ $pi['dias_atraso'] }}d)</strong></td>
                    <td>{{ $pi['fecha_promesa'] }}</td>
                    <td>{{ $pi['numero_documento'] }}</td>
                    <td>{{ $pi['cliente_nombre'] }}</td>
                    <td>{{ $pi['canal'] }} {{ $pi['contacto_cliente'] ? '- '.$pi['contacto_cliente'] : '' }}</td>
                    <td class="num">${{ number_format($pi['monto_prometido'], 2) }}</td>
                </tr>
            @endforeach
            @foreach(array_slice($datos['promesas_agenda'], 0, 20) as $pa)
                <tr>
                    <td>VIGENTE</td>
                    <td>{{ $pa['fecha_promesa'] }}</td>
                    <td>{{ $pa['numero_documento'] }}</td>
                    <td>{{ $pa['cliente_nombre'] }}</td>
                    <td>{{ $pa['canal'] }} {{ $pa['contacto_cliente'] ? '- '.$pa['contacto_cliente'] : '' }}</td>
                    <td class="num">${{ number_format($pa['monto_prometido'], 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    @endif
</body>
</html>
