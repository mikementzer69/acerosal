<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Estado de Cuenta — {{ $estado['cliente']->codigo }}</title>
    <style>
        @page { margin: 1.3cm 1.2cm; }
        body { font-family: Helvetica, Arial, sans-serif; font-size: 9.5px; color: #111827; }
        .hdr { width: 100%; border-bottom: 2px solid #0f172a; padding-bottom: 8px; margin-bottom: 10px; }
        .comp { font-size: 14px; font-weight: bold; text-transform: uppercase; }
        .box-cli { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        .box-cli td { border: 1px solid #cbd5e1; padding: 5px 7px; }
        .lbl { background: #f1f5f9; font-weight: bold; width: 18%; }
        .sec-title { font-size: 10.5px; font-weight: bold; background: #e2e8f0; padding: 5px 7px; margin: 10px 0 4px 0; }
        table.grid { width: 100%; border-collapse: collapse; }
        table.grid th { background: #0f172a; color: #fff; padding: 5px; text-align: left; font-size: 8.8px; }
        table.grid td { padding: 4.5px 5px; border-bottom: 0.6px solid #cbd5e1; font-size: 8.8px; }
        .num { text-align: right; }
        .center { text-align: center; }
    </style>
</head>
<body>
@php
    $emp = $estado['empresa'];
    $cli = $estado['cliente'];
    $cred = $estado['credito'];
    $f = $estado['filtros'];
@endphp
    <table class="hdr">
        <tr>
            <td>
                <div class="comp">{{ $emp['nombre'] }}</div>
                <div style="font-size: 9px; color: #334155;">ESTADO DE CUENTA DE CLIENTE — VALORES EN USD</div>
            </td>
            <td style="text-align: right; font-size: 8.5px;">
                Fecha de Emisión: <strong>{{ $estado['generado_hora'] }}</strong><br>
                Período Auxiliar: {{ $f['fecha_inicio_fmt'] }} al {{ $f['fecha_fin_fmt'] }}
            </td>
        </tr>
    </table>

    <table class="box-cli">
        <tr>
            <td class="lbl">Cliente:</td>
            <td colspan="3"><strong>{{ $cli->codigo }} — {{ $cli->nombre }}</strong></td>
        </tr>
        <tr>
            <td class="lbl">NIT / NRC:</td>
            <td>{{ $cli->nit ?: $cli->documento }} / {{ $cli->nrc ?: 'N/D' }}</td>
            <td class="lbl">Teléfono:</td>
            <td>{{ $cli->telefono ?: 'N/D' }}</td>
        </tr>
        <tr>
            <td class="lbl">Límite Crédito:</td>
            <td>${{ number_format($cred['limite_credito'], 2) }} ({{ $cred['dias_credito'] }} días)</td>
            <td class="lbl">Saldo Total Actual:</td>
            <td><strong>${{ number_format($cred['saldo_total'], 2) }}</strong> (Vencido: ${{ number_format($cred['saldo_vencido'], 2) }})</td>
        </tr>
    </table>

    <div class="sec-title">1. DETALLE DE FACTURAS PENDIENTES DE PAGO</div>
    <table class="grid">
        <thead>
            <tr>
                <th>Documento</th>
                <th class="center">Emisión</th>
                <th class="center">Vencimiento</th>
                <th class="center">Mora</th>
                <th class="num">Monto Original</th>
                <th class="num">Abonado / NC</th>
                <th class="num">Saldo Pendiente</th>
            </tr>
        </thead>
        <tbody>
            @forelse($estado['facturas_pendientes'] as $fp)
                <tr>
                    <td><strong>{{ $fp->numero_documento }}</strong></td>
                    <td class="center">{{ $fp->fecha_emision?->format('d/m/Y') }}</td>
                    <td class="center">{{ $fp->fecha_vencimiento?->format('d/m/Y') }}</td>
                    <td class="center">{{ $fp->dias_mora > 0 ? $fp->dias_mora . ' d' : 'Al día' }}</td>
                    <td class="num">${{ number_format($fp->monto_original, 2) }}</td>
                    <td class="num">${{ number_format($fp->monto_abonado + $fp->monto_notas_credito, 2) }}</td>
                    <td class="num"><strong>${{ number_format($fp->saldo_pendiente, 2) }}</strong></td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="center">Sin documentos pendientes a la fecha.</td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <td colspan="6" class="num" style="font-weight: bold; border-top: 1.2px solid #0f172a; padding-top: 5px;">SALDO TOTAL POR PAGAR:</td>
                <td class="num" style="font-weight: bold; border-top: 1.2px solid #0f172a; padding-top: 5px;">${{ number_format($cred['saldo_total'], 2) }}</td>
            </tr>
        </tfoot>
    </table>

    <div class="sec-title">2. AUXILIAR DE MOVIMIENTOS ({{ $f['fecha_inicio_fmt'] }} AL {{ $f['fecha_fin_fmt'] }})</div>
    <table class="grid">
        <thead>
            <tr>
                <th style="width: 11%;">Fecha</th>
                <th style="width: 15%;">Referencia</th>
                <th>Concepto</th>
                <th class="num" style="width: 13%;">Cargo (+)</th>
                <th class="num" style="width: 13%;">Abono (-)</th>
                <th class="num" style="width: 14%;">Saldo</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>{{ $f['fecha_inicio_fmt'] }}</td>
                <td><strong>SALDO ANT.</strong></td>
                <td>Saldo anterior al período</td>
                <td class="num">$0.00</td>
                <td class="num">$0.00</td>
                <td class="num"><strong>${{ number_format($estado['saldo_inicial'], 2) }}</strong></td>
            </tr>
            @foreach($estado['movimientos'] as $m)
                <tr>
                    <td>{{ $m['fecha'] }}</td>
                    <td>{{ $m['referencia'] }}</td>
                    <td>{{ $m['concepto'] }}</td>
                    <td class="num">${{ number_format($m['cargo'], 2) }}</td>
                    <td class="num">${{ number_format($m['abono'], 2) }}</td>
                    <td class="num"><strong>${{ number_format($m['saldo'], 2) }}</strong></td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
