@extends('layouts.app')

@section('content')
<div class="erp-section" style="max-width: 1380px;">

    {{-- ENCABEZADO --}}
    <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 12px; margin-bottom: 18px;">
        <div>
            <h2 class="erp-title" style="margin-bottom: 4px;">
                <i class="fa-solid fa-money-bill-transfer" style="color: #7c3aed;"></i> Remesas de Caja General hacia Banco
            </h2>
            <div style="font-size: 13px; color: #475569;">
                Agrupe los recibos de CxC cobrados en efectivo o cheque en Caja en una sola boleta de depósito bancario.
            </div>
        </div>
        <div style="display: flex; gap: 8px;">
            <a href="{{ route('bancos.movimientos.index') }}" class="btn-primary" style="background: #2563eb; text-decoration: none;">
                <i class="fa-solid fa-book-open"></i> Libro de Bancos
            </a>
            <a href="{{ route('bancos.index') }}" class="btn-secondary" style="text-decoration: none;">
                <i class="fa-solid fa-arrow-left"></i> Cuentas
            </a>
        </div>
    </div>

    @if(session('success'))
        <div style="background: #dcfce7; border: 1px solid #16a34a; color: #14532d; padding: 12px 16px; border-radius: 8px; margin-bottom: 16px; font-weight: 700;">
            <i class="fa-solid fa-circle-check"></i> {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div style="background: #fee2e2; border: 1px solid #dc2626; color: #7f1d1d; padding: 12px 16px; border-radius: 8px; margin-bottom: 16px; font-weight: 700;">
            <i class="fa-solid fa-triangle-exclamation"></i> {{ session('error') }}
        </div>
    @endif

    {{-- FORMULARIO DE NUEVA REMESA --}}
    <form method="POST" action="{{ route('bancos.remesas.store') }}" style="background: #0f172a; color: #f8fafc; border: 1px solid #334155; border-radius: 12px; padding: 20px; margin-bottom: 24px;">
        @csrf
        <h4 style="margin: 0 0 14px; color: #c084fc; font-size: 16px;">
            <i class="fa-solid fa-layer-group"></i> 1. Armar Nueva Remesa Bancaria
        </h4>

        @if($bancos->isEmpty())
            <div style="background: #78350f; color: #fde68a; padding: 12px 14px; border-radius: 8px; margin-bottom: 14px;">
                <i class="fa-solid fa-circle-info"></i> Aún no tiene cuentas bancarias (Corriente / Ahorro) registradas.
                <a href="{{ route('bancos.index') }}" style="color: #fff; font-weight: 800; text-decoration: underline;">Cree una cuenta bancaria aquí</a> para poder remesar efectivo.
            </div>
        @endif

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 12px; margin-bottom: 16px;">
            <div>
                <label style="display: block; font-size: 12px; color: #cbd5e1; font-weight: 700; margin-bottom: 5px;">Caja Origen *</label>
                <select name="id_cuenta_origen" required style="width: 100%; height: 40px; padding: 6px 10px; background: #1e293b; color: #fff; border: 1px solid #475569; border-radius: 6px;">
                    @foreach($cajas as $cj)
                        <option value="{{ $cj->id_cuenta_bancaria }}">
                            {{ $cj->nombre_banco }} (${{ number_format($cj->saldo_actual, 2) }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label style="display: block; font-size: 12px; color: #cbd5e1; font-weight: 700; margin-bottom: 5px;">Cuenta Bancaria Destino *</label>
                <select name="id_cuenta_destino" required style="width: 100%; height: 40px; padding: 6px 10px; background: #1e293b; color: #fff; border: 1px solid #475569; border-radius: 6px;">
                    <option value="">-- Seleccione Banco Destino --</option>
                    @foreach($bancos as $bco)
                        <option value="{{ $bco->id_cuenta_bancaria }}">
                            {{ $bco->nombre_banco }} — {{ $bco->numero_cuenta }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label style="display: block; font-size: 12px; color: #cbd5e1; font-weight: 700; margin-bottom: 5px;">Fecha de Remesa *</label>
                <input type="date" name="fecha_remesa" value="{{ now()->toDateString() }}" required
                       style="width: 100%; height: 40px; padding: 6px 10px; background: #1e293b; color: #fff; border: 1px solid #475569; border-radius: 6px;">
            </div>

            <div>
                <label style="display: block; font-size: 12px; color: #cbd5e1; font-weight: 700; margin-bottom: 5px;">N° Boleta de Depósito</label>
                <input type="text" name="numero_boleta" placeholder="Ej. BOL-004821"
                       style="width: 100%; height: 40px; padding: 6px 10px; background: #1e293b; color: #fff; border: 1px solid #475569; border-radius: 6px;">
            </div>

            <div>
                <label style="display: block; font-size: 12px; color: #cbd5e1; font-weight: 700; margin-bottom: 5px;">Monto Manual (solo si no marca recibos)</label>
                <input type="number" step="0.01" min="0" name="monto_manual" id="inMontoManualRem" placeholder="0.00"
                       style="width: 100%; height: 40px; padding: 6px 10px; background: #1e293b; color: #4ade80; border: 1px solid #475569; border-radius: 6px; font-weight: 700;">
            </div>
        </div>

        {{-- RECIBOS CXC PENDIENTES DE REMESAR --}}
        <div style="margin-bottom: 14px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                <strong style="font-size: 13px; color: #38bdf8;">
                    Recibos CxC cobrados en Caja pendientes de remesar ({{ $recibosPendientes->count() }})
                </strong>
                @if($recibosPendientes->isNotEmpty())
                    <label style="cursor: pointer; font-size: 12px; color: #fde68a;">
                        <input type="checkbox" id="chkTodosRecibos" onchange="toggleTodosRecibos(this)" style="margin-right: 4px;">
                        Seleccionar todos
                    </label>
                @endif
            </div>

            <div class="erp-table-container" style="overflow-x: auto; max-height: 300px;">
                <table class="erp-table" style="width: 100%;">
                    <thead>
                        <tr>
                            <th style="width: 40px; text-align: center;">Sel.</th>
                            <th>Recibo CxC</th>
                            <th>Fecha</th>
                            <th>Cliente</th>
                            <th>Forma de Pago</th>
                            <th style="text-align: right;">Monto en Caja ($)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recibosPendientes as $rp)
                            @php $mCaja = (float) ($rp->movimientoBanco?->monto ?? $rp->monto_total); @endphp
                            <tr>
                                <td style="text-align: center;">
                                    <input type="checkbox" class="chk-recibo-rem" name="ids_recibos[]" value="{{ $rp->id_pago }}"
                                           data-monto="{{ number_format($mCaja, 2, '.', '') }}" onchange="recalcularTotalRemesa()"
                                           style="width: 16px; height: 16px; cursor: pointer;">
                                </td>
                                <td style="font-weight: 700; color: #38bdf8;">{{ $rp->numero_recibo }}</td>
                                <td>{{ $rp->fecha_pago?->format('d/m/Y') }}</td>
                                <td style="color: #ffffff; font-weight: 700;">{{ $rp->cliente?->nombre ?? '---' }}</td>
                                <td style="color: #cbd5e1;">{{ $rp->forma_pago_texto }}</td>
                                <td style="text-align: right; font-weight: 800; color: #4ade80;">${{ number_format($mCaja, 2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" style="text-align: center; padding: 18px; color: #94a3b8;">
                                    No hay recibos de CxC en Caja pendientes de remesar (puede ingresar un monto manual arriba si desea trasladar efectivo).
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; padding-top: 12px; border-top: 1px solid #334155;">
            <div style="flex: 1; min-width: 240px;">
                <input type="text" name="observaciones" placeholder="Observaciones opcionales de la boleta de remesa..."
                       style="width: 100%; padding: 9px 12px; background: #1e293b; color: #fff; border: 1px solid #475569; border-radius: 6px;">
            </div>
            <div style="display: flex; align-items: center; gap: 16px;">
                <div style="text-align: right;">
                    <div style="font-size: 11px; color: #94a3b8;">TOTAL REMESA SELECCIONADA</div>
                    <div id="lblTotalRemesa" style="font-size: 22px; font-weight: 800; color: #4ade80;">$0.00</div>
                </div>
                <button type="submit" class="btn-primary" {{ $bancos->isEmpty() ? 'disabled' : '' }}
                        style="background: #7c3aed; padding: 11px 22px; font-size: 14px; font-weight: 800;">
                    <i class="fa-solid fa-paper-plane"></i> Registrar Remesa
                </button>
            </div>
        </div>
    </form>

    {{-- HISTORIAL DE REMESAS --}}
    <h4 style="margin: 0 0 10px; color: #0f172a; font-weight: 800;">
        <i class="fa-solid fa-clock-rotate-left"></i> 2. Historial de Remesas Realizadas
    </h4>
    <div class="erp-table-container" style="overflow-x: auto;">
        <table class="erp-table" style="width: 100%;">
            <thead>
                <tr>
                    <th>N° Remesa</th>
                    <th>Fecha</th>
                    <th>Caja Origen</th>
                    <th>Banco Destino</th>
                    <th>Boleta</th>
                    <th style="text-align: center;">Recibos</th>
                    <th style="text-align: right;">Monto ($)</th>
                    <th style="text-align: center;">Estado</th>
                </tr>
            </thead>
            <tbody>
                @forelse($remesas as $rem)
                    <tr>
                        <td style="font-weight: 800; color: #38bdf8;">{{ $rem->numero_remesa }}</td>
                        <td>{{ $rem->fecha_remesa?->format('d/m/Y') }}</td>
                        <td style="color: #cbd5e1;">{{ $rem->cuentaOrigen?->nombre_banco }}</td>
                        <td style="color: #ffffff; font-weight: 700;">{{ $rem->cuentaDestino?->nombre_banco }} ({{ $rem->cuentaDestino?->numero_cuenta }})</td>
                        <td style="color: #fbbf24;">{{ $rem->numero_boleta ?: '---' }}</td>
                        <td style="text-align: center; font-weight: 700;">{{ $rem->cantidad_recibos }}</td>
                        <td style="text-align: right; font-weight: 800; color: #4ade80;">${{ number_format($rem->monto_total, 2) }}</td>
                        <td style="text-align: center;">
                            @if($rem->estado === 'APLICADA')
                                <span style="background: #14532d; color: #4ade80; padding: 3px 8px; border-radius: 999px; font-size: 11px; font-weight: 700;">APLICADA</span>
                            @else
                                <span style="background: #7f1d1d; color: #fecaca; padding: 3px 8px; border-radius: 999px; font-size: 11px; font-weight: 700;">ANULADA</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" style="text-align: center; padding: 24px; color: #94a3b8;">
                            Aún no se han registrado remesas bancarias.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('cxc.partials.paginacion', ['paginator' => $remesas, 'etiqueta' => 'remesas'])
</div>

<script>
function toggleTodosRecibos(master) {
    document.querySelectorAll('.chk-recibo-rem').forEach(chk => { chk.checked = master.checked; });
    recalcularTotalRemesa();
}
function recalcularTotalRemesa() {
    let total = 0;
    document.querySelectorAll('.chk-recibo-rem:checked').forEach(chk => {
        total += parseFloat(chk.dataset.monto || '0');
    });
    document.getElementById('lblTotalRemesa').textContent = '$' + total.toFixed(2);
}
</script>
@endsection
