@extends('layouts.app')

@section('content')
<div class="form-container" style="max-width: 1180px !important;">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; margin-bottom: 18px;">
        <h2 class="form-title" style="margin: 0;">
            <i class="fa-solid fa-money-check-dollar"></i> Registrar Pago / Comprobante de Egreso a Proveedor
        </h2>
        <div style="display: flex; gap: 8px;">
            <a href="{{ route('cxp.pagos.index') }}" class="btn-secondary" style="text-decoration: none; padding: 8px 14px;">Historial Egresos</a>
            <a href="{{ route('cxp.index') }}" class="btn-secondary" style="text-decoration: none; padding: 8px 14px;">Volver a CxP</a>
        </div>
    </div>

    @if(session('error'))
        <div style="background: #7f1d1d; color: #fecaca; padding: 12px 16px; border-radius: 8px; margin-bottom: 16px; font-weight: 700;">
            <i class="fa-solid fa-triangle-exclamation"></i> {{ session('error') }}
        </div>
    @endif

    <form method="POST" action="{{ route('cxp.pagos.store') }}">
        @csrf

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 14px; margin-bottom: 16px;">
            <div style="grid-column: span 2;">
                <label style="display: block; margin-bottom: 6px;">Proveedor *</label>
                <select name="id_proveedor" id="selProveedorPago" required onchange="cargarFacturasProveedor(this.value)"
                        style="width: 100%; height: 42px; padding: 6px 10px; background: #111; color: #fff; border: 1px solid #444; border-radius: 4px;">
                    <option value="">-- Seleccione Proveedor --</option>
                    @foreach($proveedores as $p)
                        <option value="{{ $p->id_proveedor }}" {{ (int)old('id_proveedor', $idProveedorPreseleccionado) === (int)$p->id_proveedor ? 'selected' : '' }}>
                            {{ $p->nombre }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label style="display: block; margin-bottom: 6px;">N° Egreso</label>
                <input type="text" name="numero_egreso" value="{{ old('numero_egreso', $egresoSugerido) }}" required
                       style="width: 100%; padding: 10px; background: #111; color: #38bdf8; border: 1px solid #444; border-radius: 4px; font-weight: 800;">
            </div>

            <div>
                <label style="display: block; margin-bottom: 6px;">Fecha de Pago *</label>
                <input type="date" name="fecha_pago" value="{{ old('fecha_pago', now()->toDateString()) }}" required
                       style="width: 100%; padding: 10px; background: #111; color: #fff; border: 1px solid #444; border-radius: 4px;">
            </div>

            <div>
                <label style="display: block; margin-bottom: 6px;">Forma de Pago *</label>
                <select name="forma_pago" id="selFormaPagoCxp" required
                        style="width: 100%; height: 42px; padding: 6px 10px; background: #111; color: #fff; border: 1px solid #444; border-radius: 4px;">
                    @foreach($formasPago as $k => $lbl)
                        <option value="{{ $k }}" {{ old('forma_pago', 'TRANSFERENCIA') === $k ? 'selected' : '' }}>{{ $lbl }}</option>
                    @endforeach
                </select>
            </div>

            <div style="grid-column: span 2;">
                <label style="display: block; margin-bottom: 6px; color: #4ade80;">
                    <i class="fa-solid fa-building-columns"></i> Cuenta Bancaria / Caja Origen (Descuenta saldo automáticamente)
                </label>
                <select name="id_cuenta_bancaria"
                        style="width: 100%; height: 42px; padding: 6px 10px; background: #111; color: #fff; border: 1px solid #10b981; border-radius: 4px;">
                    <option value="">-- Sin descontar de Bancos (solo CxP) --</option>
                    @foreach($cuentasBancarias as $cta)
                        <option value="{{ $cta->id_cuenta_bancaria }}">
                            {{ $cta->nombre_banco }} — {{ $cta->numero_cuenta }} (Saldo: ${{ number_format($cta->saldo_actual, 2) }}{{ $cta->chequeraActiva ? ' | Ch. sig: #' . $cta->chequeraActiva->correlativo_actual : '' }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label style="display: block; margin-bottom: 6px;">N° Cheque / Referencia Transferencia</label>
                <input type="text" name="numero_cheque_ref" value="{{ old('numero_cheque_ref') }}" placeholder="Vacío = correlativo chequera"
                       style="width: 100%; padding: 10px; background: #111; color: #fff; border: 1px solid #444; border-radius: 4px;">
            </div>
        </div>

        <div style="margin-bottom: 16px;">
            <label style="display: block; margin-bottom: 6px;">Observaciones</label>
            <input type="text" name="observaciones" value="{{ old('observaciones') }}" placeholder="Concepto adicional del pago..."
                   style="width: 100%; padding: 10px; background: #111; color: #fff; border: 1px solid #444; border-radius: 4px;">
        </div>

        {{-- BARRA DISTRIBUCIÓN FIFO --}}
        <div style="background: #0f172a; border: 1px solid #334155; border-radius: 8px; padding: 12px 16px; margin-bottom: 14px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
            <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                <input type="number" step="0.01" min="0" id="inMontoFifoCxp" placeholder="Monto a pagar $"
                       style="width: 155px; padding: 8px; background: #1e293b; color: #4ade80; border: 1px solid #3b82f6; border-radius: 6px; font-weight: 700;">
                <button type="button" onclick="aplicarFifoCxp()" class="btn-primary" style="background: #2563eb; padding: 8px 12px; font-size: 12px;">Aplicar FIFO</button>
                <button type="button" onclick="saldarTodasCxp()" class="btn-primary" style="background: #0d9488; padding: 8px 12px; font-size: 12px;">Saldar Todas</button>
                <button type="button" onclick="limpiarCxp()" class="btn-secondary" style="padding: 8px 12px; font-size: 12px;">Limpiar</button>
            </div>
            <div style="text-align: right;">
                <span style="color: #94a3b8; font-size: 11px; display: block;">TOTAL EGRESO A APLICAR</span>
                <strong id="lblTotalEgresoCxp" style="color: #fbbf24; font-size: 22px;">$0.00</strong>
            </div>
        </div>

        {{-- TABLA FACTURAS PENDIENTES DEL PROVEEDOR --}}
        <div class="erp-table-container" style="overflow-x: auto; margin-bottom: 20px;">
            <table class="erp-table" style="width: 100%;">
                <thead>
                    <tr>
                        <th>Documento</th>
                        <th>Categoría</th>
                        <th>Vencimiento</th>
                        <th style="text-align: center;">Plazo</th>
                        <th style="text-align: right;">Saldo Actual</th>
                        <th style="width: 220px;">Concepto Aplicación</th>
                        <th style="width: 185px; text-align: right;">Monto a Aplicar ($)</th>
                    </tr>
                </thead>
                <tbody id="tbodyCxpPendientes">
                    <tr>
                        <td colspan="7" style="text-align: center; padding: 24px; color: #94a3b8;">
                            Seleccione un proveedor para cargar sus facturas pendientes de pago.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div style="text-align: center; padding-top: 12px; border-top: 1px solid #334155;">
            <button type="submit" class="btn-primary" style="background: #dc2626; padding: 12px 34px; font-size: 15px; font-weight: 800;">
                <i class="fa-solid fa-check-double"></i> Registrar Pago y Generar Comprobante
            </button>
        </div>
    </form>
</div>

<script>
const idCxpPre = @json($idCxpPreseleccionada);
let facturasProv = [];

function cargarFacturasProveedor(idProv) {
    const tbody = document.getElementById('tbodyCxpPendientes');
    if (!idProv) {
        tbody.innerHTML = '<tr><td colspan="7" style="text-align:center; padding:24px; color:#94a3b8;">Seleccione un proveedor para cargar sus facturas pendientes de pago.</td></tr>';
        recalcTotalCxp();
        return;
    }

    tbody.innerHTML = '<tr><td colspan="7" style="text-align:center; padding:20px; color:#38bdf8;">Cargando facturas pendientes...</td></tr>';
    fetch(`/cxp/ajax/facturas-pendientes/${idProv}`)
        .then(r => r.json())
        .then(res => {
            facturasProv = res.facturas || [];
            if (facturasProv.length === 0) {
                tbody.innerHTML = '<tr><td colspan="7" style="text-align:center; padding:22px; color:#4ade80;">Este proveedor no tiene facturas pendientes de pago.</td></tr>';
                recalcTotalCxp();
                return;
            }
            let html = '';
            facturasProv.forEach((f, idx) => {
                const pre = (idCxpPre && parseInt(f.id_cxp) === parseInt(idCxpPre)) ? Number(f.saldo_pendiente).toFixed(2) : '';
                const badge = f.vencida
                    ? `<span style="background:#7f1d1d; color:#fecaca; padding:2px 7px; border-radius:999px; font-size:11px; font-weight:700;">${f.dias_mora}d vencida</span>`
                    : `<span style="background:#14532d; color:#4ade80; padding:2px 7px; border-radius:999px; font-size:11px;">Vigente</span>`;
                html += `
                    <tr>
                        <td>
                            <strong style="color:#38bdf8;">${f.numero_documento}</strong>
                            <div style="font-size:11px; color:#94a3b8;">${f.tipo_label}</div>
                            <input type="hidden" name="aplicaciones[${idx}][id_cxp]" value="${f.id_cxp}">
                        </td>
                        <td style="color:#cbd5e1; font-size:12px;">${f.categoria_gasto || '---'}</td>
                        <td style="color:#fbbf24; font-weight:700;">${f.fecha_vencimiento}</td>
                        <td style="text-align:center;">${badge}</td>
                        <td style="text-align:right; font-weight:800; color:#ffffff;">$${Number(f.saldo_pendiente).toFixed(2)}</td>
                        <td>
                            <select name="aplicaciones[${idx}][tipo_aplicacion]" style="width:100%; padding:6px; background:#0f172a; color:#fff; border:1px solid #475569; border-radius:4px; font-size:12px;">
                                <option value="ABONO">Pago / Abono (Banco/Caja)</option>
                                <option value="RETENCION_RENTA_10">Retención Renta 10%</option>
                                <option value="RETENCION_IVA_1">Retención 1% IVA</option>
                                <option value="DESCUENTO">Descuento Pronto Pago</option>
                            </select>
                        </td>
                        <td style="text-align:right;">
                            <div style="display:flex; gap:5px; justify-content:flex-end; align-items:center;">
                                <button type="button" onclick="saldarFilaCxp(${idx}, ${f.saldo_pendiente})" style="background:#2563eb; color:#fff; border:none; padding:4px 7px; border-radius:4px; font-size:11px; cursor:pointer;">Saldar</button>
                                <input type="number" step="0.01" min="0" max="${f.saldo_pendiente}"
                                       name="aplicaciones[${idx}][monto_aplicado]" id="mCxp_${idx}"
                                       data-saldo="${f.saldo_pendiente}" value="${pre}" placeholder="0.00"
                                       oninput="recalcTotalCxp()"
                                       style="width:105px; padding:6px 8px; background:#0f172a; color:#4ade80; border:1px solid #3b82f6; border-radius:4px; text-align:right; font-weight:700;">
                            </div>
                        </td>
                    </tr>
                `;
            });
            tbody.innerHTML = html;
            recalcTotalCxp();
        });
}

function saldarFilaCxp(idx, saldo) {
    document.getElementById(`mCxp_${idx}`).value = Number(saldo).toFixed(2);
    recalcTotalCxp();
}
function saldarTodasCxp() {
    facturasProv.forEach((f, idx) => { document.getElementById(`mCxp_${idx}`).value = Number(f.saldo_pendiente).toFixed(2); });
    recalcTotalCxp();
}
function limpiarCxp() {
    facturasProv.forEach((f, idx) => { document.getElementById(`mCxp_${idx}`).value = ''; });
    recalcTotalCxp();
}
function aplicarFifoCxp() {
    let rem = parseFloat(document.getElementById('inMontoFifoCxp').value || '0') || 0;
    facturasProv.forEach((f, idx) => {
        const s = Number(f.saldo_pendiente);
        const ap = Math.min(rem, s);
        document.getElementById(`mCxp_${idx}`).value = ap > 0 ? ap.toFixed(2) : '';
        rem = Math.max(0, rem - ap);
    });
    recalcTotalCxp();
}
function recalcTotalCxp() {
    let t = 0;
    facturasProv.forEach((f, idx) => {
        const inp = document.getElementById(`mCxp_${idx}`);
        if (inp) t += parseFloat(inp.value || '0') || 0;
    });
    document.getElementById('lblTotalEgresoCxp').textContent = '$' + t.toFixed(2);
}

document.addEventListener('DOMContentLoaded', function() {
    const sel = document.getElementById('selProveedorPago');
    if (sel && sel.value) cargarFacturasProveedor(sel.value);
});
</script>
@endsection
