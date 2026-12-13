@extends('layouts.app')

@section('content')
<div class="erp-section" style="max-width: 1020px;">

    <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 12px; margin-bottom: 18px;">
        <div>
            <h2 class="erp-title" style="margin-bottom: 4px;">
                <i class="fa-solid fa-receipt"></i> Recibo de Cobro — {{ $pago->numero_recibo }}
            </h2>
            <div style="font-size: 13px; color: #334155; font-weight: 600;">
                Cliente: <strong>{{ $pago->cliente?->codigo }} — {{ $pago->cliente?->nombre }}</strong>
                &nbsp;|&nbsp; Fecha: <strong>{{ $pago->fecha_pago?->format('d/m/Y') }}</strong>
            </div>
        </div>

        <div style="display: flex; gap: 8px; flex-wrap: wrap;">
            <a href="{{ route('cxc.pagos.recibo_pdf', $pago->id_pago) }}" class="btn-primary" style="background: #dc2626;">
                <i class="fa-solid fa-file-pdf"></i> Descargar Recibo PDF
            </a>
            <a href="{{ route('cxc.pagos.create', ['id_cliente' => $pago->id_cliente]) }}" class="btn-primary" style="background: #059669;">
                <i class="fa-solid fa-plus"></i> Nuevo Cobro
            </a>
            <a href="{{ route('cxc.pagos.index') }}" class="btn-secondary">
                <i class="fa-solid fa-arrow-left"></i> Historial
            </a>
        </div>
    </div>

    @if(session('success'))
        <div style="background: #dcfce7; border: 1px solid #16a34a; color: #14532d; padding: 12px 16px; border-radius: 8px; margin-bottom: 15px; font-weight: 600;">
            <i class="fa-solid fa-circle-check"></i> {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div style="background: #fee2e2; border: 1px solid #dc2626; color: #7f1d1d; padding: 12px 16px; border-radius: 8px; margin-bottom: 15px; font-weight: 600;">
            <i class="fa-solid fa-triangle-exclamation"></i> {{ session('error') }}
        </div>
    @endif

    @if($pago->estado === 'ANULADO')
        <div style="background: #fee2e2; border: 2px solid #dc2626; color: #7f1d1d; padding: 14px 18px; border-radius: 10px; margin-bottom: 18px;">
            <strong><i class="fa-solid fa-ban"></i> RECIBO ANULADO</strong> —
            Motivo: {{ $pago->motivo_anulacion }}
            ({{ $pago->anulado_at?->format('d/m/Y H:i') }}
            @if($pago->anulador)
                por {{ trim($pago->anulador->nombre . ' ' . $pago->anulador->apellidos) }}
            @endif)
        </div>
    @endif

    {{-- TARJETA DE CABECERA DEL RECIBO --}}
    <div style="background: #fff; border: 1px solid #cbd5e1; border-radius: 10px; padding: 18px 22px; margin-bottom: 20px; display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 14px;">
        <div>
            <div style="font-size: 11px; color: #64748b; text-transform: uppercase; font-weight: 700;">Monto Total Recibido</div>
            <div style="font-size: 24px; font-weight: 800; color: {{ $pago->estado === 'ANULADO' ? '#991b1b' : '#059669' }};">
                ${{ number_format($pago->monto_total, 2) }}
            </div>
        </div>
        <div>
            <div style="font-size: 11px; color: #64748b; text-transform: uppercase; font-weight: 700;">Forma de Pago</div>
            <div style="font-size: 14px; font-weight: 700; color: #0f172a; margin-top: 3px;">{{ $pago->forma_pago_texto }}</div>
            <div style="font-size: 12px; color: #475569;">
                {{ trim(($pago->banco ? 'Banco: ' . $pago->banco . ' | ' : '') . ($pago->referencia ? 'Ref: ' . $pago->referencia : '')) ?: 'Sin referencia bancaria' }}
            </div>
        </div>
        <div>
            <div style="font-size: 11px; color: #64748b; text-transform: uppercase; font-weight: 700;">Registrado Por</div>
            <div style="font-size: 14px; font-weight: 700; color: #0f172a; margin-top: 3px;">
                {{ $pago->usuario ? trim($pago->usuario->nombre . ' ' . $pago->usuario->apellidos) : 'Sistema' }}
            </div>
            <div style="font-size: 12px; color: #475569;">{{ $pago->created_at?->format('d/m/Y H:i') }}</div>
        </div>
        <div>
            <div style="font-size: 11px; color: #64748b; text-transform: uppercase; font-weight: 700;">Saldo Actual del Cliente</div>
            <div style="font-size: 18px; font-weight: 800; color: #1e3a8a; margin-top: 2px;">${{ number_format($saldoActualCliente, 2) }}</div>
            <a href="{{ route('cxc.reportes.estado_cuenta', $pago->id_cliente) }}" style="font-size: 12px; color: #2563eb; font-weight: 700; text-decoration: none;">
                Ver Estado de Cuenta &rarr;
            </a>
        </div>
        @if($pago->cuentaBancaria)
            <div>
                <div style="font-size: 11px; color: #059669; text-transform: uppercase; font-weight: 700;">Ingreso en Bancos / Caja</div>
                <div style="font-size: 14px; font-weight: 800; color: #0f172a; margin-top: 2px;">
                    {{ $pago->cuentaBancaria->nombre_banco }} ({{ $pago->cuentaBancaria->numero_cuenta }})
                </div>
                <div style="font-size: 12px; margin-top: 2px;">
                    <a href="{{ route('bancos.movimientos.index', ['id_cuenta_bancaria' => $pago->id_cuenta_bancaria]) }}" style="color: #059669; font-weight: 700; text-decoration: none;">
                        Ver en Libro de Bancos &rarr;
                    </a>
                    @if($pago->remesa)
                        · <span style="color: #7c3aed; font-weight: 700;">Remesa {{ $pago->remesa->numero_remesa }}</span>
                    @endif
                </div>
            </div>
        @endif
    </div>

    {{-- DETALLE DE FACTURAS APLICADAS --}}
    <h3 style="font-size: 15.5px; color: #0f172a; margin-bottom: 10px;">
        <i class="fa-solid fa-list-check"></i> Desglose de Facturas Abonadas en este Recibo
    </h3>
    <div class="erp-table-container" style="margin-bottom: 22px;">
        <table class="erp-table">
            <thead>
                <tr>
                    <th>Documento</th>
                    <th>Fecha Emisión</th>
                    <th>Concepto Aplicación</th>
                    <th style="text-align: right;">Saldo Anterior</th>
                    <th style="text-align: right;">Monto Aplicado</th>
                    <th style="text-align: right;">Nuevo Saldo</th>
                </tr>
            </thead>
            <tbody>
                @foreach($pago->detalles as $det)
                    <tr>
                        <td style="font-weight: 700;">
                            @if($det->cuenta)
                                <a href="{{ route('cxc.cuentas.show', $det->cuenta->id_cxc) }}" style="color: #38bdf8; text-decoration: none;">
                                    {{ $det->cuenta->numero_documento }}
                                </a>
                            @else
                                #{{ $det->id_cxc }}
                            @endif
                        </td>
                        <td style="color: #f8fafc;">{{ $det->cuenta?->fecha_emision?->format('d/m/Y') }}</td>
                        <td style="color: #e2e8f0;">{{ $det->tipo_aplicacion }}</td>
                        <td style="text-align: right; color: #f8fafc;">${{ number_format($det->saldo_anterior, 2) }}</td>
                        <td style="text-align: right; font-weight: 800; color: #4ade80;">${{ number_format($det->monto_aplicado, 2) }}</td>
                        <td style="text-align: right; font-weight: 700; color: #fbbf24;">${{ number_format($det->saldo_posterior, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    {{-- REVERSIÓN / ANULACIÓN SEGURA --}}
    @if($pago->estado === 'APLICADO')
        <div style="background: #fff1f2; border: 1px solid #fecdd3; border-radius: 10px; padding: 14px 18px;">
            <form method="POST" action="{{ route('cxc.pagos.anular', $pago->id_pago) }}"
                  onsubmit="return confirm('¿Confirma ANULAR este recibo? Los saldos pendientes de las facturas abonadas volverán a restaurarse.');"
                  style="display: flex; gap: 12px; align-items: flex-end; flex-wrap: wrap; margin: 0;">
                @csrf
                <div style="flex: 1; min-width: 280px;">
                    <label style="color: #9f1239 !important;">Revertir / Anular Recibo de Cobro (Motivo obligatorio):</label>
                    <input type="text" name="motivo_anulacion" required minlength="5"
                           placeholder="Ej. Cheque rechazado, error de digitación en monto o cliente..."
                           class="search-input" style="width: 100%;">
                </div>
                <button type="submit" class="btn-primary" style="background: #dc2626;">
                    <i class="fa-solid fa-rotate-left"></i> Anular y Revertir Saldos
                </button>
            </form>
        </div>
    @endif

</div>
@endsection
