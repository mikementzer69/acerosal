@extends('layouts.app')

@section('content')
<div class="erp-section" style="max-width: 1120px;">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; margin-bottom: 16px;">
        <div>
            <h2 class="erp-title" style="margin-bottom: 4px;">
                <i class="fa-solid fa-file-invoice-dollar" style="color: #dc2626;"></i> Comprobante de Egreso {{ $pago->numero_egreso }}
                @if($pago->estado === 'ANULADO')
                    <span style="background: #dc2626; color: #fff; font-size: 12px; padding: 3px 10px; border-radius: 999px;">ANULADO</span>
                @endif
            </h2>
            <div style="font-size: 13px; color: #475569;">
                Proveedor: <strong>{{ $pago->proveedor?->nombre }}</strong> · Fecha: {{ $pago->fecha_pago?->format('d/m/Y') }}
            </div>
        </div>
        <div style="display: flex; gap: 8px;">
            <a href="{{ route('cxp.pagos.pdf', $pago->id_pago_cxp) }}" class="btn-primary" style="background: #dc2626; text-decoration: none;">
                <i class="fa-solid fa-file-pdf"></i> Voucher / Comprobante PDF
            </a>
            <a href="{{ route('cxp.pagos.index') }}" class="btn-secondary" style="text-decoration: none;">Historial Egresos</a>
            <a href="{{ route('cxp.index') }}" class="btn-secondary" style="text-decoration: none;">Cartera CxP</a>
        </div>
    </div>

    @if(session('success'))
        <div style="background: #dcfce7; border: 1px solid #16a34a; color: #14532d; padding: 12px 16px; border-radius: 8px; margin-bottom: 14px; font-weight: 700;">
            <i class="fa-solid fa-circle-check"></i> {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div style="background: #fee2e2; border: 1px solid #dc2626; color: #7f1d1d; padding: 12px 16px; border-radius: 8px; margin-bottom: 14px; font-weight: 700;">
            <i class="fa-solid fa-triangle-exclamation"></i> {{ session('error') }}
        </div>
    @endif

    <div style="background: #ffffff; border: 1px solid #cbd5e1; border-radius: 10px; padding: 16px 20px; display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 14px; margin-bottom: 18px;">
        <div>
            <div style="font-size: 11px; color: #64748b; text-transform: uppercase; font-weight: 700;">Total Aplicado a CxP</div>
            <div style="font-size: 22px; font-weight: 800; color: #0f172a;">${{ number_format($pago->monto_total, 2) }}</div>
            <div style="font-size: 12px; color: #475569;">Retenciones / Desc: ${{ number_format($pago->monto_retenciones, 2) }}</div>
        </div>
        <div>
            <div style="font-size: 11px; color: #dc2626; text-transform: uppercase; font-weight: 700;">Desembolso Banco / Caja</div>
            <div style="font-size: 22px; font-weight: 800; color: #dc2626;">${{ number_format($pago->monto_banco, 2) }}</div>
            <div style="font-size: 12px; color: #475569;">{{ $pago->forma_pago_texto }} {{ $pago->numero_cheque_ref ? "({$pago->numero_cheque_ref})" : '' }}</div>
        </div>
        @if($pago->cuentaBancaria)
        <div>
            <div style="font-size: 11px; color: #059669; text-transform: uppercase; font-weight: 700;">Cuenta Bancaria / Caja</div>
            <div style="font-size: 14px; font-weight: 800; color: #0f172a; margin-top: 3px;">
                {{ $pago->cuentaBancaria->nombre_banco }} ({{ $pago->cuentaBancaria->numero_cuenta }})
            </div>
            <a href="{{ route('bancos.movimientos.index', ['id_cuenta_bancaria' => $pago->id_cuenta_bancaria]) }}" style="font-size: 12px; color: #059669; font-weight: 700; text-decoration: none;">
                Ver en Libro de Bancos &rarr;
            </a>
        </div>
        @endif
        <div>
            <div style="font-size: 11px; color: #64748b; text-transform: uppercase; font-weight: 700;">Saldo Actual Proveedor</div>
            <div style="font-size: 18px; font-weight: 800; color: #1e3a8a; margin-top: 3px;">${{ number_format($saldoActualProveedor, 2) }}</div>
            <a href="{{ route('cxp.reportes.estado_cuenta', $pago->id_proveedor) }}" style="font-size: 12px; color: #2563eb; font-weight: 700; text-decoration: none;">
                Ver Estado de Cuenta &rarr;
            </a>
        </div>
    </div>

    <div class="erp-table-container" style="margin-bottom: 20px;">
        <table class="erp-table" style="width: 100%;">
            <thead>
                <tr>
                    <th>Documento</th>
                    <th>Concepto Aplicación</th>
                    <th style="text-align: right;">Saldo Anterior</th>
                    <th style="text-align: right;">Monto Aplicado</th>
                    <th style="text-align: right;">Nuevo Saldo</th>
                </tr>
            </thead>
            <tbody>
                @foreach($pago->detalles as $det)
                    <tr>
                        <td style="font-weight: 800; color: #38bdf8;">{{ $det->cuenta?->numero_documento ?? ('#' . $det->id_cxp) }}</td>
                        <td style="color: #e2e8f0;">{{ $det->tipo_texto }}</td>
                        <td style="text-align: right;">${{ number_format($det->saldo_anterior, 2) }}</td>
                        <td style="text-align: right; font-weight: 800; color: #4ade80;">${{ number_format($det->monto_aplicado, 2) }}</td>
                        <td style="text-align: right; font-weight: 700; color: #fbbf24;">${{ number_format($det->saldo_posterior, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @if($pago->estado === 'APLICADO')
        <div style="background: #fff1f2; border: 1px solid #fecdd3; border-radius: 10px; padding: 14px 18px;">
            <form method="POST" action="{{ route('cxp.pagos.anular', $pago->id_pago_cxp) }}"
                  onsubmit="return confirm('¿Confirma anular este egreso? Se restaurará el saldo de las facturas y se anulará el movimiento/cheque en Bancos.');"
                  style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
                @csrf
                <strong style="color: #9f1239; font-size: 13px;"><i class="fa-solid fa-ban"></i> Anular Egreso:</strong>
                <input type="text" name="motivo_anulacion" required minlength="5" placeholder="Motivo de anulación (mínimo 5 caracteres)..."
                       style="flex: 1; min-width: 240px; padding: 8px 10px; border: 1px solid #fda4af; border-radius: 6px;">
                <button type="submit" class="btn-primary" style="background: #be123c; border: none; cursor: pointer;">Anular Egreso</button>
            </form>
        </div>
    @endif
</div>
@endsection
