<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Reporte de Cobros CxC</title>
    <style>
        @page { margin: 1.3cm 1.2cm; }
        body { font-family: Helvetica, Arial, sans-serif; font-size: 9px; color: #111827; }
        .hdr { width: 100%; border-bottom: 1.5px solid #0f172a; padding-bottom: 6px; margin-bottom: 10px; }
        .comp { font-size: 13px; font-weight: bold; text-transform: uppercase; }
        table.grid { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
        table.grid th { background: #0f172a; color: #fff; padding: 5px; text-align: left; font-size: 8.5px; }
        table.grid td { padding: 4.5px 5px; border-bottom: 0.6px solid #cbd5e1; }
        .num { text-align: right; }
        .anulado td { color: #9ca3af; text-decoration: line-through; }
    </style>
</head>
<body>
@php
    $emp = $reporte['empresa'];
    $f = $reporte['filtros'];
@endphp
    <table class="hdr">
        <tr>
            <td>
                <div class="comp">{{ $emp['nombre'] }}</div>
                <div style="font-size: 9.5px; font-weight: bold;">REPORTE DE COBROS Y RECIBOS DE CAJA ({{ $f['fecha_inicio_fmt'] }} AL {{ $f['fecha_fin_fmt'] }})</div>
            </td>
            <td style="text-align: right; font-size: 8px;">
                Generado: {{ $reporte['generado_hora'] }}<br>
                Recibos válidos: {{ $reporte['totales']['cantidad_aplicados'] }}
            </td>
        </tr>
    </table>

    <table class="grid">
        <thead>
            <tr>
                <th>Recibo</th>
                <th>Fecha</th>
                <th>Cliente</th>
                <th>Forma de Pago</th>
                <th>Referencia</th>
                <th>Facturas</th>
                <th class="num">Monto ($)</th>
            </tr>
        </thead>
        <tbody>
            @foreach($reporte['pagos'] as $p)
                <tr class="{{ $p->estado === 'ANULADO' ? 'anulado' : '' }}">
                    <td><strong>{{ $p->numero_recibo }}</strong>{{ $p->estado === 'ANULADO' ? ' (ANUL)' : '' }}</td>
                    <td>{{ $p->fecha_pago?->format('d/m/Y') }}</td>
                    <td>{{ $p->cliente?->codigo }} - {{ $p->cliente?->nombre }}</td>
                    <td>{{ $p->forma_pago_texto }}</td>
                    <td>{{ trim(($p->banco ? $p->banco . ' ' : '') . ($p->referencia ?? '')) ?: '-' }}</td>
                    <td>{{ $p->detalles->map(fn($d) => $d->cuenta?->numero_documento)->implode(', ') }}</td>
                    <td class="num">${{ number_format($p->estado === 'ANULADO' ? 0 : $p->monto_total, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr style="font-weight: bold; background: #e2e8f0; border-top: 1.5px solid #0f172a;">
                <td colspan="6" class="num" style="padding: 6px;">TOTAL COBRADO EN EL PERÍODO:</td>
                <td class="num" style="padding: 6px;">${{ number_format($reporte['totales']['total_cobrado'], 2) }}</td>
            </tr>
        </tfoot>
    </table>

    <div style="font-weight: bold; margin-bottom: 4px;">RESUMEN POR FORMA DE PAGO:</div>
    <table class="grid" style="width: 60%;">
        <thead>
            <tr>
                <th>Forma de Pago</th>
                <th class="num">Recibos</th>
                <th class="num">Total ($)</th>
            </tr>
        </thead>
        <tbody>
            @foreach($reporte['resumen_formas'] as $rf)
                <tr>
                    <td>{{ $rf['etiqueta'] }}</td>
                    <td class="num">{{ $rf['cantidad'] }}</td>
                    <td class="num">${{ number_format($rf['monto'], 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
