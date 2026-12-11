@extends('layouts.app')

@section('content')
<div class="erp-section" style="max-width: 1180px;">

    <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 12px; margin-bottom: 18px;">
        <div>
            <h2 class="erp-title" style="margin-bottom: 4px;">
                <i class="fa-solid fa-file-invoice-dollar"></i> Detalle de Documento — {{ $cuenta->numero_documento }}
            </h2>
            <div style="font-size: 13px; color: #334155; font-weight: 600;">
                Cliente: <strong>{{ $cuenta->cliente?->codigo }} — {{ $cuenta->cliente?->nombre }}</strong>
                &nbsp;|&nbsp; Origen: {{ $cuenta->origen }} ({{ $cuenta->tipo_dte_label }})
            </div>
        </div>

        <div style="display: flex; gap: 8px; flex-wrap: wrap;">
            @if(!in_array($cuenta->estado, ['PAGADA', 'ANULADA']) && $cuenta->saldo_pendiente > 0)
                <a href="{{ route('cxc.pagos.create', ['id_cxc' => $cuenta->id_cxc]) }}" class="btn-primary" style="background: #059669;">
                    <i class="fa-solid fa-cash-register"></i> Registrar Abono
                </a>
            @endif
            <a href="{{ route('cxc.reportes.estado_cuenta', $cuenta->id_cliente) }}" class="btn-primary" style="background: #2563eb;">
                <i class="fa-solid fa-address-card"></i> Estado de Cuenta Cliente
            </a>
            <a href="{{ route('cxc.index') }}" class="btn-secondary">
                <i class="fa-solid fa-arrow-left"></i> Volver a Cartera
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

    {{-- RESUMEN FINANCIERO DEL DOCUMENTO --}}
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 14px; margin-bottom: 20px;">
        <div style="background: #fff; border: 1px solid #cbd5e1; border-left: 4px solid #334155; border-radius: 10px; padding: 14px 16px;">
            <div style="font-size: 11.5px; color: #64748b; font-weight: 700; text-transform: uppercase;">Monto Original</div>
            <div style="font-size: 21px; font-weight: 800; color: #0f172a;">${{ number_format($cuenta->monto_original, 2) }}</div>
            <div style="font-size: 12px; color: #64748b;">Emisión: {{ $cuenta->fecha_emision?->format('d/m/Y') }}</div>
        </div>

        <div style="background: #fff; border: 1px solid #cbd5e1; border-left: 4px solid #059669; border-radius: 10px; padding: 14px 16px;">
            <div style="font-size: 11.5px; color: #64748b; font-weight: 700; text-transform: uppercase;">Abonos + Notas Crédito</div>
            <div style="font-size: 21px; font-weight: 800; color: #059669;">
                ${{ number_format($cuenta->monto_abonado + $cuenta->monto_notas_credito, 2) }}
            </div>
            <div style="font-size: 12px; color: #64748b;">
                Abonos: ${{ number_format($cuenta->monto_abonado, 2) }} | NC: ${{ number_format($cuenta->monto_notas_credito, 2) }}
            </div>
        </div>

        <div style="background: #fff; border: 1px solid #cbd5e1; border-left: 4px solid {{ $cuenta->saldo_pendiente > 0 ? '#dc2626' : '#16a34a' }}; border-radius: 10px; padding: 14px 16px;">
            <div style="font-size: 11.5px; color: #64748b; font-weight: 700; text-transform: uppercase;">Saldo Pendiente</div>
            <div style="font-size: 21px; font-weight: 800; color: {{ $cuenta->saldo_pendiente > 0 ? '#b91c1c' : '#15803d' }};">
                ${{ number_format($cuenta->saldo_pendiente, 2) }}
            </div>
            <div style="font-size: 12px; color: #64748b;">
                Vence: {{ $cuenta->fecha_vencimiento?->format('d/m/Y') }} ({{ $cuenta->dias_credito }} días)
            </div>
        </div>

        <div style="background: #fff; border: 1px solid #cbd5e1; border-left: 4px solid #2563eb; border-radius: 10px; padding: 14px 16px;">
            <div style="font-size: 11.5px; color: #64748b; font-weight: 700; text-transform: uppercase;">Estado y Mora</div>
            <div style="font-size: 18px; font-weight: 800; color: #1e3a8a; margin-top: 2px;">
                {{ $cuenta->estado }}
                @if($cuenta->dias_mora > 0)
                    <span style="color: #dc2626; font-size: 13px;">({{ $cuenta->dias_mora }}d vencido)</span>
                @endif
            </div>
            <div style="font-size: 12px; color: #64748b;">
                @if($cuenta->ordenDespacho)
                    Orden: <a href="{{ route('inventario.despacho.show', $cuenta->ordenDespacho->id_orden_despacho) }}" style="color: #2563eb; font-weight: 700;">
                        {{ $cuenta->ordenDespacho->numero_orden }}
                    </a>
                @else
                    {{ $cuenta->dte_numero_control ?: 'Registro directo CxC' }}
                @endif
            </div>
        </div>
    </div>

    @if($cuenta->observaciones || $cuenta->motivo_anulacion)
        <div style="background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 8px; padding: 12px 16px; margin-bottom: 18px; font-size: 13px; color: #334155;">
            @if($cuenta->observaciones)
                <div><strong>Observaciones:</strong> {{ $cuenta->observaciones }}</div>
            @endif
            @if($cuenta->motivo_anulacion)
                <div style="color: #991b1b; margin-top: 4px;">
                    <strong>Motivo de Anulación:</strong> {{ $cuenta->motivo_anulacion }} ({{ $cuenta->anulado_at?->format('d/m/Y H:i') }})
                </div>
            @endif
        </div>
    @endif

    {{-- TABLA DE RECIBOS APLICADOS A ESTA FACTURA --}}
    <h3 style="font-size: 16px; color: #0f172a; margin-bottom: 10px;">
        <i class="fa-solid fa-handshake" style="color: #7c3aed;"></i> Promesas de Pago y Compromisos de Cobro
    </h3>

    @if(!in_array($cuenta->estado, ['PAGADA', 'ANULADA']) && $cuenta->saldo_pendiente > 0)
        <form method="POST" action="{{ route('cxc.promesas.store') }}" style="background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 10px; padding: 14px 16px; margin-bottom: 14px;">
            @csrf
            <input type="hidden" name="id_cxc" value="{{ $cuenta->id_cxc }}">
            <div class="search-row">
                <div>
                    <label>Fecha Prometida *</label>
                    <input type="date" name="fecha_promesa" value="{{ now()->addDays(3)->toDateString() }}" class="search-input" required>
                </div>
                <div>
                    <label>Monto Prometido ($) *</label>
                    <input type="number" step="0.01" min="0.01" max="{{ $cuenta->saldo_pendiente }}" name="monto_prometido" value="{{ number_format($cuenta->saldo_pendiente, 2, '.', '') }}" class="search-input" style="width: 135px; font-weight: 700;" required>
                </div>
                <div>
                    <label>Medio / Canal *</label>
                    <select name="canal" class="search-input">
                        @foreach(\App\Models\Cxc\CxcPromesaPago::CANALES as $cod => $txt)
                            <option value="{{ $cod }}">{{ $txt }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label>Contacto Cliente</label>
                    <input type="text" name="contacto_cliente" placeholder="Nombre..." class="search-input" style="width: 160px;">
                </div>
                <div style="flex: 1; min-width: 190px;">
                    <label>Nota / Acuerdo</label>
                    <input type="text" name="observaciones" placeholder="Detalle del compromiso..." class="search-input" style="width: 100%;">
                </div>
                <input type="hidden" name="reemplazar_anteriores" value="1">
                <button type="submit" class="btn-primary" style="background: #7c3aed;">
                    <i class="fa-solid fa-calendar-check"></i> Agendar Promesa
                </button>
            </div>
        </form>
    @endif

    <div class="erp-table-container" style="margin-bottom: 24px;">
        <table class="erp-table">
            <thead>
                <tr>
                    <th>Fecha Prometida</th>
                    <th>Canal / Contacto</th>
                    <th>Nota</th>
                    <th style="text-align: right;">Monto Prometido</th>
                    <th style="text-align: right;">Cumplido</th>
                    <th style="text-align: center;">Estado</th>
                    <th style="text-align: center;">Acción</th>
                </tr>
            </thead>
            <tbody>
                @forelse($cuenta->promesas as $pr)
                    @php $estPr = $pr->estado_efectivo; @endphp
                    <tr style="{{ $estPr === 'CANCELADA' ? 'opacity: 0.5;' : '' }}">
                        <td style="color: #ffffff; font-weight: 700;">{{ $pr->fecha_promesa?->format('d/m/Y') }}</td>
                        <td style="color: #e2e8f0;">{{ $pr->canal_texto }} {{ $pr->contacto_cliente ? '• '.$pr->contacto_cliente : '' }}</td>
                        <td style="color: #cbd5e1;">
                            {{ $pr->observaciones ?: '---' }}
                            @if($pr->pagoCumplimiento)
                                &nbsp;(<a href="{{ route('cxc.pagos.show', $pr->id_pago_cumplimiento) }}" style="color: #4ade80; font-weight: 700;">{{ $pr->pagoCumplimiento->numero_recibo }}</a>)
                            @endif
                        </td>
                        <td style="text-align: right; color: #fbbf24; font-weight: 700;">${{ number_format($pr->monto_prometido, 2) }}</td>
                        <td style="text-align: right; color: #4ade80; font-weight: 700;">${{ number_format($pr->monto_cumplido, 2) }}</td>
                        <td style="text-align: center; color: #ffffff; font-weight: 700;">{{ $estPr }}</td>
                        <td style="text-align: center;">
                            @if(!in_array($estPr, ['CUMPLIDA', 'CANCELADA']))
                                <form method="POST" action="{{ route('cxc.promesas.cancelar', $pr->id_promesa) }}" style="display: inline;" onsubmit="return confirm('¿Cancelar promesa?');">
                                    @csrf
                                    <button type="submit" class="btn-table btn-delete"><i class="fa-solid fa-xmark"></i></button>
                                </form>
                            @else
                                <span style="color: #94a3b8;">---</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" style="text-align: center; padding: 14px; color: #94a3b8;">
                            Sin promesas de pago registradas para este documento.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <h3 style="font-size: 16px; color: #0f172a; margin-bottom: 10px;">
        <i class="fa-solid fa-receipt"></i> Recibos de Cobro Aplicados
    </h3>
    <div class="erp-table-container" style="margin-bottom: 24px;">
        <table class="erp-table">
            <thead>
                <tr>
                    <th>N° Recibo</th>
                    <th>Fecha Pago</th>
                    <th>Tipo Aplicación</th>
                    <th>Forma de Pago</th>
                    <th>Referencia / Banco</th>
                    <th style="text-align: right;">Saldo Ant.</th>
                    <th style="text-align: right;">Monto Aplicado</th>
                    <th style="text-align: right;">Saldo Post.</th>
                    <th style="text-align: center;">Estado</th>
                    <th style="text-align: center;">Ver / PDF</th>
                </tr>
            </thead>
            <tbody>
                @forelse($cuenta->detallesPago as $det)
                    @php $p = $det->pago; @endphp
                    <tr style="{{ $p && $p->estado === 'ANULADO' ? 'opacity: 0.5; text-decoration: line-through;' : '' }}">
                        <td style="font-weight: 700;">
                            @if($p)
                                <a href="{{ route('cxc.pagos.show', $p->id_pago) }}" style="color: #38bdf8; text-decoration: none;">
                                    {{ $p->numero_recibo }}
                                </a>
                            @endif
                        </td>
                        <td style="color: #f8fafc;">{{ $p?->fecha_pago?->format('d/m/Y') }}</td>
                        <td style="color: #e2e8f0;">{{ $det->tipo_aplicacion }}</td>
                        <td style="color: #e2e8f0;">{{ $p?->forma_pago_texto }}</td>
                        <td style="color: #cbd5e1;">{{ trim(($p->banco ?? '') . ' ' . ($p->referencia ?? '')) ?: '---' }}</td>
                        <td style="text-align: right; color: #f8fafc;">${{ number_format($det->saldo_anterior, 2) }}</td>
                        <td style="text-align: right; font-weight: 700; color: #4ade80;">${{ number_format($det->monto_aplicado, 2) }}</td>
                        <td style="text-align: right; color: #fbbf24; font-weight: 700;">${{ number_format($det->saldo_posterior, 2) }}</td>
                        <td style="text-align: center; color: #ffffff;">{{ $p?->estado }}</td>
                        <td style="text-align: center;">
                            @if($p)
                                <a href="{{ route('cxc.pagos.recibo_pdf', $p->id_pago) }}" class="btn-table" style="background: #dc2626; color: #fff; padding: 4px 8px; border-radius: 5px; text-decoration: none;" title="Descargar Recibo PDF">
                                    <i class="fa-solid fa-file-pdf"></i>
                                </a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" style="text-align: center; padding: 18px; color: #64748b;">
                            Este documento aún no registra abonos aplicados.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- ANULACIÓN DE CARGO MANUAL / SALDO INICIAL --}}
    @if($cuenta->estado !== 'ANULADA' && in_array($cuenta->origen, ['SALDO_INICIAL', 'MANUAL']) && $cuenta->monto_abonado <= 0)
        <div style="background: #fff1f2; border: 1px solid #fecdd3; border-radius: 10px; padding: 14px 18px;">
            <form method="POST" action="{{ route('cxc.cuentas.anular', $cuenta->id_cxc) }}"
                  onsubmit="return confirm('¿Confirma anular este documento de la cartera del cliente?');"
                  style="display: flex; gap: 12px; align-items: flex-end; flex-wrap: wrap; margin: 0;">
                @csrf
                <div style="flex: 1; min-width: 280px;">
                    <label style="color: #9f1239 !important;">Anular Cargo Manual / Saldo Inicial (Motivo obligatorio):</label>
                    <input type="text" name="motivo_anulacion" required minlength="5" placeholder="Indique el motivo de la baja del documento..." class="search-input" style="width: 100%;">
                </div>
                <button type="submit" class="btn-primary" style="background: #dc2626;">
                    <i class="fa-solid fa-ban"></i> Anular Documento
                </button>
            </form>
        </div>
    @endif

</div>
@endsection
