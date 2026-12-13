@extends('layouts.app')

@section('content')
<div class="form-container" style="max-width: 960px !important;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 18px;">
        <h2 class="form-title" style="margin: 0;">
            <i class="fa-solid fa-file-circle-plus"></i> Registrar Factura por Pagar / Gasto / Saldo Inicial
        </h2>
        <a href="{{ route('cxp.index') }}" class="btn-secondary" style="text-decoration: none; padding: 8px 16px;">
            <i class="fa-solid fa-arrow-left"></i> Volver a CxP
        </a>
    </div>

    @if($errors->any())
        <div style="background: #7f1d1d; color: #fecaca; padding: 12px 16px; border-radius: 8px; margin-bottom: 16px;">
            <ul style="margin: 0; padding-left: 18px;">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif
    @if(session('error'))
        <div style="background: #7f1d1d; color: #fecaca; padding: 12px 16px; border-radius: 8px; margin-bottom: 16px; font-weight: 700;">
            {{ session('error') }}
        </div>
    @endif

    <form method="POST" action="{{ route('cxp.cargos.store') }}">
        @csrf
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px; margin-bottom: 16px;">
            <div style="grid-column: span 2;">
                <label style="display: block; margin-bottom: 6px;">Proveedor *</label>
                <select name="id_proveedor" required style="width: 100%; height: 42px; padding: 6px 10px; background: #111; color: #fff; border: 1px solid #444; border-radius: 4px;">
                    <option value="">-- Seleccione Proveedor --</option>
                    @foreach($proveedores as $p)
                        <option value="{{ $p->id_proveedor }}" {{ (int)old('id_proveedor', $proveedorPreseleccionado) === (int)$p->id_proveedor ? 'selected' : '' }}>
                            {{ $p->nombre }} {{ $p->origen ? "({$p->origen})" : '' }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label style="display: block; margin-bottom: 6px;">Origen *</label>
                <select name="origen" required style="width: 100%; height: 42px; padding: 6px 10px; background: #111; color: #fff; border: 1px solid #444; border-radius: 4px;">
                    <option value="GASTO" {{ old('origen', 'GASTO') === 'GASTO' ? 'selected' : '' }}>Factura de Gasto / Servicio</option>
                    <option value="COMPRA" {{ old('origen') === 'COMPRA' ? 'selected' : '' }}>Compra de Inventario / Acero</option>
                    <option value="SALDO_INICIAL" {{ old('origen') === 'SALDO_INICIAL' ? 'selected' : '' }}>Saldo Inicial Histórico</option>
                </select>
            </div>

            <div>
                <label style="display: block; margin-bottom: 6px;">Tipo Documento *</label>
                <select name="tipo_documento" required style="width: 100%; height: 42px; padding: 6px 10px; background: #111; color: #fff; border: 1px solid #444; border-radius: 4px;">
                    @foreach($tiposDoc as $k => $lbl)
                        <option value="{{ $k }}" {{ old('tipo_documento', 'CCF') === $k ? 'selected' : '' }}>{{ $k }} — {{ $lbl }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label style="display: block; margin-bottom: 6px;">N° Factura / Documento *</label>
                <input type="text" name="numero_documento" value="{{ old('numero_documento') }}" required placeholder="Ej. CCF-98541"
                       style="width: 100%; padding: 10px; background: #111; color: #fff; border: 1px solid #444; border-radius: 4px; font-weight: 700;">
            </div>

            <div>
                <label style="display: block; margin-bottom: 6px;">Categoría de Gasto</label>
                <select name="categoria_gasto" style="width: 100%; height: 42px; padding: 6px 10px; background: #111; color: #fff; border: 1px solid #444; border-radius: 4px;">
                    @foreach($categorias as $cat)
                        <option value="{{ $cat }}" {{ old('categoria_gasto') === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label style="display: block; margin-bottom: 6px;">Fecha de Emisión *</label>
                <input type="date" name="fecha_emision" id="cxpFechaEmi" value="{{ old('fecha_emision', now()->toDateString()) }}" required onchange="recalcVencCxp()"
                       style="width: 100%; padding: 10px; background: #111; color: #fff; border: 1px solid #444; border-radius: 4px;">
            </div>

            <div>
                <label style="display: block; margin-bottom: 6px;">Días de Crédito</label>
                <input type="number" min="0" name="dias_credito" id="cxpDiasCred" value="{{ old('dias_credito', 30) }}" oninput="recalcVencCxp()"
                       style="width: 100%; padding: 10px; background: #111; color: #fff; border: 1px solid #444; border-radius: 4px;">
            </div>

            <div>
                <label style="display: block; margin-bottom: 6px;">Fecha de Vencimiento *</label>
                <input type="date" name="fecha_vencimiento" id="cxpFechaVenc" value="{{ old('fecha_vencimiento', now()->addDays(30)->toDateString()) }}" required
                       style="width: 100%; padding: 10px; background: #111; color: #fff; border: 1px solid #444; border-radius: 4px;">
            </div>

            <div>
                <label style="display: block; margin-bottom: 6px;">Monto Original ($) *</label>
                <input type="number" step="0.01" min="0.01" name="monto_original" id="cxpOrig" value="{{ old('monto_original') }}" required placeholder="0.00"
                       oninput="if(!document.getElementById('cxpSaldo').dataset.edit) document.getElementById('cxpSaldo').value = this.value;"
                       style="width: 100%; padding: 10px; background: #111; color: #38bdf8; border: 1px solid #3b82f6; border-radius: 4px; font-size: 16px; font-weight: 700;">
            </div>

            <div>
                <label style="display: block; margin-bottom: 6px;">Saldo Pendiente Actual ($) *</label>
                <input type="number" step="0.01" min="0.01" name="saldo_pendiente" id="cxpSaldo" value="{{ old('saldo_pendiente') }}" required placeholder="0.00"
                       oninput="this.dataset.edit='1';"
                       style="width: 100%; padding: 10px; background: #111; color: #fbbf24; border: 1px solid #f59e0b; border-radius: 4px; font-size: 16px; font-weight: 700;">
            </div>
        </div>

        <div style="margin-bottom: 20px;">
            <label style="display: block; margin-bottom: 6px;">Observaciones / Concepto</label>
            <textarea name="observaciones" rows="2" placeholder="Detalle del servicio, compra o referencia..."
                      style="width: 100%; padding: 10px; background: #111; color: #fff; border: 1px solid #444; border-radius: 4px;">{{ old('observaciones') }}</textarea>
        </div>

        <div style="text-align: center; padding-top: 12px; border-top: 1px solid #334155;">
            <button type="submit" class="btn-primary" style="background: #2563eb; padding: 12px 32px; font-size: 15px; font-weight: 700;">
                <i class="fa-solid fa-save"></i> Guardar Documento por Pagar
            </button>
        </div>
    </form>
</div>

<script>
function recalcVencCxp() {
    const f = document.getElementById('cxpFechaEmi').value;
    const d = parseInt(document.getElementById('cxpDiasCred').value || '0', 10);
    if (!f) return;
    const p = f.split('-');
    const dt = new Date(parseInt(p[0]), parseInt(p[1]) - 1, parseInt(p[2]));
    dt.setDate(dt.getDate() + (isNaN(d) ? 0 : d));
    document.getElementById('cxpFechaVenc').value = dt.getFullYear() + '-' + String(dt.getMonth()+1).padStart(2,'0') + '-' + String(dt.getDate()).padStart(2,'0');
}
</script>
@endsection
