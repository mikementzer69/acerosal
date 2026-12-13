<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Libro Auxiliar de Bancos</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #0f172a; margin: 14px 18px; }
        .hdr { border-bottom: 2px solid #0f172a; padding-bottom: 6px; margin-bottom: 10px; }
        .hdr h1 { margin: 0; font-size: 14px; }
        .hdr p { margin: 3px 0 0; font-size: 9.5px; color: #334155; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #0f172a; color: #ffffff; padding: 5px; text-align: left; font-size: 8.5px; }
        td { padding: 4px 5px; border-bottom: 1px solid #e2e8f0; font-size: 8.5px; }
        .num { text-align: right; }
        .tot td { background: #f1f5f9; font-weight: bold; border-top: 1.5px solid #0f172a; }
    </style>
</head>
<body>
<div class="hdr">
    <h1>{{ $empresa['nombre'] ?? 'ACEROSAL' }} — LIBRO AUXILIAR DE BANCOS Y CAJA</h1>
    <p>
        Cuenta: <strong>{{ $cuentaSeleccionada ? ($cuentaSeleccionada->nombre_banco . ' - ' . $cuentaSeleccionada->numero_cuenta) : 'Todas las Cuentas' }}</strong>
        | Generado: {{ now()->format('d/m/Y H:i') }}
        | Registros: {{ $movimientos->count() }}
    </p>
</div>

<table>
    <thead>
        <tr>
            <th style="width: 8%;">Fecha</th>
            <th style="width: 15%;">Cuenta</th>
            <th style="width: 11%;">Documento</th>
            <th style="width: 13%;">Subtipo</th>
            <th>Beneficiario / Concepto</th>
            <th class="num" style="width: 10%;">Ingreso (+)</th>
            <th class="num" style="width: 10%;">Egreso (-)</th>
            <th class="num" style="width: 10%;">Saldo</th>
            <th style="width: 8%;">Estado</th>
        </tr>
    </thead>
    <tbody>
        @php $sumIng = 0; $sumEgr = 0; @endphp
        @foreach($movimientos as $m)
            @php
                if ($m->estado === 'APLICADO') {
                    if ($m->tipo === 'INGRESO') $sumIng += $m->monto;
                    else $sumEgr += $m->monto;
                }
            @endphp
            <tr>
                <td>{{ $m->fecha?->format('d/m/Y') }}</td>
                <td>{{ $m->cuentaBancaria?->nombre_banco }}</td>
                <td>{{ $m->numero_documento ?: ('MOV-' . $m->id_movimiento) }}</td>
                <td>{{ $m->subtipo_texto }}</td>
                <td>{{ ($m->beneficiario_origen ? $m->beneficiario_origen . ' — ' : '') . $m->concepto }}</td>
                <td class="num">{{ $m->tipo === 'INGRESO' ? ('$' . number_format($m->monto, 2)) : '' }}</td>
                <td class="num">{{ $m->tipo === 'EGRESO' ? ('$' . number_format($m->monto, 2)) : '' }}</td>
                <td class="num">${{ number_format($m->saldo_posterior, 2) }}</td>
                <td>{{ $m->estado }}</td>
            </tr>
        @endforeach
        <tr class="tot">
            <td colspan="5" class="num">TOTALES APLICADOS</td>
            <td class="num">${{ number_format($sumIng, 2) }}</td>
            <td class="num">${{ number_format($sumEgr, 2) }}</td>
            <td class="num">${{ number_format($sumIng - $sumEgr, 2) }}</td>
            <td></td>
        </tr>
    </tbody>
</table>
</body>
</html>
