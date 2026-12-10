<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Antigüedad de Saldos al {{ $reporte['filtros']['fecha_corte_fmt'] }}</title>
    <style>
        @page { margin: 1.1cm 1.1cm; }
        body { font-family: Helvetica, Arial, sans-serif; font-size: 8.5px; color: #111827; }
        .hdr { width: 100%; border-bottom: 1.5px solid #0f172a; padding-bottom: 6px; margin-bottom: 10px; }
        .comp { font-size: 13px; font-weight: bold; text-transform: uppercase; }
        table.aging { width: 100%; border-collapse: collapse; }
        table.aging th { background: #0f172a; color: #fff; padding: 5px 4px; text-align: left; font-size: 8.3px; }
        table.aging th.num, table.aging td.num { text-align: right; }
        table.aging td { padding: 4px; border-bottom: 0.6px solid #cbd5e1; }
        .cli-row td { font-weight: bold; background: #f8fafc; }
        .doc-row td { font-size: 7.8px; color: #334155; padding-left: 14px; }
    </style>
</head>
<body>
@php
    $emp = $reporte['empresa'];
    $tot = $reporte['totales'];
@endphp
    <table class="hdr">
        <tr>
            <td>
                <div class="comp">{{ $emp['nombre'] }}</div>
                <div style="font-size: 9.5px; font-weight: bold;">REPORTE DE ANTIGÜEDAD DE SALDOS AL {{ $reporte['filtros']['fecha_corte_fmt'] }}</div>
            </td>
            <td style="text-align: right; font-size: 8px;">
                Generado: {{ $reporte['generado_hora'] }}<br>
                Clientes: {{ $tot['cantidad_clientes'] }} | Documentos: {{ $tot['cantidad_docs'] }}
            </td>
        </tr>
    </table>

    <table class="aging">
        <thead>
            <tr>
                <th style="width: 9%;">Código</th>
                <th style="width: 27%;">Cliente / Documento</th>
                <th style="width: 6%; text-align: center;">Docs</th>
                <th class="num" style="width: 10%;">Corriente</th>
                <th class="num" style="width: 9.5%;">1-30 Días</th>
                <th class="num" style="width: 9.5%;">31-60 Días</th>
                <th class="num" style="width: 9.5%;">61-90 Días</th>
                <th class="num" style="width: 9.5%;">+90 Días</th>
                <th class="num" style="width: 10%;">Total ($)</th>
            </tr>
        </thead>
        <tbody>
            @foreach($reporte['clientes'] as $cli)
                <tr class="cli-row">
                    <td>{{ $cli['codigo'] }}</td>
                    <td>{{ $cli['nombre'] }}</td>
                    <td style="text-align: center;">{{ $cli['cantidad_docs'] }}</td>
                    <td class="num">${{ number_format($cli['corriente'], 2) }}</td>
                    <td class="num">${{ number_format($cli['d1_30'], 2) }}</td>
                    <td class="num">${{ number_format($cli['d31_60'], 2) }}</td>
                    <td class="num">${{ number_format($cli['d61_90'], 2) }}</td>
                    <td class="num">${{ number_format($cli['d90_mas'], 2) }}</td>
                    <td class="num">${{ number_format($cli['total'], 2) }}</td>
                </tr>
                @if(!empty($incluirDetalle))
                    @foreach($cli['documentos'] as $d)
                        <tr class="doc-row">
                            <td></td>
                            <td>&bull; {{ $d['numero_documento'] }} (Emi: {{ $d['fecha_emision'] }} | Venc: {{ $d['fecha_vencimiento'] }} | Mora: {{ $d['dias_mora'] }}d)</td>
                            <td></td>
                            <td class="num">{{ $d['tramo'] === 'corriente' ? '$'.number_format($d['saldo_pendiente'], 2) : '' }}</td>
                            <td class="num">{{ $d['tramo'] === 'd1_30' ? '$'.number_format($d['saldo_pendiente'], 2) : '' }}</td>
                            <td class="num">{{ $d['tramo'] === 'd31_60' ? '$'.number_format($d['saldo_pendiente'], 2) : '' }}</td>
                            <td class="num">{{ $d['tramo'] === 'd61_90' ? '$'.number_format($d['saldo_pendiente'], 2) : '' }}</td>
                            <td class="num">{{ $d['tramo'] === 'd90_mas' ? '$'.number_format($d['saldo_pendiente'], 2) : '' }}</td>
                            <td class="num">${{ number_format($d['saldo_pendiente'], 2) }}</td>
                        </tr>
                    @endforeach
                @endif
            @endforeach
        </tbody>
        <tfoot>
            <tr style="font-weight: bold; background: #e2e8f0; border-top: 1.5px solid #0f172a;">
                <td colspan="2" style="padding: 6px 4px;">TOTAL GENERAL CARTERA</td>
                <td style="text-align: center;">{{ $tot['cantidad_docs'] }}</td>
                <td class="num">${{ number_format($tot['corriente'], 2) }}</td>
                <td class="num">${{ number_format($tot['d1_30'], 2) }}</td>
                <td class="num">${{ number_format($tot['d31_60'], 2) }}</td>
                <td class="num">${{ number_format($tot['d61_90'], 2) }}</td>
                <td class="num">${{ number_format($tot['d90_mas'], 2) }}</td>
                <td class="num">${{ number_format($tot['total_cartera'], 2) }}</td>
            </tr>
        </tfoot>
    </table>
</body>
</html>
