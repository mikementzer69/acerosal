@extends('layouts.app')

<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<style>
.select2-container--default .select2-selection--single {
    background-color: #111 !important;
    border: 1px solid #444 !important;
    height: 44px !important;
    color: white !important;
}
.select2-container--default .select2-selection--single .select2-selection__rendered {
    color: white !important;
    line-height: 44px !important;
}
.select2-container--default .select2-selection--single .select2-selection__arrow {
    height: 42px !important;
}
.select2-dropdown {
    background-color: #111 !important;
    border: 1px solid #444 !important;
    color: white !important;
}
.select2-search__field {
    background-color: #222 !important;
    color: white !important;
    border: 1px solid #444 !important;
}
.select2-container--default .select2-results__option {
    color: #fff !important;
    background-color: #111 !important;
}
.select2-results__option--highlighted[aria-selected] {
    background-color: #2563eb !important;
}
</style>

@section('content')
<div class="form-container" style="max-width: 980px !important;">

    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; margin-bottom: 18px;">
        <h2 class="form-title" style="margin: 0;">
            <i class="fa-solid fa-file-circle-plus"></i> Registrar Saldo Inicial / Cargo a Crédito
        </h2>
        <div style="display: flex; gap: 8px; flex-wrap: wrap;">
            <a href="{{ route('cxc.cargos.importar') }}" class="btn-primary" style="text-decoration: none; padding: 8px 16px; background: #059669; font-weight: 700;">
                <i class="fa-solid fa-file-excel"></i> Carga Masiva (Excel / CSV)
            </a>
            <a href="{{ route('cxc.index') }}" class="btn-secondary" style="text-decoration: none; padding: 8px 16px;">
                <i class="fa-solid fa-arrow-left"></i> Volver a Cartera
            </a>
        </div>
    </div>

    @if($errors->any())
        <div class="form-alert form-error" style="background: #7f1d1d; color: #fecaca; padding: 12px 16px; border-radius: 8px; margin-bottom: 18px;">
            <ul style="margin: 0; padding-left: 18px;">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if(session('error'))
        <div style="background: #7f1d1d; color: #fecaca; padding: 12px 16px; border-radius: 8px; margin-bottom: 18px; font-weight: 700;">
            <i class="fa-solid fa-triangle-exclamation"></i> {{ session('error') }}
        </div>
    @endif

    <form method="POST" action="{{ route('cxc.cargos.store') }}">
        @csrf

        <h5 style="border-bottom: 1px solid #334155; padding-bottom: 8px;">
            1. Cliente y Origen del Documento
        </h5>

        <div style="display: flex; gap: 20px; flex-wrap: wrap; margin-bottom: 18px;">
            <div style="flex: 2; min-width: 280px;">
                <label style="display: block; margin-bottom: 6px;">Cliente *</label>
                <select name="id_cliente" id="selClienteCargo" required style="width: 100%; height: 44px;">
                    <option value="">-- Seleccione Cliente --</option>
                    @foreach($clientes as $cli)
                        <option value="{{ $cli->id_cliente }}"
                                data-dias="{{ (int)($cli->dias_credito ?? 0) }}"
                                data-limite="{{ number_format((float)($cli->limite_credito ?? 0), 2, '.', '') }}"
                                {{ (int)old('id_cliente', $clientePreseleccionado) === (int)$cli->id_cliente ? 'selected' : '' }}>
                            {{ $cli->codigo }} — {{ $cli->nombre }} (Plazo: {{ (int)$cli->dias_credito }}d | Límite: ${{ number_format((float)$cli->limite_credito, 2) }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div style="flex: 1; min-width: 200px;">
                <label style="display: block; margin-bottom: 6px;">Vendedor Asignado</label>
                <select name="id_vendedor" style="width: 100%; height: 44px; padding: 6px 10px; background: #111; color: #fff; border: 1px solid #444; border-radius: 4px;">
                    <option value="">-- General / Sin asignar --</option>
                    @foreach($vendedores as $v)
                        <option value="{{ $v->id_usuario }}" {{ (string)old('id_vendedor') === (string)$v->id_usuario ? 'selected' : '' }}>
                            {{ trim($v->nombre . ' ' . $v->apellidos) }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <div style="display: flex; gap: 20px; flex-wrap: wrap; margin-bottom: 18px;">
            <div style="flex: 1; min-width: 200px;">
                <label style="display: block; margin-bottom: 6px;">Origen del Registro *</label>
                <select name="origen" id="selOrigen" style="width: 100%; height: 44px; padding: 6px 10px; background: #111; color: #fff; border: 1px solid #444; border-radius: 4px;">
                    <option value="SALDO_INICIAL" {{ old('origen', 'SALDO_INICIAL') === 'SALDO_INICIAL' ? 'selected' : '' }}>Saldo Inicial (Cartera Histórica)</option>
                    <option value="MANUAL" {{ old('origen') === 'MANUAL' ? 'selected' : '' }}>Cargo Manual / Nota de Débito Interna</option>
                </select>
            </div>

            <div style="flex: 1; min-width: 200px;">
                <label style="display: block; margin-bottom: 6px;">Tipo de Documento *</label>
                <select name="tipo_dte" style="width: 100%; height: 44px; padding: 6px 10px; background: #111; color: #fff; border: 1px solid #444; border-radius: 4px;">
                    <option value="03" {{ old('tipo_dte', '03') === '03' ? 'selected' : '' }}>03 - Crédito Fiscal (CCF)</option>
                    <option value="01" {{ old('tipo_dte') === '01' ? 'selected' : '' }}>01 - Factura Consumidor Final (FE)</option>
                    <option value="11" {{ old('tipo_dte') === '11' ? 'selected' : '' }}>11 - Factura de Exportación (FEX)</option>
                    <option value="06" {{ old('tipo_dte') === '06' ? 'selected' : '' }}>06 - Nota de Débito (ND)</option>
                    <option value="INI" {{ old('tipo_dte') === 'INI' ? 'selected' : '' }}>INI - Saldo Inicial Consolidado</option>
                </select>
            </div>

            <div style="flex: 1; min-width: 180px;">
                <label style="display: block; margin-bottom: 6px;">N° Documento / Factura *</label>
                <input type="text" name="numero_documento" value="{{ old('numero_documento', $documentoSugerido) }}" required
                       placeholder="Ej. CCF 12450 o INI-00001"
                       style="width: 100%; padding: 10px; background: #111; color: #fff; border: 1px solid #444; border-radius: 4px; font-weight: 700;">
            </div>

            <div style="flex: 1; min-width: 200px;">
                <label style="display: block; margin-bottom: 6px;">N° Control DTE (Opcional)</label>
                <input type="text" name="dte_numero_control" value="{{ old('dte_numero_control') }}"
                       placeholder="DTE-03-..."
                       style="width: 100%; padding: 10px; background: #111; color: #fff; border: 1px solid #444; border-radius: 4px;">
            </div>
        </div>

        <h5 style="border-bottom: 1px solid #334155; padding-bottom: 8px;">
            2. Fechas, Plazo y Montos ($)
        </h5>

        <div style="display: flex; gap: 20px; flex-wrap: wrap; margin-bottom: 18px;">
            <div style="flex: 1; min-width: 160px;">
                <label style="display: block; margin-bottom: 6px;">Fecha de Emisión *</label>
                <input type="date" name="fecha_emision" id="inFechaEmision" value="{{ old('fecha_emision', now()->toDateString()) }}" required
                       style="width: 100%; padding: 10px; background: #111; color: #fff; border: 1px solid #444; border-radius: 4px;">
            </div>

            <div style="flex: 1; min-width: 140px;">
                <label style="display: block; margin-bottom: 6px;">Días de Crédito</label>
                <input type="number" name="dias_credito" id="inDiasCredito" min="0" value="{{ old('dias_credito', 30) }}"
                       style="width: 100%; padding: 10px; background: #111; color: #fff; border: 1px solid #444; border-radius: 4px;">
            </div>

            <div style="flex: 1; min-width: 160px;">
                <label style="display: block; margin-bottom: 6px;">Fecha de Vencimiento *</label>
                <input type="date" name="fecha_vencimiento" id="inFechaVencimiento" value="{{ old('fecha_vencimiento', now()->addDays(30)->toDateString()) }}" required
                       style="width: 100%; padding: 10px; background: #111; color: #fff; border: 1px solid #444; border-radius: 4px;">
            </div>
        </div>

        <div style="display: flex; gap: 20px; flex-wrap: wrap; margin-bottom: 18px;">
            <div style="flex: 1; min-width: 220px;">
                <label style="display: block; margin-bottom: 6px;">Monto Original Facturado ($) *</label>
                <input type="number" step="0.01" min="0.01" name="monto_original" id="inMontoOriginal" value="{{ old('monto_original') }}" required
                       placeholder="0.00"
                       style="width: 100%; padding: 10px; background: #111; color: #38bdf8; border: 1px solid #3b82f6; border-radius: 4px; font-size: 16px; font-weight: 700;">
            </div>

            <div style="flex: 1; min-width: 220px;">
                <label style="display: block; margin-bottom: 6px;">Saldo Pendiente Actual ($) *</label>
                <input type="number" step="0.01" min="0.01" name="saldo_pendiente" id="inSaldoPendiente" value="{{ old('saldo_pendiente') }}" required
                       placeholder="Igual al original si no tuvo abonos previos"
                       style="width: 100%; padding: 10px; background: #111; color: #4ade80; border: 1px solid #22c55e; border-radius: 4px; font-size: 16px; font-weight: 700;">
            </div>
        </div>

        <div style="margin-bottom: 24px;">
            <label style="display: block; margin-bottom: 6px;">Observaciones / Concepto</label>
            <textarea name="observaciones" rows="2" placeholder="Detalle opcional del saldo histórico o referencia física..."
                      style="width: 100%; padding: 10px; background: #111; color: #fff; border: 1px solid #444; border-radius: 4px;">{{ old('observaciones') }}</textarea>
        </div>

        <div style="text-align: center; padding-top: 12px; border-top: 1px solid #334155;">
            <button type="submit" class="btn-primary" style="padding: 12px 32px; font-size: 15px; background: #059669;">
                <i class="fa-solid fa-save"></i> Guardar Documento en Cartera
            </button>
        </div>
    </form>
</div>

<script>
function recalcularVencimiento() {
    const fEmi = document.getElementById('inFechaEmision').value;
    const dias = parseInt(document.getElementById('inDiasCredito').value || '0', 10);
    if (!fEmi) return;
    const partes = fEmi.split('-');
    const dt = new Date(parseInt(partes[0]), parseInt(partes[1]) - 1, parseInt(partes[2]));
    dt.setDate(dt.getDate() + (isNaN(dias) ? 0 : dias));
    const y = dt.getFullYear();
    const m = String(dt.getMonth() + 1).padStart(2, '0');
    const d = String(dt.getDate()).padStart(2, '0');
    document.getElementById('inFechaVencimiento').value = `${y}-${m}-${d}`;
}

$(document).ready(function() {
    $('#selClienteCargo').select2({
        placeholder: '-- Buscar cliente por código o nombre --',
        width: '100%'
    });

    $('#selClienteCargo').on('change', function() {
        const opt = $(this).find('option:selected');
        const dias = opt.data('dias');
        if (dias !== undefined) {
            document.getElementById('inDiasCredito').value = dias;
            recalcularVencimiento();
        }
    });

    document.getElementById('inFechaEmision').addEventListener('change', recalcularVencimiento);
    document.getElementById('inDiasCredito').addEventListener('input', recalcularVencimiento);

    let saldoEditadoManualmente = false;
    const inOrig = document.getElementById('inMontoOriginal');
    const inSaldo = document.getElementById('inSaldoPendiente');

    inSaldo.addEventListener('input', function() {
        saldoEditadoManualmente = true;
    });

    inOrig.addEventListener('input', function() {
        if (!saldoEditadoManualmente || inSaldo.value === '') {
            inSaldo.value = inOrig.value;
        }
    });
});
</script>
@endsection
