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
#tablaFacturasCobro {
    width: 100%;
    border-collapse: collapse;
    background: #1f2a3a;
    border-radius: 8px;
    overflow: hidden;
}
#tablaFacturasCobro thead th {
    background: #0f172a;
    color: #e2e8f0;
    padding: 10px;
    font-size: 12.5px;
    text-align: left;
}
#tablaFacturasCobro tbody tr {
    background-color: #1e293b !important;
}
#tablaFacturasCobro tbody tr:nth-child(even) {
    background-color: #243447 !important;
}
#tablaFacturasCobro tbody tr:hover {
    background-color: #2d3f59 !important;
}
#tablaFacturasCobro tbody td {
    padding: 9px 10px;
    border: 1px solid #334155 !important;
    color: #f8fafc !important;
    font-size: 13px;
}
#tablaFacturasCobro tbody tr.fila-seleccionada,
#tablaFacturasCobro tbody tr.fila-seleccionada:nth-child(even) {
    background-color: #1e3a8a !important;
}
</style>

@section('content')
<div class="form-container" style="max-width: 1180px !important;">

    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; margin-bottom: 16px;">
        <h2 class="form-title" style="margin: 0;">
            <i class="fa-solid fa-cash-register"></i> Registrar Cobro / Emitir Recibo de Caja
        </h2>
        <div style="display: flex; gap: 8px;">
            <a href="{{ route('cxc.pagos.index') }}" class="btn-secondary" style="text-decoration: none; padding: 8px 14px;">
                <i class="fa-solid fa-receipt"></i> Historial Recibos
            </a>
            <a href="{{ route('cxc.index') }}" class="btn-secondary" style="text-decoration: none; padding: 8px 14px;">
                <i class="fa-solid fa-arrow-left"></i> Cartera
            </a>
        </div>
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
            <i class="fa-solid fa-triangle-exclamation"></i> {{ session('error') }}
        </div>
    @endif

    <form method="POST" action="{{ route('cxc.pagos.store') }}" id="formRegistrarPago">
        @csrf

        {{-- 1. SELECCIÓN DE CLIENTE Y DATOS DEL RECIBO --}}
        <h5 style="border-bottom: 1px solid #334155; padding-bottom: 8px;">
            1. Datos del Cliente y Medio de Pago
        </h5>

        <div style="display: flex; gap: 18px; flex-wrap: wrap; margin-bottom: 16px;">
            <div style="flex: 2.2; min-width: 280px;">
                <label style="display: block; margin-bottom: 6px;">Cliente a Cobrar *</label>
                <select name="id_cliente" id="selClienteCobro" required style="width: 100%;">
                    <option value="">-- Buscar cliente por nombre --</option>
                    @foreach($clientes as $cli)
                        <option value="{{ $cli->id_cliente }}"
                                {{ (int)old('id_cliente', $idClientePreseleccionado) === (int)$cli->id_cliente ? 'selected' : '' }}>
                            {{ $cli->nombre }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div style="flex: 0.9; min-width: 150px;">
                <label style="display: block; margin-bottom: 6px;">N° Recibo</label>
                <input type="text" name="numero_recibo" value="{{ old('numero_recibo', $reciboSugerido) }}" readonly
                       style="width: 100%; padding: 10px; background: #334155; color: #38bdf8; border: 1px solid #475569; border-radius: 4px; font-weight: 800;">
            </div>

            <div style="flex: 1; min-width: 155px;">
                <label style="display: block; margin-bottom: 6px;">Fecha de Pago *</label>
                <input type="date" name="fecha_pago" value="{{ old('fecha_pago', now()->toDateString()) }}" required
                       style="width: 100%; padding: 10px; background: #111; color: #fff; border: 1px solid #444; border-radius: 4px;">
            </div>
        </div>

        {{-- BANNER DINÁMICO DE ESTADO DE CRÉDITO DEL CLIENTE --}}
        <div id="bannerCreditoCliente" style="display: none; padding: 12px 16px; border-radius: 8px; margin-bottom: 16px; font-size: 13px;"></div>

        <div style="display: flex; gap: 18px; flex-wrap: wrap; margin-bottom: 18px;">
            <div style="flex: 1.1; min-width: 210px;">
                <label style="display: block; margin-bottom: 6px;">Forma de Pago *</label>
                <select name="forma_pago" id="selFormaPagoCxc" onchange="sugerirCuentaPorFormaPago()"
                        style="width: 100%; height: 42px; padding: 6px 10px; background: #111; color: #fff; border: 1px solid #444; border-radius: 4px;">
                    @foreach($formasPago as $cod => $txt)
                        <option value="{{ $cod }}" {{ old('forma_pago', '05') === (string)$cod ? 'selected' : '' }}>
                            {{ $cod }} — {{ $txt }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div style="flex: 1.4; min-width: 240px;">
                <label style="display: block; margin-bottom: 6px; color: #4ade80;">
                    <i class="fa-solid fa-building-columns"></i> Cuenta Bancaria / Caja Destino
                </label>
                <select name="id_cuenta_bancaria" id="selCuentaBancoCxc"
                        style="width: 100%; height: 42px; padding: 6px 10px; background: #111; color: #fff; border: 1px solid #10b981; border-radius: 4px;">
                    <option value="">-- Sin asignar a Bancos (solo CxC) --</option>
                    @foreach(($cuentasBancarias ?? collect()) as $ctaBco)
                        <option value="{{ $ctaBco->id_cuenta_bancaria }}"
                                data-tipo="{{ $ctaBco->tipo_cuenta }}"
                                data-defecto="{{ $ctaBco->es_caja_defecto ? '1' : '0' }}"
                                {{ (string)old('id_cuenta_bancaria') === (string)$ctaBco->id_cuenta_bancaria ? 'selected' : '' }}>
                            {{ $ctaBco->nombre_banco }} — {{ $ctaBco->numero_cuenta }} ({{ $ctaBco->tipo_texto }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div style="flex: 1; min-width: 180px;">
                <label style="display: block; margin-bottom: 6px;">N° Referencia / Cheque / Comprobante</label>
                <input type="text" name="referencia" value="{{ old('referencia') }}" placeholder="N° transferencia, cheque o retención"
                       style="width: 100%; padding: 10px; background: #111; color: #fff; border: 1px solid #444; border-radius: 4px;">
            </div>

            <div style="flex: 1.2; min-width: 210px;">
                <label style="display: block; margin-bottom: 6px;">Observaciones</label>
                <input type="text" name="observaciones" value="{{ old('observaciones') }}" placeholder="Concepto adicional del recibo..."
                       style="width: 100%; padding: 10px; background: #111; color: #fff; border: 1px solid #444; border-radius: 4px;">
            </div>
        </div>
        <script>
        function sugerirCuentaPorFormaPago() {
            const fp = document.getElementById('selFormaPagoCxc')?.value;
            const selCta = document.getElementById('selCuentaBancoCxc');
            if (!selCta) return;
            if (fp === '99') {
                selCta.value = '';
                return;
            }
            if (fp === '01') {
                for (const opt of selCta.options) {
                    if (opt.dataset.defecto === '1' || opt.dataset.tipo === 'CAJA_GENERAL') {
                        selCta.value = opt.value;
                        return;
                    }
                }
            }
        }
        </script>

        {{-- 2. BARRA DE DISTRIBUCIÓN AUTOMÁTICA (FIFO) Y TABLA DE FACTURAS --}}
        <h5 style="border-bottom: 1px solid #334155; padding-bottom: 8px;">
            2. Aplicación del Cobro a Facturas Pendientes
        </h5>

        <div style="background: #0f172a; border: 1px solid #334155; border-radius: 8px; padding: 12px 16px; margin-bottom: 14px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
            <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                <span style="color: #93c5fd; font-size: 13px; font-weight: 700;">
                    <i class="fa-solid fa-wand-magic-sparkles"></i> Distribución Rápida:
                </span>
                <input type="number" step="0.01" min="0" id="montoDistribuirFifo" placeholder="Monto recibido $"
                       style="width: 165px; padding: 8px 10px; background: #1e293b; color: #4ade80; border: 1px solid #3b82f6; border-radius: 6px; font-weight: 700;">
                <button type="button" onclick="distribuirFifo()" class="btn-primary" style="background: #2563eb; padding: 8px 14px; font-size: 12.5px;">
                    Aplicar por Antigüedad (FIFO)
                </button>
                <button type="button" onclick="saldarTodas()" class="btn-primary" style="background: #0d9488; padding: 8px 12px; font-size: 12.5px;">
                    Saldar Todas
                </button>
                <button type="button" onclick="limpiarAplicaciones()" class="btn-secondary" style="padding: 8px 12px; font-size: 12.5px;">
                    Limpiar
                </button>
            </div>

            <div style="text-align: right;">
                <span style="color: #94a3b8; font-size: 12px; display: block;">TOTAL DEL RECIBO A EMITIR</span>
                <strong id="lblTotalRecibo" style="color: #4ade80; font-size: 22px;">$0.00</strong>
            </div>
        </div>

        <div style="overflow-x: auto; margin-bottom: 22px;">
            <table id="tablaFacturasCobro">
                <thead>
                    <tr>
                        <th>Documento</th>
                        <th>Emisión</th>
                        <th>Vencimiento</th>
                        <th style="text-align: center;">Mora</th>
                        <th style="text-align: right;">Original</th>
                        <th style="text-align: right;">Saldo Actual</th>
                        <th style="width: 185px;">Concepto Aplicación</th>
                        <th style="width: 210px; text-align: right;">Monto a Abonar ($)</th>
                        <th style="text-align: right;">Nuevo Saldo</th>
                    </tr>
                </thead>
                <tbody id="tbodyFacturasPendientes">
                    <tr>
                        <td colspan="9" style="text-align: center; padding: 24px; color: #94a3b8;">
                            Seleccione un cliente para cargar sus facturas pendientes de cobro.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div style="text-align: center; border-top: 1px solid #334155; padding-top: 16px;">
            <button type="submit" id="btnEmitirRecibo" class="btn-primary" style="background: #059669; padding: 13px 36px; font-size: 15.5px; font-weight: 700;">
                <i class="fa-solid fa-check-double"></i> Registrar Cobro y Generar Recibo
            </button>
        </div>
    </form>
</div>

<script>
const idCxcPreseleccionada = @json($idCxcPreseleccionada);
let facturasClienteActual = [];

function cargarFacturasCliente(idCliente) {
    const tbody = document.getElementById('tbodyFacturasPendientes');
    const banner = document.getElementById('bannerCreditoCliente');

    if (!idCliente) {
        tbody.innerHTML = '<tr><td colspan="9" style="text-align:center; padding:24px; color:#94a3b8;">Seleccione un cliente para cargar sus facturas pendientes de cobro.</td></tr>';
        banner.style.display = 'none';
        recalcularTotalRecibo();
        return;
    }

    tbody.innerHTML = '<tr><td colspan="9" style="text-align:center; padding:24px; color:#38bdf8;"><i class="fa-solid fa-spinner fa-spin"></i> Consultando cartera del cliente...</td></tr>';

    fetch(`/cxc/ajax/facturas-pendientes/${idCliente}`)
        .then(r => r.json())
        .then(res => {
            if (res.status !== 'success') {
                tbody.innerHTML = '<tr><td colspan="9" style="text-align:center; padding:20px; color:#f87171;">No se pudo cargar la cartera del cliente.</td></tr>';
                return;
            }

            const cred = res.credito;
            facturasClienteActual = res.facturas || [];

            // Mostrar resumen crediticio del cliente
            let bg = '#064e3b', border = '#10b981', txt = '#d1fae5';
            if (cred.nivel_alerta === 'CRITICO') {
                bg = '#7f1d1d'; border = '#ef4444'; txt = '#fee2e2';
            } else if (cred.nivel_alerta === 'ADVERTENCIA') {
                bg = '#78350f'; border = '#f59e0b'; txt = '#fef3c7';
            }
            const granContrib = cred.tipo_contribuyente === 'G'
                ? ' &nbsp;|&nbsp; <span style="background:#f59e0b; color:#111; padding:2px 7px; border-radius:4px; font-weight:800;">GRAN CONTRIBUYENTE (Sujeto Retención 1% IVA)</span>'
                : '';

            banner.style.display = 'block';
            banner.style.background = bg;
            banner.style.border = `1px solid ${border}`;
            banner.style.color = txt;
            banner.innerHTML = `
                <div style="display:flex; justify-content:space-between; flex-wrap:wrap; gap:8px;">
                    <div>
                        <strong><i class="fa-solid fa-Building-columns"></i> Saldo Total: $${Number(cred.saldo_total).toFixed(2)}</strong>
                        &nbsp;|&nbsp; Vencido: <strong>$${Number(cred.saldo_vencido).toFixed(2)}</strong>
                        &nbsp;|&nbsp; Límite: $${Number(cred.limite_credito).toFixed(2)} (${cred.dias_credito} días)
                        ${granContrib}
                    </div>
                    <div>${cred.mensaje_resumen}</div>
                </div>
            `;

            if (facturasClienteActual.length === 0) {
                tbody.innerHTML = '<tr><td colspan="9" style="text-align:center; padding:24px; color:#86efac;"><i class="fa-solid fa-circle-check"></i> Este cliente no tiene facturas pendientes de cobro.</td></tr>';
                recalcularTotalRecibo();
                return;
            }

            let html = '';
            facturasClienteActual.forEach((f, idx) => {
                const prefill = (idCxcPreseleccionada && parseInt(f.id_cxc) === parseInt(idCxcPreseleccionada))
                    ? Number(f.saldo_pendiente).toFixed(2)
                    : '';
                const moraBadge = f.vencida
                    ? `<span style="background:#991b1b; color:#fecaca; padding:2px 7px; border-radius:999px; font-size:11px; font-weight:700;">${f.dias_mora}d mora</span>`
                    : `<span style="background:#14532d; color:#bbf7d0; padding:2px 7px; border-radius:999px; font-size:11px;">Al día</span>`;
                const btnRet1 = f.retencion_sugerida > 0
                    ? `<button type="button" onclick="aplicarRetencionFila(${idx}, ${f.retencion_sugerida})" title="Aplicar 1% Retención IVA ($${Number(f.retencion_sugerida).toFixed(2)})" style="background:#b45309; color:#fff; border:none; padding:4px 7px; border-radius:4px; cursor:pointer; font-size:11px;">1%</button>`
                    : '';

                html += `
                    <tr id="filaCxc_${idx}" class="${prefill !== '' ? 'fila-seleccionada' : ''}">
                        <td>
                            <strong style="color:#93c5fd;">${f.numero_documento}</strong>
                            <div style="font-size:11px; color:#94a3b8;">${f.tipo_label}</div>
                            <input type="hidden" name="aplicaciones[${idx}][id_cxc]" value="${f.id_cxc}">
                        </td>
                        <td>${f.fecha_emision}</td>
                        <td>${f.fecha_vencimiento}</td>
                        <td style="text-align:center;">${moraBadge}</td>
                        <td style="text-align:right;">$${Number(f.monto_original).toFixed(2)}</td>
                        <td style="text-align:right; font-weight:700; color:#fbbf24;">$${Number(f.saldo_pendiente).toFixed(2)}</td>
                        <td>
                            <select name="aplicaciones[${idx}][tipo_aplicacion]" id="tipoAp_${idx}"
                                    style="width:100%; padding:6px; background:#0f172a; color:#fff; border:1px solid #475569; border-radius:4px; font-size:12px;">
                                <option value="ABONO">Abono a Factura</option>
                                <option value="RETENCION_1_IVA">Retención 1% IVA</option>
                                <option value="DESCUENTO">Descuento Pronto Pago</option>
                            </select>
                        </td>
                        <td style="text-align:right;">
                            <div style="display:flex; gap:5px; justify-content:flex-end; align-items:center;">
                                ${btnRet1}
                                <button type="button" onclick="saldarFila(${idx}, ${f.saldo_pendiente})"
                                        style="background:#2563eb; color:#fff; border:none; padding:4px 8px; border-radius:4px; cursor:pointer; font-size:11px;">
                                    Saldar
                                </button>
                                <input type="number" step="0.01" min="0" max="${f.saldo_pendiente}"
                                       name="aplicaciones[${idx}][monto_aplicado]"
                                       id="montoAp_${idx}"
                                       data-saldo="${f.saldo_pendiente}"
                                       data-idx="${idx}"
                                       value="${prefill}"
                                       placeholder="0.00"
                                       oninput="actualizarFila(${idx})"
                                       style="width:105px; padding:6px 8px; background:#0f172a; color:#4ade80; border:1px solid #3b82f6; border-radius:4px; text-align:right; font-weight:700;">
                            </div>
                        </td>
                        <td style="text-align:right; font-weight:700;" id="nuevoSaldo_${idx}">
                            $${(prefill !== '' ? 0 : Number(f.saldo_pendiente)).toFixed(2)}
                        </td>
                    </tr>
                `;
            });

            tbody.innerHTML = html;
            recalcularTotalRecibo();
        });
}

function actualizarFila(idx) {
    const inp = document.getElementById(`montoAp_${idx}`);
    if (!inp) return;
    const saldo = parseFloat(inp.dataset.saldo) || 0;
    let val = parseFloat(inp.value) || 0;
    if (val > saldo) {
        val = saldo;
        inp.value = saldo.toFixed(2);
    }
    if (val < 0) {
        val = 0;
        inp.value = '';
    }
    const nuevo = Math.max(0, saldo - val);
    document.getElementById(`nuevoSaldo_${idx}`).innerText = '$' + nuevo.toFixed(2);
    const tr = document.getElementById(`filaCxc_${idx}`);
    if (tr) {
        if (val > 0) tr.classList.add('fila-seleccionada');
        else tr.classList.remove('fila-seleccionada');
    }
    recalcularTotalRecibo();
}

function saldarFila(idx, saldo) {
    const inp = document.getElementById(`montoAp_${idx}`);
    if (!inp) return;
    inp.value = Number(saldo).toFixed(2);
    actualizarFila(idx);
}

function aplicarRetencionFila(idx, montoRet) {
    const inp = document.getElementById(`montoAp_${idx}`);
    const sel = document.getElementById(`tipoAp_${idx}`);
    if (!inp) return;
    const saldo = parseFloat(inp.dataset.saldo) || 0;
    inp.value = Math.min(saldo, Number(montoRet)).toFixed(2);
    if (sel) sel.value = 'RETENCION_1_IVA';
    actualizarFila(idx);
}

function distribuirFifo() {
    let restante = parseFloat(document.getElementById('montoDistribuirFifo').value) || 0;
    if (restante <= 0) {
        alert('Ingrese el monto total recibido para distribuirlo automáticamente entre las facturas más antiguas.');
        return;
    }
    facturasClienteActual.forEach((f, idx) => {
        const inp = document.getElementById(`montoAp_${idx}`);
        if (!inp) return;
        const saldo = parseFloat(f.saldo_pendiente) || 0;
        if (restante > 0.004) {
            const abono = Math.min(saldo, restante);
            inp.value = abono.toFixed(2);
            restante = Math.max(0, +(restante - abono).toFixed(2));
        } else {
            inp.value = '';
        }
        actualizarFila(idx);
    });
}

function saldarTodas() {
    facturasClienteActual.forEach((f, idx) => {
        saldarFila(idx, f.saldo_pendiente);
    });
}

function limpiarAplicaciones() {
    facturasClienteActual.forEach((f, idx) => {
        const inp = document.getElementById(`montoAp_${idx}`);
        if (inp) {
            inp.value = '';
            actualizarFila(idx);
        }
    });
}

function recalcularTotalRecibo() {
    let total = 0;
    document.querySelectorAll('input[id^="montoAp_"]').forEach(inp => {
        total += parseFloat(inp.value) || 0;
    });
    document.getElementById('lblTotalRecibo').innerText = '$' + total.toFixed(2);
}

$(document).ready(function() {
    $('#selClienteCobro').select2({
        placeholder: '-- Buscar cliente por nombre --',
        width: '100%'
    });

    $('#selClienteCobro').on('change', function() {
        cargarFacturasCliente(this.value);
    });

    const inicial = $('#selClienteCobro').val();
    if (inicial) {
        cargarFacturasCliente(inicial);
    }

    document.getElementById('formRegistrarPago').addEventListener('submit', function(e) {
        let total = 0;
        document.querySelectorAll('input[id^="montoAp_"]').forEach(inp => {
            total += parseFloat(inp.value) || 0;
        });
        if (total <= 0.004) {
            e.preventDefault();
            alert('Debe aplicar un monto mayor a $0.00 en al menos una factura pendiente.');
        }
    });
});
</script>
@endsection
