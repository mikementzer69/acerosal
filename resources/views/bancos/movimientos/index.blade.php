@extends('layouts.app')

@section('content')
<style>
    .bco-modal-backdrop {
        display: none;
        position: fixed;
        inset: 0;
        background: rgba(2, 6, 23, 0.78);
        z-index: 100000;
        align-items: center;
        justify-content: center;
        padding: 16px;
    }
    .bco-modal-box {
        background: #1e293b;
        border: 1px solid #475569;
        border-radius: 12px;
        width: 100%;
        max-width: 580px;
        padding: 22px 24px;
        color: #f8fafc;
        max-height: 92vh;
        overflow-y: auto;
    }
    .bco-modal-box label {
        color: #e2e8f0 !important;
        font-size: 12px !important;
        font-weight: 700 !important;
        display: block;
        margin-bottom: 4px;
    }
    .bco-input {
        width: 100%;
        padding: 9px 11px;
        background: #0f172a;
        color: #ffffff;
        border: 1px solid #475569;
        border-radius: 6px;
        font-size: 13.5px;
    }
</style>

<div class="erp-section" style="max-width: 1440px;">

    {{-- ENCABEZADO --}}
    <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 12px; margin-bottom: 16px;">
        <div>
            <h2 class="erp-title" style="margin-bottom: 4px;">
                <i class="fa-solid fa-book-open" style="color: #2563eb;"></i> Libro Auxiliar de Bancos y Caja
            </h2>
            <div style="font-size: 13px; color: #475569;">
                @if($cuentaSeleccionada)
                    Cuenta filtrada: <strong>{{ $cuentaSeleccionada->nombre_banco }} ({{ $cuentaSeleccionada->numero_cuenta }})</strong>
                    · Saldo Actual: <strong style="color: #059669;">${{ number_format($cuentaSeleccionada->saldo_actual, 2) }}</strong>
                @else
                    Todos los ingresos, egresos, cobros CxC, cheques, traspasos y remesas.
                @endif
            </div>
        </div>

        <div style="display: flex; gap: 8px; flex-wrap: wrap;">
            <button type="button" onclick="abrirModalMovimiento('INGRESO')" class="btn-primary" style="background: #059669; border: none; cursor: pointer;">
                <i class="fa-solid fa-arrow-down"></i> + Ingreso / Depósito
            </button>
            <button type="button" onclick="abrirModalMovimiento('EGRESO')" class="btn-primary" style="background: #dc2626; border: none; cursor: pointer;">
                <i class="fa-solid fa-arrow-up"></i> - Egreso / Cheque / Comisión
            </button>
            <button type="button" onclick="document.getElementById('modalTraspaso').style.display='flex'" class="btn-primary" style="background: #7c3aed; border: none; cursor: pointer;">
                <i class="fa-solid fa-right-left"></i> Traspaso entre Cuentas
            </button>
            <a href="{{ route('bancos.movimientos.pdf', request()->query()) }}" class="btn-primary" style="background: #dc2626; text-decoration: none;">
                <i class="fa-solid fa-file-pdf"></i> PDF
            </a>
            <a href="{{ route('bancos.movimientos.excel', request()->query()) }}" class="btn-primary" style="background: #15803d; text-decoration: none;">
                <i class="fa-solid fa-file-excel"></i> Excel
            </a>
            <a href="{{ route('bancos.index') }}" class="btn-secondary" style="text-decoration: none;">
                <i class="fa-solid fa-building-columns"></i> Cuentas
            </a>
        </div>
    </div>

    {{-- ALERTAS --}}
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

    {{-- RESUMEN DEL FILTRO ACTUAL --}}
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 12px; margin-bottom: 16px;">
        <div style="background: #ffffff; border: 1px solid #cbd5e1; border-left: 4px solid #16a34a; border-radius: 8px; padding: 12px 16px;">
            <div style="font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase;">Ingresos (Filtro)</div>
            <div style="font-size: 21px; font-weight: 800; color: #15803d;">+${{ number_format((float)($totales->ingresos ?? 0), 2) }}</div>
        </div>
        <div style="background: #ffffff; border: 1px solid #cbd5e1; border-left: 4px solid #dc2626; border-radius: 8px; padding: 12px 16px;">
            <div style="font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase;">Egresos (Filtro)</div>
            <div style="font-size: 21px; font-weight: 800; color: #b91c1c;">-${{ number_format((float)($totales->egresos ?? 0), 2) }}</div>
        </div>
        @php $neto = round((float)($totales->ingresos ?? 0) - (float)($totales->egresos ?? 0), 2); @endphp
        <div style="background: #ffffff; border: 1px solid #cbd5e1; border-left: 4px solid #2563eb; border-radius: 8px; padding: 12px 16px;">
            <div style="font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase;">Variación Neta</div>
            <div style="font-size: 21px; font-weight: 800; color: {{ $neto >= 0 ? '#1d4ed8' : '#b91c1c' }};">${{ number_format($neto, 2) }}</div>
        </div>
        <div style="background: #ffffff; border: 1px solid #cbd5e1; border-left: 4px solid #475569; border-radius: 8px; padding: 12px 16px;">
            <div style="font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase;">Movimientos Aplicados</div>
            <div style="font-size: 21px; font-weight: 800; color: #0f172a;">{{ number_format((int)($totales->cantidad ?? 0)) }}</div>
        </div>
    </div>

    {{-- FILTROS --}}
    <form method="GET" action="{{ route('bancos.movimientos.index') }}" class="erp-search-form" style="background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 10px; padding: 14px 16px; margin-bottom: 16px;">
        <div class="search-row">
            <div style="min-width: 240px;">
                <label>Cuenta Bancaria / Caja:</label>
                <select name="id_cuenta_bancaria" class="search-input" onchange="this.form.submit()">
                    <option value="">-- Todas las Cuentas --</option>
                    @foreach($cuentas as $cta)
                        <option value="{{ $cta->id_cuenta_bancaria }}" {{ (string)request('id_cuenta_bancaria') === (string)$cta->id_cuenta_bancaria ? 'selected' : '' }}>
                            {{ $cta->nombre_banco }} — {{ $cta->numero_cuenta }} (${{ number_format($cta->saldo_actual, 2) }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label>Tipo:</label>
                <select name="tipo" class="search-input">
                    <option value="">-- Todos --</option>
                    <option value="INGRESO" {{ request('tipo') === 'INGRESO' ? 'selected' : '' }}>Ingresos (+)</option>
                    <option value="EGRESO" {{ request('tipo') === 'EGRESO' ? 'selected' : '' }}>Egresos (-)</option>
                </select>
            </div>

            <div>
                <label>Origen:</label>
                <select name="origen_modulo" class="search-input">
                    <option value="">-- Todos --</option>
                    <option value="CXC" {{ request('origen_modulo') === 'CXC' ? 'selected' : '' }}>Cobros CxC</option>
                    <option value="CXP" {{ request('origen_modulo') === 'CXP' ? 'selected' : '' }}>Pagos CxP</option>
                    <option value="REMESA" {{ request('origen_modulo') === 'REMESA' ? 'selected' : '' }}>Remesas</option>
                    <option value="TRASPASO" {{ request('origen_modulo') === 'TRASPASO' ? 'selected' : '' }}>Traspasos</option>
                    <option value="MANUAL" {{ request('origen_modulo') === 'MANUAL' ? 'selected' : '' }}>Manuales</option>
                </select>
            </div>

            <div>
                <label>Desde:</label>
                <input type="date" name="fecha_inicio" value="{{ request('fecha_inicio') }}" class="search-input">
            </div>

            <div>
                <label>Hasta:</label>
                <input type="date" name="fecha_fin" value="{{ request('fecha_fin') }}" class="search-input">
            </div>

            <div>
                <label>Buscar (Doc / Concepto):</label>
                <input type="text" name="busqueda" value="{{ request('busqueda') }}" class="search-input" placeholder="Cheque, recibo, cliente...">
            </div>

            <div>
                <label>Filas:</label>
                <select name="per_page" class="search-input" style="min-width: 75px;" onchange="this.form.submit()">
                    @foreach([15, 25, 50, 100] as $n)
                        <option value="{{ $n }}" {{ (int)$perPage === $n ? 'selected' : '' }}>{{ $n }}</option>
                    @endforeach
                </select>
            </div>

            <button type="submit" class="btn-primary"><i class="fa-solid fa-filter"></i> Filtrar</button>
            <a href="{{ route('bancos.movimientos.index') }}" class="btn-secondary" style="text-decoration: none;">Limpiar</a>
        </div>
    </form>

    {{-- TABLA LIBRO DE BANCOS (ALTO CONTRASTE SOBRE FONDO OSCURO) --}}
    <div class="erp-table-container" style="overflow-x: auto;">
        <table class="erp-table" style="width: 100%;">
            <thead>
                <tr>
                    <th>Fecha</th>
                    <th>Cuenta</th>
                    <th>Documento / Origen</th>
                    <th>Beneficiario / Concepto</th>
                    <th style="text-align: right;">Ingreso (+)</th>
                    <th style="text-align: right;">Egreso (-)</th>
                    <th style="text-align: right;">Saldo Posterior</th>
                    <th style="text-align: center;">Estado</th>
                    <th style="text-align: center;">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse($movimientos as $m)
                    <tr style="{{ $m->estado === 'ANULADO' ? 'opacity: 0.55;' : '' }}">
                        <td style="white-space: nowrap; color: #e2e8f0; font-weight: 700;">
                            {{ $m->fecha?->format('d/m/Y') }}
                        </td>
                        <td>
                            <div style="font-weight: 700; color: #ffffff;">{{ $m->cuentaBancaria?->nombre_banco }}</div>
                            <div style="font-size: 11px; color: #94a3b8;">{{ $m->cuentaBancaria?->numero_cuenta }}</div>
                        </td>
                        <td>
                            <div style="font-weight: 700; color: #38bdf8;">
                                {{ $m->numero_documento ?: ('MOV-' . $m->id_movimiento) }}
                            </div>
                            <div style="font-size: 11px; color: #cbd5e1;">
                                {{ $m->subtipo_texto }}
                                @if($m->origen_modulo === 'CXC' && $m->origen_id)
                                    · <a href="{{ route('cxc.pagos.show', $m->origen_id) }}" style="color: #4ade80; font-weight: 700;">Ver Recibo CxC &rarr;</a>
                                @elseif($m->origen_modulo === 'CXP' && $m->origen_id)
                                    · <a href="{{ route('cxp.pagos.show', $m->origen_id) }}" style="color: #fbbf24; font-weight: 700;">Ver Egreso CxP &rarr;</a>
                                @endif
                            </div>
                        </td>
                        <td>
                            @if($m->beneficiario_origen)
                                <div style="font-weight: 700; color: #ffffff;">{{ $m->beneficiario_origen }}</div>
                            @endif
                            <div style="font-size: 12px; color: #cbd5e1;">{{ $m->concepto }}</div>
                            @if($m->estado === 'ANULADO' && $m->motivo_anulacion)
                                <div style="font-size: 11px; color: #f87171;">Motivo anulación: {{ $m->motivo_anulacion }}</div>
                            @endif
                        </td>
                        <td style="text-align: right; font-weight: 800; color: #4ade80; white-space: nowrap;">
                            {{ $m->tipo === 'INGRESO' ? ('$' . number_format($m->monto, 2)) : '---' }}
                        </td>
                        <td style="text-align: right; font-weight: 800; color: #f87171; white-space: nowrap;">
                            {{ $m->tipo === 'EGRESO' ? ('$' . number_format($m->monto, 2)) : '---' }}
                        </td>
                        <td style="text-align: right; font-weight: 800; color: #ffffff; white-space: nowrap;">
                            ${{ number_format($m->saldo_posterior, 2) }}
                        </td>
                        <td style="text-align: center;">
                            @if($m->estado === 'ANULADO')
                                <span style="background: #7f1d1d; color: #fecaca; padding: 3px 8px; border-radius: 999px; font-size: 11px; font-weight: 700;">ANULADO</span>
                            @elseif($m->estado_cheque)
                                <span style="background: #78350f; color: #fde68a; padding: 3px 8px; border-radius: 999px; font-size: 11px; font-weight: 700;">CH: {{ $m->estado_cheque }}</span>
                            @elseif($m->conciliado)
                                <span style="background: #14532d; color: #4ade80; padding: 3px 8px; border-radius: 999px; font-size: 11px; font-weight: 700;">CONCILIADO</span>
                            @else
                                <span style="background: #1e3a8a; color: #93c5fd; padding: 3px 8px; border-radius: 999px; font-size: 11px; font-weight: 700;">APLICADO</span>
                            @endif
                        </td>
                        <td style="text-align: center; white-space: nowrap;">
                            @if($m->estado === 'APLICADO')
                                @if($m->subtipo === 'CHEQUE' && $m->estado_cheque !== 'COBRADO')
                                    <form method="POST" action="{{ route('bancos.movimientos.cheque_estado', $m->id_movimiento) }}" style="display: inline;">
                                        @csrf
                                        <input type="hidden" name="estado_cheque" value="{{ $m->estado_cheque === 'EMITIDO' ? 'ENTREGADO' : 'COBRADO' }}">
                                        <button type="submit" title="Avanzar estado de cheque"
                                                style="background: #d97706; color: #fff; border: none; padding: 4px 8px; border-radius: 4px; font-size: 11px; cursor: pointer; font-weight: 700;">
                                            {{ $m->estado_cheque === 'EMITIDO' ? 'Marcar Entregado' : 'Marcar Cobrado' }}
                                        </button>
                                    </form>
                                @endif
                                @if(!$m->conciliado && $m->subtipo !== 'SALDO_INICIAL' && !in_array($m->origen_modulo, ['CXC', 'CXP'], true))
                                    <button type="button" onclick="abrirModalAnular({{ $m->id_movimiento }}, @js($m->numero_documento ?: ('MOV-' . $m->id_movimiento)))"
                                            title="Anular movimiento"
                                            style="background: #b91c1c; color: #fff; border: none; padding: 4px 8px; border-radius: 4px; font-size: 11px; cursor: pointer;">
                                        <i class="fa-solid fa-ban"></i>
                                    </button>
                                @endif
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" style="text-align: center; padding: 28px; color: #94a3b8;">
                            No se encontraron movimientos bancarios con los filtros seleccionados.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @include('cxc.partials.paginacion', ['paginator' => $movimientos, 'etiqueta' => 'movimientos'])
</div>

{{-- MODAL: NUEVO INGRESO / EGRESO / CHEQUE MANUAL --}}
<div id="modalNuevoMovimiento" class="bco-modal-backdrop">
    <div class="bco-modal-box">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px; border-bottom: 1px solid #334155; padding-bottom: 10px;">
            <h4 style="margin: 0;" id="titModalMov">Registrar Movimiento Bancario</h4>
            <button type="button" onclick="document.getElementById('modalNuevoMovimiento').style.display='none'" style="background: none; border: none; color: #94a3b8; font-size: 18px; cursor: pointer;">&times;</button>
        </div>

        <form method="POST" action="{{ route('bancos.movimientos.store') }}">
            @csrf
            <input type="hidden" name="tipo" id="inTipoMov" value="INGRESO">

            <div style="margin-bottom: 12px;">
                <label>Cuenta Bancaria / Caja *</label>
                <select name="id_cuenta_bancaria" required class="bco-input">
                    @foreach($cuentas->where('activa', true) as $cta)
                        <option value="{{ $cta->id_cuenta_bancaria }}" {{ (string)request('id_cuenta_bancaria') === (string)$cta->id_cuenta_bancaria ? 'selected' : '' }}>
                            {{ $cta->nombre_banco }} — {{ $cta->numero_cuenta }} (Saldo: ${{ number_format($cta->saldo_actual, 2) }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 12px;">
                <div>
                    <label>Fecha *</label>
                    <input type="date" name="fecha" value="{{ now()->toDateString() }}" required class="bco-input">
                </div>
                <div>
                    <label>Monto ($) *</label>
                    <input type="number" step="0.01" min="0.01" name="monto" required class="bco-input" placeholder="0.00" style="color: #4ade80; font-weight: 800; font-size: 15px;">
                </div>
                <div>
                    <label>Categoría / Subtipo *</label>
                    <select name="subtipo" id="selSubtipoMov" required class="bco-input"></select>
                </div>
                <div>
                    <label>N° Documento / Cheque / Ref</label>
                    <input type="text" name="numero_documento" class="bco-input" placeholder="Vacío = auto-correlativo en cheque">
                </div>
            </div>

            <div style="margin-bottom: 12px;">
                <label>Beneficiario / Origen</label>
                <input type="text" name="beneficiario_origen" class="bco-input" placeholder="Nombre de proveedor, banco, empleado o cliente...">
            </div>

            <div style="margin-bottom: 16px;">
                <label>Concepto / Descripción *</label>
                <textarea name="concepto" rows="2" required class="bco-input" placeholder="Detalle del ingreso, gasto, cheque o comisión bancaria..."></textarea>
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 8px;">
                <button type="button" onclick="document.getElementById('modalNuevoMovimiento').style.display='none'" class="btn-secondary">Cancelar</button>
                <button type="submit" id="btnGuardarMov" class="btn-primary" style="background: #059669;">Guardar Movimiento</button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL: TRASPASO ENTRE CUENTAS PROPIAS --}}
<div id="modalTraspaso" class="bco-modal-backdrop">
    <div class="bco-modal-box">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px; border-bottom: 1px solid #334155; padding-bottom: 10px;">
            <h4 style="margin: 0; color: #c084fc;"><i class="fa-solid fa-right-left"></i> Traspaso entre Cuentas Propias</h4>
            <button type="button" onclick="document.getElementById('modalTraspaso').style.display='none'" style="background: none; border: none; color: #94a3b8; font-size: 18px; cursor: pointer;">&times;</button>
        </div>

        <form method="POST" action="{{ route('bancos.movimientos.traspaso') }}">
            @csrf
            <div style="margin-bottom: 12px;">
                <label>Cuenta Origen (Sale dinero -) *</label>
                <select name="id_cuenta_origen" required class="bco-input">
                    @foreach($cuentas->where('activa', true) as $cta)
                        <option value="{{ $cta->id_cuenta_bancaria }}">
                            {{ $cta->nombre_banco }} — {{ $cta->numero_cuenta }} (${{ number_format($cta->saldo_actual, 2) }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div style="margin-bottom: 12px;">
                <label>Cuenta Destino (Entra dinero +) *</label>
                <select name="id_cuenta_destino" required class="bco-input">
                    @foreach($cuentas->where('activa', true) as $cta)
                        <option value="{{ $cta->id_cuenta_bancaria }}">
                            {{ $cta->nombre_banco }} — {{ $cta->numero_cuenta }} (${{ number_format($cta->saldo_actual, 2) }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 12px;">
                <div>
                    <label>Fecha *</label>
                    <input type="date" name="fecha" value="{{ now()->toDateString() }}" required class="bco-input">
                </div>
                <div>
                    <label>Monto a Transferir ($) *</label>
                    <input type="number" step="0.01" min="0.01" name="monto" required class="bco-input" style="color: #4ade80; font-weight: 800;">
                </div>
            </div>

            <div style="margin-bottom: 12px;">
                <label>Referencia / Comprobante</label>
                <input type="text" name="referencia" class="bco-input" placeholder="Ej. TRF-88412">
            </div>

            <div style="margin-bottom: 16px;">
                <label>Observaciones</label>
                <input type="text" name="concepto" class="bco-input" placeholder="Motivo del traslado entre cuentas...">
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 8px;">
                <button type="button" onclick="document.getElementById('modalTraspaso').style.display='none'" class="btn-secondary">Cancelar</button>
                <button type="submit" class="btn-primary" style="background: #7c3aed;">Ejecutar Traspaso</button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL: ANULAR MOVIMIENTO --}}
<div id="modalAnularMov" class="bco-modal-backdrop">
    <div class="bco-modal-box" style="max-width: 460px;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
            <h4 style="margin: 0; color: #f87171;"><i class="fa-solid fa-ban"></i> Anular Movimiento <span id="lblAnularDoc"></span></h4>
            <button type="button" onclick="document.getElementById('modalAnularMov').style.display='none'" style="background: none; border: none; color: #94a3b8; font-size: 18px; cursor: pointer;">&times;</button>
        </div>
        <form id="formAnularMov" method="POST" action="">
            @csrf
            <div style="margin-bottom: 14px;">
                <label>Motivo de anulación *</label>
                <textarea name="motivo_anulacion" rows="2" required minlength="5" class="bco-input" placeholder="Indique el motivo (mínimo 5 caracteres)..."></textarea>
            </div>
            <div style="display: flex; justify-content: flex-end; gap: 8px;">
                <button type="button" onclick="document.getElementById('modalAnularMov').style.display='none'" class="btn-secondary">Cancelar</button>
                <button type="submit" class="btn-primary" style="background: #dc2626;">Confirmar Anulación</button>
            </div>
        </form>
    </div>
</div>

<script>
const subtiposIngreso = [
    { val: 'MANUAL', txt: 'Depósito / Ingreso General' },
    { val: 'NOTA_CREDITO', txt: 'Nota de Crédito Bancaria (Intereses / Devolución)' }
];
const subtiposEgreso = [
    { val: 'CHEQUE', txt: 'Cheque Emitido (usa correlativo de chequera)' },
    { val: 'GASTO_DIRECTO', txt: 'Gasto Operativo / Planilla / Impuestos' },
    { val: 'COMISION', txt: 'Comisión / Mantenimiento Bancario' },
    { val: 'NOTA_DEBITO', txt: 'Nota de Débito Bancaria' },
    { val: 'MANUAL', txt: 'Otro Egreso / Retiro' }
];

function abrirModalMovimiento(tipo) {
    document.getElementById('inTipoMov').value = tipo;
    const tit = document.getElementById('titModalMov');
    const btn = document.getElementById('btnGuardarMov');
    const sel = document.getElementById('selSubtipoMov');
    sel.innerHTML = '';

    const lista = tipo === 'INGRESO' ? subtiposIngreso : subtiposEgreso;
    lista.forEach(item => {
        const o = document.createElement('option');
        o.value = item.val;
        o.textContent = item.txt;
        sel.appendChild(o);
    });

    if (tipo === 'INGRESO') {
        tit.innerHTML = '<i class="fa-solid fa-arrow-down"></i> Registrar Ingreso / Depósito Bancario';
        tit.style.color = '#4ade80';
        btn.style.background = '#059669';
    } else {
        tit.innerHTML = '<i class="fa-solid fa-arrow-up"></i> Registrar Egreso / Cheque / Comisión';
        tit.style.color = '#f87171';
        btn.style.background = '#dc2626';
    }
    document.getElementById('modalNuevoMovimiento').style.display = 'flex';
}

function abrirModalAnular(idMov, doc) {
    document.getElementById('formAnularMov').action = `/bancos/movimientos/${idMov}/anular`;
    document.getElementById('lblAnularDoc').textContent = doc;
    document.getElementById('modalAnularMov').style.display = 'flex';
}
</script>
@endsection
