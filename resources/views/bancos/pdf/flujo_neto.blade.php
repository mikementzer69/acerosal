<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Flujo de Efectivo Neto Consolidado (360°)</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 9.5px; color: #0f172a; margin: 16px 20px; }
        .hdr { border-bottom: 2px solid #0f172a; padding-bottom: 6px; margin-bottom: 12px; }
        .hdr h1 { margin: 0; font-size: 14px; }
        .hdr p { margin: 3px 0 0; font-size: 9.5px; color: #334155; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        th { background: #0f172a; color: #fff; padding: 6px; text-align: left; font-size: 8.5px; }
        td { padding: 5px 6px; border-bottom: 1px solid #e2e8f0; font-size: 8.5px; }
        .num { text-align: right; }
        .tot td { background: #f1f5f9; font-weight: bold; border-top: 1.5px solid #0f172a; }
    </style>
</head>
<body>
@php $k = $datos['kpis']; $t = $datos['totales']; @endphp
<div class="hdr">
    <h1>{{ $datos['empresa']['nombre'] ?? 'ACEROSAL' }} — FLUJO DE EFECTIVO NETO CONSOLIDADO (TESORERÍA 360°)</h1>
    <p>
        Generado: {{ $datos['generado_hora'] }}
        | Saldo Disponible Hoy (Bancos + Caja): <strong>${{ number_format($k['saldo_disponible_hoy'], 2) }}</strong>
        | Saldo Final Proyectado: <strong>${{ number_format($k['saldo_final_proyectado'], 2) }}</strong>
    </p>
</div>

<table>
    <thead>
        <tr>
            <th>Período</th>
            <th>Rango de Fechas</th>
            <th class="num">Saldo Inicial</th>
            <th class="num">Entradas CxC (+)</th>
            <th class="num">Salidas CxP (-)</th>
            <th class="num">Flujo Neto</th>
            <th class="num">Saldo Final Proyectado</th>
            <th style="text-align: center;">Liquidez</th>
        </tr>
    </thead>
    <tbody>
        @foreach($datos['periodos'] as $p)
        <tr>
            <td><strong>{{ $p['etiqueta'] }}</strong></td>
            <td>{{ $p['rango_fmt'] }}</td>
            <td class="num">${{ number_format($p['saldo_inicial'], 2) }}</td>
            <td class="num" style="color: #15803d;">+${{ number_format($p['entradas_cxc_total'], 2) }}</td>
            <td class="num" style="color: #b91c1c;">-${{ number_format($p['salidas_cxp_total'], 2) }}</td>
            <td class="num">${{ number_format($p['flujo_neto'], 2) }}</td>
            <td class="num"><strong>${{ number_format($p['saldo_final_proyectado'], 2) }}</strong></td>
            <td style="text-align: center; color: {{ $p['alerta_liquidez'] ? '#b91c1c' : '#15803d' }};">
                <strong>{{ $p['alerta_liquidez'] ? 'DÉFICIT' : 'OK' }}</strong>
            </td>
        </tr>
        @endforeach
        <tr class="tot">
            <td colspan="2">TOTALES DEL HORIZONTE</td>
            <td class="num">${{ number_format($k['saldo_disponible_hoy'], 2) }}</td>
            <td class="num">+${{ number_format($t['entradas_cxc'], 2) }}</td>
            <td class="num">-${{ number_format($t['salidas_cxp'], 2) }}</td>
            <td class="num">${{ number_format($t['flujo_neto'], 2) }}</td>
            <td class="num">${{ number_format($k['saldo_final_proyectado'], 2) }}</td>
            <td></td>
        </tr>
    </tbody>
</table>
</body>
</html>
