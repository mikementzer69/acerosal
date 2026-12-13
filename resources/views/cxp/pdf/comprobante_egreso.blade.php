<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Comprobante de Egreso {{ $pago->numero_egreso }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #0f172a; margin: 20px 24px; }
        .hdr { border-bottom: 2px solid #0f172a; padding-bottom: 8px; margin-bottom: 14px; }
        .hdr h1 { margin: 0; font-size: 15px; }
        .hdr h2 { margin: 3px 0 0; font-size: 11px; color: #b91c1c; }
        .meta { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        .meta td { padding: 5px 7px; border: 1px solid #cbd5e1; font-size: 9.5px; }
        .lbl { background: #f1f5f9; font-weight: bold; width: 20%; }
        table.grid { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
        table.grid th { background: #0f172a; color: #fff; padding: 6px; text-align: left; font-size: 9px; }
        table.grid td { padding: 5px 6px; border-bottom: 1px solid #e2e8f0; font-size: 9px; }
        .num { text-align: right; }
        .tot td { background: #f1f5f9; font-weight: bold; border-top: 1.5px solid #0f172a; }
        .firmas { width: 100%; margin-top: 48px; border-collapse: collapse; }
        .firmas td { width: 33.3%; text-align: center; padding: 0 14px; }
        .linea { border-top: 1px solid #0f172a; padding-top: 4px; font-size: 9px; font-weight: bold; }
    </style>
</head>
<body>
<div class="hdr">
    <h1>{{ $empresa['nombre'] ?? 'ACEROSAL' }}</h1>
    <h2>COMPROBANTE DE EGRESO / VOUCHER DE PAGO N° {{ $pago->numero_egreso }} {{ $pago->estado === 'ANULADO' ? '(ANULADO)' : '' }}</h2>
</div>

<table class="meta">
    <tr>
        <td class="lbl">Páguese a:</td>
        <td><strong>{{ $pago->proveedor?->nombre }}</strong></td>
        <td class="lbl">Fecha de Pago:</td>
        <td>{{ $pago->fecha_pago?->format('d/m/Y') }}</td>
    </tr>
    <tr>
        <td class="lbl">Forma de Pago:</td>
        <td>{{ $pago->forma_pago_texto }}</td>
        <td class="lbl">N° Cheque / Ref:</td>
        <td><strong>{{ $pago->numero_cheque_ref ?: 'N/A' }}</strong></td>
    </tr>
    <tr>
        <td class="lbl">Cuenta Bancaria:</td>
        <td>{{ $pago->cuentaBancaria ? ($pago->cuentaBancaria->nombre_banco . ' - ' . $pago->cuentaBancaria->numero_cuenta) : 'N/A' }}</td>
        <td class="lbl">Monto Desembolsado:</td>
        <td><strong style="font-size: 12px;">${{ number_format($pago->monto_banco, 2) }} USD</strong></td>
    </tr>
    @if($pago->observaciones)
    <tr>
        <td class="lbl">Concepto / Notas:</td>
        <td colspan="3">{{ $pago->observaciones }}</td>
    </tr>
    @endif
</table>

<table class="grid">
    <thead>
        <tr>
            <th>Documento / Factura</th>
            <th>Tipo Aplicación</th>
            <th class="num">Saldo Anterior</th>
            <th class="num">Monto Aplicado</th>
            <th class="num">Nuevo Saldo</th>
        </tr>
    </thead>
    <tbody>
        @foreach($pago->detalles as $d)
        <tr>
            <td>{{ $d->cuenta?->numero_documento ?? ('#' . $d->id_cxp) }}</td>
            <td>{{ $d->tipo_texto }}</td>
            <td class="num">${{ number_format($d->saldo_anterior, 2) }}</td>
            <td class="num">${{ number_format($d->monto_aplicado, 2) }}</td>
            <td class="num">${{ number_format($d->saldo_posterior, 2) }}</td>
        </tr>
        @endforeach
        <tr class="tot">
            <td colspan="3" class="num">TOTAL APLICADO A CUENTAS POR PAGAR</td>
            <td class="num">${{ number_format($pago->monto_total, 2) }}</td>
            <td></td>
        </tr>
        @if($pago->monto_retenciones > 0)
        <tr>
            <td colspan="3" class="num">Menos: Retenciones / Descuentos</td>
            <td class="num">(${{ number_format($pago->monto_retenciones, 2) }})</td>
            <td></td>
        </tr>
        <tr class="tot">
            <td colspan="3" class="num">LÍQUIDO DESEMBOLSADO (BANCO / CAJA)</td>
            <td class="num">${{ number_format($pago->monto_banco, 2) }}</td>
            <td></td>
        </tr>
        @endif
    </tbody>
</table>

<table class="firmas">
    <tr>
        <td><div class="linea">Elaborado por</div></td>
        <td><div class="linea">Autorizado por</div></td>
        <td><div class="linea">Recibí Conforme (Nombre y DUI)</div></td>
    </tr>
</table>
</body>
</html>
