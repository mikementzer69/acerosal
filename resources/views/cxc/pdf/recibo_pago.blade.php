<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Recibo de Cobro {{ $pago->numero_recibo }}</title>
    <style>
        @page { margin: 1.5cm 1.5cm; }
        body { font-family: Helvetica, Arial, sans-serif; font-size: 11px; color: #111827; }
        .header-box { width: 100%; border-bottom: 2px solid #0f172a; padding-bottom: 10px; margin-bottom: 14px; }
        .company { font-size: 16px; font-weight: bold; color: #0f172a; text-transform: uppercase; }
        .recibo-badge { border: 1.5px solid #0f172a; border-radius: 6px; padding: 8px 12px; text-align: center; background: #f8fafc; }
        .info-table { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        .info-table td { padding: 5px 6px; border: 1px solid #cbd5e1; }
        .info-lbl { font-weight: bold; background: #f1f5f9; width: 22%; color: #334155; }
        .det-table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        .det-table th { background: #0f172a; color: #fff; padding: 7px 6px; text-align: left; font-size: 10px; }
        .det-table td { padding: 6px; border-bottom: 1px solid #cbd5e1; font-size: 10.5px; }
        .num { text-align: right; }
        .anulado-banner { background: #fee2e2; border: 2px solid #dc2626; color: #991b1b; text-align: center; font-weight: bold; padding: 8px; margin-bottom: 12px; font-size: 13px; }
        .firmas { width: 100%; margin-top: 48px; border-collapse: collapse; }
        .firmas td { width: 45%; text-align: center; padding-top: 30px; }
        .linea-firma { border-top: 1px solid #111827; width: 80%; margin: 0 auto 4px auto; }
    </style>
</head>
<body>
    @if($pago->estado === 'ANULADO')
        <div class="anulado-banner">
            DOCUMENTO ANULADO — MOTIVO: {{ $pago->motivo_anulacion }}
        </div>
    @endif

    <table class="header-box">
        <tr>
            <td style="width: 68%; vertical-align: top;">
                <div class="company">{{ $empresa['nombre'] }}</div>
                <div style="font-size: 10px; color: #334155; margin-top: 3px;">
                    @if($empresa['nit']) NIT: {{ $empresa['nit'] }} &nbsp;|&nbsp; @endif
                    @if($empresa['nrc']) NRC: {{ $empresa['nrc'] }} @endif
                </div>
                @if($empresa['direccion'])
                    <div style="font-size: 9.5px; color: #475569; margin-top: 2px;">{{ $empresa['direccion'] }}</div>
                @endif
            </td>
            <td style="width: 32%; vertical-align: top;">
                <div class="recibo-badge">
                    <div style="font-size: 9.5px; font-weight: bold; color: #475569;">COMPROBANTE DE COBRO</div>
                    <div style="font-size: 15px; font-weight: bold; color: #0f172a; margin: 3px 0;">{{ $pago->numero_recibo }}</div>
                    <div style="font-size: 10px;">Fecha: <strong>{{ $pago->fecha_pago?->format('d/m/Y') }}</strong></div>
                </div>
            </td>
        </tr>
    </table>

    <table class="info-table">
        <tr>
            <td class="info-lbl">Recibimos de:</td>
            <td colspan="3"><strong>{{ $pago->cliente?->codigo }} — {{ $pago->cliente?->nombre }}</strong></td>
        </tr>
        <tr>
            <td class="info-lbl">NIT / Documento:</td>
            <td>{{ $pago->cliente?->nit ?: ($pago->cliente?->documento ?: 'N/D') }}</td>
            <td class="info-lbl">NRC:</td>
            <td>{{ $pago->cliente?->nrc ?: 'N/D' }}</td>
        </tr>
        <tr>
            <td class="info-lbl">Forma de Pago:</td>
            <td>{{ $pago->forma_pago_texto }}</td>
            <td class="info-lbl">Banco / Referencia:</td>
            <td>{{ trim(($pago->banco ? $pago->banco . ' - ' : '') . ($pago->referencia ?? '')) ?: '---' }}</td>
        </tr>
        <tr>
            <td class="info-lbl">Monto Recibido:</td>
            <td style="font-size: 13px; font-weight: bold; color: #059669;">${{ number_format($pago->monto_total, 2) }} USD</td>
            <td class="info-lbl">Saldo Restante Cliente:</td>
            <td style="font-weight: bold;">${{ number_format($saldoActualCliente, 2) }} USD</td>
        </tr>
        @if($pago->observaciones)
        <tr>
            <td class="info-lbl">Observaciones:</td>
            <td colspan="3">{{ $pago->observaciones }}</td>
        </tr>
        @endif
    </table>

    <div style="font-weight: bold; font-size: 11px; margin-bottom: 4px;">DETALLE DE APLICACIÓN A FACTURAS:</div>
    <table class="det-table">
        <thead>
            <tr>
                <th>Documento</th>
                <th>Fecha Emisión</th>
                <th>Concepto</th>
                <th class="num">Saldo Anterior</th>
                <th class="num">Monto Abonado</th>
                <th class="num">Nuevo Saldo</th>
            </tr>
        </thead>
        <tbody>
            @foreach($pago->detalles as $det)
                <tr>
                    <td><strong>{{ $det->cuenta?->numero_documento ?: ('#' . $det->id_cxc) }}</strong></td>
                    <td>{{ $det->cuenta?->fecha_emision?->format('d/m/Y') }}</td>
                    <td>{{ $det->tipo_aplicacion }}</td>
                    <td class="num">${{ number_format($det->saldo_anterior, 2) }}</td>
                    <td class="num"><strong>${{ number_format($det->monto_aplicado, 2) }}</strong></td>
                    <td class="num">${{ number_format($det->saldo_posterior, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <td colspan="4" class="num" style="padding: 8px 6px; font-weight: bold; border-top: 1.5px solid #0f172a;">TOTAL APLICADO EN ESTE RECIBO:</td>
                <td class="num" style="padding: 8px 6px; font-weight: bold; font-size: 12px; border-top: 1.5px solid #0f172a;">${{ number_format($pago->monto_total, 2) }}</td>
                <td style="border-top: 1.5px solid #0f172a;"></td>
            </tr>
        </tfoot>
    </table>

    <table class="firmas">
        <tr>
            <td>
                <div class="linea-firma"></div>
                <strong>Recibido Por (Caja / Cobros)</strong><br>
                <span style="font-size: 9.5px; color: #475569;">{{ $pago->usuario ? trim($pago->usuario->nombre . ' ' . $pago->usuario->apellidos) : $empresa['nombre'] }}</span>
            </td>
            <td style="width: 10%;"></td>
            <td>
                <div class="linea-firma"></div>
                <strong>Firma y Sello Cliente</strong><br>
                <span style="font-size: 9.5px; color: #475569;">{{ $pago->cliente?->nombre }}</span>
            </td>
        </tr>
    </table>

    <div style="margin-top: 24px; font-size: 8.5px; color: #64748b; text-align: center;">
        Impreso el {{ now()->format('d/m/Y H:i') }} — Sistema de Cuentas por Cobrar {{ $empresa['nombre'] }}
    </div>
</body>
</html>
