@extends('layouts.app')

@section('content')
@php
    $k = $resumen['kpis'];
    $tarjetas = $resumen['tarjetas'];
@endphp

<style>
    .bco-kpi-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(225px, 1fr));
        gap: 14px;
        margin-bottom: 20px;
    }
    .bco-kpi-card {
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 10px;
        padding: 15px 18px;
        box-shadow: 0 2px 6px rgba(15, 23, 42, 0.05);
    }
    .bco-kpi-title {
        font-size: 11.5px;
        font-weight: 800;
        text-transform: uppercase;
        color: #475569;
        margin-bottom: 5px;
    }
    .bco-kpi-val {
        font-size: 24px;
        font-weight: 800;
        color: #0f172a;
    }
    .bco-kpi-sub {
        font-size: 12px;
        color: #64748b;
        margin-top: 4px;
    }
    .bco-cta-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(330px, 1fr));
        gap: 16px;
    }
    .bco-cta-card {
        background: #0f172a;
        color: #f8fafc;
        border: 1px solid #334155;
        border-radius: 12px;
        padding: 18px 20px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        box-shadow: 0 6px 16px rgba(15, 23, 42, 0.14);
    }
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
        max-width: 600px;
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

<div class="erp-section" style="max-width: 1400px;">

    {{-- ENCABEZADO --}}
    <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 12px; margin-bottom: 18px;">
        <div>
            <h2 class="erp-title" style="margin-bottom: 4px;">
                <i class="fa-solid fa-building-columns" style="color: #059669;"></i> Bancos y Tesorería — Cuentas y Saldos en Vivo
            </h2>
            <div style="font-size: 13px; color: #475569;">
                Control centralizado de cuentas bancarias, Caja General, chequeras, remesas e ingresos automáticos desde CxC.
            </div>
        </div>

        <div style="display: flex; gap: 8px; flex-wrap: wrap;">
            <button type="button" onclick="abrirModalNuevaCuenta()" class="btn-primary" style="background: #059669; border: none; cursor: pointer;">
                <i class="fa-solid fa-plus"></i> Nueva Cuenta / Caja
            </button>
            <a href="{{ route('bancos.movimientos.index') }}" class="btn-primary" style="background: #2563eb; text-decoration: none;">
                <i class="fa-solid fa-book-open"></i> Libro de Bancos
            </a>
            <a href="{{ route('bancos.remesas.index') }}" class="btn-primary" style="background: #7c3aed; text-decoration: none;">
                <i class="fa-solid fa-money-bill-transfer"></i> Remesas Caja &rarr; Banco
            </a>
            <a href="{{ route('bancos.conciliacion.index') }}" class="btn-primary" style="background: #0284c7; text-decoration: none;">
                <i class="fa-solid fa-scale-balanced"></i> Conciliación Bancaria
            </a>
            <a href="{{ route('bancos.flujo_neto.index') }}" class="btn-primary" style="background: #0f766e; text-decoration: none;">
                <i class="fa-solid fa-water"></i> Flujo Neto 360°
            </a>
        </div>
    </div>

    {{-- ALERTAS --}}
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
    @if($errors->any())
        <div style="background: #fee2e2; border: 1px solid #dc2626; color: #7f1d1d; padding: 12px 16px; border-radius: 8px; margin-bottom: 16px;">
            <ul style="margin: 0; padding-left: 18px;">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- ALERTA DE EFECTIVO PENDIENTE DE REMESAR --}}
    @if($k['recibos_sin_remesar'] > 0)
        <div style="background: #fef3c7; border: 1px solid #d97706; color: #78350f; padding: 12px 16px; border-radius: 10px; margin-bottom: 16px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
            <div style="font-weight: 700; font-size: 13.5px;">
                <i class="fa-solid fa-sack-dollar"></i>
                Tiene <strong>{{ $k['recibos_sin_remesar'] }} recibo(s) de CxC</strong> cobrados en Caja pendientes de remesar al banco por
                <strong>${{ number_format($k['monto_sin_remesar'], 2) }}</strong>.
            </div>
            <a href="{{ route('bancos.remesas.index') }}" class="btn-primary" style="background: #d97706; text-decoration: none; padding: 7px 14px; font-size: 12.5px;">
                Armar Remesa Ahora &rarr;
            </a>
        </div>
    @endif

    {{-- KPIs GLOBALES DE TESORERÍA --}}
    <div class="bco-kpi-grid">
        <div class="bco-kpi-card" style="border-left: 4px solid #059669;">
            <div class="bco-kpi-title">Total Disponible (Bancos + Caja)</div>
            <div class="bco-kpi-val" style="color: #047857;">${{ number_format($k['total_disponible'], 2) }}</div>
            <div class="bco-kpi-sub">Saldo consolidado en libros</div>
        </div>

        <div class="bco-kpi-card" style="border-left: 4px solid #2563eb;">
            <div class="bco-kpi-title">Saldo en Cuentas Bancarias</div>
            <div class="bco-kpi-val" style="color: #1d4ed8;">${{ number_format($k['total_bancos'], 2) }}</div>
            <div class="bco-kpi-sub">Cuentas corrientes y de ahorro</div>
        </div>

        <div class="bco-kpi-card" style="border-left: 4px solid #7c3aed;">
            <div class="bco-kpi-title">Efectivo en Caja General / Chica</div>
            <div class="bco-kpi-val" style="color: #6d28d9;">${{ number_format($k['total_cajas'], 2) }}</div>
            <div class="bco-kpi-sub">{{ $k['recibos_sin_remesar'] }} recibo(s) CxC por remesar</div>
        </div>

        <div class="bco-kpi-card" style="border-left: 4px solid #f59e0b;">
            <div class="bco-kpi-title">Cheques en Tránsito</div>
            <div class="bco-kpi-val" style="color: #b45309;">${{ number_format($k['cheques_transito_monto'], 2) }}</div>
            <div class="bco-kpi-sub">{{ $k['cheques_transito_cant'] }} cheque(s) emitidos sin cobrar</div>
        </div>

        <div class="bco-kpi-card" style="border-left: 4px solid #0284c7;">
            <div class="bco-kpi-title">Flujo Operativo Este Mes</div>
            <div style="font-size: 14px; font-weight: 800; color: #15803d; margin-top: 4px;">
                + Ingresos: ${{ number_format($k['ingresos_mes'], 2) }}
            </div>
            <div style="font-size: 14px; font-weight: 800; color: #dc2626;">
                - Egresos: ${{ number_format($k['egresos_mes'], 2) }}
            </div>
        </div>
    </div>

    {{-- TARJETAS DE CUENTAS BANCARIAS Y CAJAS --}}
    <div class="bco-cta-grid">
        @forelse($tarjetas as $t)
            @php
                $c = $t['cuenta'];
                $esCaja = $c->esCaja();
                $borde = !$c->activa ? '#64748b' : ($esCaja ? '#a855f7' : '#10b981');
                $cheq = $c->chequeraActiva;
            @endphp
            <div class="bco-cta-card" style="border-top: 4px solid {{ $borde }}; opacity: {{ $c->activa ? '1' : '0.68' }};">
                <div>
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 8px; margin-bottom: 10px;">
                        <div>
                            <div style="font-size: 17px; font-weight: 800; color: #ffffff;">
                                <i class="fa-solid {{ $esCaja ? 'fa-cash-register' : 'fa-landmark' }}" style="color: {{ $borde }};"></i>
                                {{ $c->nombre_banco }}
                            </div>
                            <div style="font-size: 12.5px; color: #94a3b8; margin-top: 2px;">
                                {{ $c->numero_cuenta }} · <strong style="color: #cbd5e1;">{{ $c->tipo_texto }}</strong>
                                @if($c->alias)
                                    <span style="color: #38bdf8;">({{ $c->alias }})</span>
                                @endif
                            </div>
                        </div>

                        <div style="display: flex; flex-direction: column; align-items: flex-end; gap: 4px;">
                            @if($c->es_caja_defecto)
                                <span style="background: #581c87; color: #e9d5ff; padding: 2px 8px; border-radius: 999px; font-size: 10.5px; font-weight: 700;">
                                    CAJA DEFECTO
                                </span>
                            @endif
                            @if(!$c->activa)
                                <span style="background: #7f1d1d; color: #fecaca; padding: 2px 8px; border-radius: 999px; font-size: 10.5px; font-weight: 700;">
                                    INACTIVA
                                </span>
                            @endif
                        </div>
                    </div>

                    {{-- Saldo --}}
                    <div style="background: #1e293b; border-radius: 8px; padding: 12px 14px; margin-bottom: 12px;">
                        <div style="font-size: 11px; color: #94a3b8; text-transform: uppercase; font-weight: 700;">Saldo en Libros ({{ $c->moneda }})</div>
                        <div style="font-size: 26px; font-weight: 800; color: {{ $t['saldo_libros'] >= 0 ? '#4ade80' : '#f87171' }}; margin-top: 2px;">
                            ${{ number_format($t['saldo_libros'], 2) }}
                        </div>

                        @if($t['cheques_transito_cant'] > 0)
                            <div style="font-size: 11.5px; color: #fbbf24; margin-top: 4px;">
                                <i class="fa-solid fa-clock"></i>
                                {{ $t['cheques_transito_cant'] }} cheque(s) en tránsito (${{ number_format($t['cheques_transito_monto'], 2) }})
                                · Banco est.: <strong>${{ number_format($t['saldo_banco_estimado'], 2) }}</strong>
                            </div>
                        @endif
                    </div>

                    {{-- Info Chequera y Cuenta Contable --}}
                    <div style="font-size: 12px; color: #cbd5e1; margin-bottom: 14px; display: flex; flex-direction: column; gap: 4px;">
                        @if(!$esCaja)
                            <div>
                                <i class="fa-solid fa-money-check" style="color: #38bdf8;"></i>
                                @if($cheq)
                                    Chequera activa: <strong>#{{ $cheq->correlativo_actual }}</strong> (quedan <strong>{{ $cheq->disponibles }}</strong>)
                                @else
                                    <span style="color: #94a3b8;">Sin chequera activa registrada</span>
                                @endif
                            </div>
                        @endif
                        @if($c->cuentaContable)
                            <div style="color: #94a3b8;">
                                <i class="fa-solid fa-link"></i> Contabilidad: {{ $c->cuentaContable->codigo }} - {{ $c->cuentaContable->nombre }}
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Acciones de la tarjeta --}}
                <div style="display: flex; gap: 6px; flex-wrap: wrap; border-top: 1px solid #1e293b; padding-top: 12px;">
                    <a href="{{ route('bancos.movimientos.index', ['id_cuenta_bancaria' => $c->id_cuenta_bancaria]) }}"
                       class="btn-primary" style="flex: 1; text-align: center; text-decoration: none; background: #2563eb; padding: 7px 10px; font-size: 12.5px;">
                        <i class="fa-solid fa-list"></i> Ver Libro
                    </a>
                    @if(!$esCaja)
                        <button type="button" onclick="abrirModalChequera({{ $c->id_cuenta_bancaria }}, @js($c->nombre_banco . ' - ' . $c->numero_cuenta))"
                                class="btn-secondary" style="padding: 7px 10px; font-size: 12px; cursor: pointer;">
                            <i class="fa-solid fa-money-check"></i> Chequera
                        </button>
                    @endif
                    <button type="button"
                            onclick='abrirModalEditarCuenta(@json($c))'
                            class="btn-secondary" style="padding: 7px 10px; font-size: 12px; cursor: pointer;">
                        <i class="fa-solid fa-pen"></i> Editar
                    </button>
                </div>
            </div>
        @empty
            <div style="grid-column: 1 / -1; background: #0f172a; color: #cbd5e1; padding: 32px; border-radius: 12px; text-align: center;">
                No hay cuentas bancarias registradas todavía. Haga clic en <strong>Nueva Cuenta / Caja</strong> para comenzar.
            </div>
        @endforelse
    </div>
</div>

{{-- MODAL: NUEVA CUENTA BANCARIA / CAJA --}}
<div id="modalNuevaCuenta" class="bco-modal-backdrop">
    <div class="bco-modal-box">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px; border-bottom: 1px solid #334155; padding-bottom: 10px;">
            <h4 style="margin: 0; color: #4ade80;"><i class="fa-solid fa-building-columns"></i> Nueva Cuenta Bancaria / Caja</h4>
            <button type="button" onclick="cerrarModal('modalNuevaCuenta')" style="background: none; border: none; color: #94a3b8; font-size: 18px; cursor: pointer;">&times;</button>
        </div>

        <form method="POST" action="{{ route('bancos.cuentas.store') }}">
            @csrf
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 12px;">
                <div>
                    <label>Banco / Nombre Caja *</label>
                    <input type="text" name="nombre_banco" required class="bco-input" placeholder="Ej. Banco Agrícola">
                </div>
                <div>
                    <label>N° de Cuenta / Código *</label>
                    <input type="text" name="numero_cuenta" required class="bco-input" placeholder="Ej. 500-012345-6">
                </div>
                <div>
                    <label>Tipo de Cuenta *</label>
                    <select name="tipo_cuenta" class="bco-input" required>
                        @foreach($tiposCuenta as $kTipo => $lblTipo)
                            <option value="{{ $kTipo }}">{{ $lblTipo }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label>Alias Corto (Opcional)</label>
                    <input type="text" name="alias" class="bco-input" placeholder="Ej. Agrícola Operativa">
                </div>
                <div>
                    <label>Saldo Inicial ($) *</label>
                    <input type="number" step="0.01" name="saldo_inicial" value="0.00" required class="bco-input" style="color: #4ade80; font-weight: 700;">
                </div>
                <div>
                    <label>Fecha Saldo Inicial *</label>
                    <input type="date" name="fecha_saldo_inicial" value="{{ now()->toDateString() }}" required class="bco-input">
                </div>
            </div>

            <div style="margin-bottom: 12px;">
                <label>Cuenta Contable Asociada (Opcional — para futura integración)</label>
                <select name="id_cuenta_contable" class="bco-input">
                    <option value="">-- Sin asignar por ahora --</option>
                    @foreach($cuentasContables as $cc)
                        <option value="{{ $cc->id }}">{{ $cc->codigo }} — {{ $cc->nombre }}</option>
                    @endforeach
                </select>
            </div>

            <div style="margin-bottom: 12px;">
                <label>Observaciones</label>
                <input type="text" name="observaciones" class="bco-input" placeholder="Titular, sucursal o notas...">
            </div>

            <label style="display: flex !important; align-items: center; gap: 8px; cursor: pointer; margin-bottom: 16px;">
                <input type="checkbox" name="es_caja_defecto" value="1" style="width: 16px; height: 16px;">
                <span>Marcar como Caja General por defecto para cobros en efectivo (CxC)</span>
            </label>

            <div style="display: flex; justify-content: flex-end; gap: 8px;">
                <button type="button" onclick="cerrarModal('modalNuevaCuenta')" class="btn-secondary">Cancelar</button>
                <button type="submit" class="btn-primary" style="background: #059669;">Guardar Cuenta</button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL: EDITAR CUENTA --}}
<div id="modalEditarCuenta" class="bco-modal-backdrop">
    <div class="bco-modal-box">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px; border-bottom: 1px solid #334155; padding-bottom: 10px;">
            <h4 style="margin: 0; color: #38bdf8;"><i class="fa-solid fa-pen-to-square"></i> Editar Cuenta Bancaria / Caja</h4>
            <button type="button" onclick="cerrarModal('modalEditarCuenta')" style="background: none; border: none; color: #94a3b8; font-size: 18px; cursor: pointer;">&times;</button>
        </div>

        <form id="formEditarCuenta" method="POST" action="">
            @csrf
            @method('PUT')
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 12px;">
                <div>
                    <label>Banco / Nombre Caja *</label>
                    <input type="text" name="nombre_banco" id="edNombreBanco" required class="bco-input">
                </div>
                <div>
                    <label>N° de Cuenta *</label>
                    <input type="text" name="numero_cuenta" id="edNumeroCuenta" required class="bco-input">
                </div>
                <div>
                    <label>Tipo de Cuenta *</label>
                    <select name="tipo_cuenta" id="edTipoCuenta" class="bco-input" required>
                        @foreach($tiposCuenta as $kTipo => $lblTipo)
                            <option value="{{ $kTipo }}">{{ $lblTipo }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label>Alias</label>
                    <input type="text" name="alias" id="edAlias" class="bco-input">
                </div>
            </div>

            <div style="margin-bottom: 12px;">
                <label>Cuenta Contable Asociada (Opcional)</label>
                <select name="id_cuenta_contable" id="edCuentaContable" class="bco-input">
                    <option value="">-- Sin asignar --</option>
                    @foreach($cuentasContables as $cc)
                        <option value="{{ $cc->id }}">{{ $cc->codigo }} — {{ $cc->nombre }}</option>
                    @endforeach
                </select>
            </div>

            <div style="margin-bottom: 12px;">
                <label>Observaciones</label>
                <input type="text" name="observaciones" id="edObservaciones" class="bco-input">
            </div>

            <div style="display: flex; gap: 18px; margin-bottom: 16px;">
                <label style="display: flex !important; align-items: center; gap: 6px; cursor: pointer;">
                    <input type="hidden" name="es_caja_defecto" value="0">
                    <input type="checkbox" name="es_caja_defecto" id="edCajaDefecto" value="1" style="width: 16px; height: 16px;">
                    <span>Caja por defecto</span>
                </label>
                <label style="display: flex !important; align-items: center; gap: 6px; cursor: pointer;">
                    <input type="hidden" name="activa" value="0">
                    <input type="checkbox" name="activa" id="edActiva" value="1" style="width: 16px; height: 16px;">
                    <span>Cuenta Activa</span>
                </label>
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 8px;">
                <button type="button" onclick="cerrarModal('modalEditarCuenta')" class="btn-secondary">Cancelar</button>
                <button type="submit" class="btn-primary" style="background: #2563eb;">Guardar Cambios</button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL: NUEVA CHEQUERA --}}
<div id="modalNuevaChequera" class="bco-modal-backdrop">
    <div class="bco-modal-box" style="max-width: 480px;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px; border-bottom: 1px solid #334155; padding-bottom: 10px;">
            <h4 style="margin: 0; color: #fbbf24;"><i class="fa-solid fa-money-check"></i> Registrar Chequera</h4>
            <button type="button" onclick="cerrarModal('modalNuevaChequera')" style="background: none; border: none; color: #94a3b8; font-size: 18px; cursor: pointer;">&times;</button>
        </div>

        <form method="POST" action="{{ route('bancos.chequeras.store') }}">
            @csrf
            <input type="hidden" name="id_cuenta_bancaria" id="chCuentaId">
            <div style="margin-bottom: 12px; padding: 8px 12px; background: #0f172a; border-radius: 6px; font-weight: 700; color: #38bdf8;" id="chCuentaNombre"></div>

            <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 10px; margin-bottom: 12px;">
                <div>
                    <label>Serie (Opcional)</label>
                    <input type="text" name="serie" class="bco-input" placeholder="Ej. A">
                </div>
                <div>
                    <label>N° Inicio *</label>
                    <input type="number" min="1" name="numero_inicio" required class="bco-input" placeholder="1001">
                </div>
                <div>
                    <label>N° Fin *</label>
                    <input type="number" min="1" name="numero_fin" required class="bco-input" placeholder="1500">
                </div>
            </div>

            <div style="margin-bottom: 16px;">
                <label>Observaciones</label>
                <input type="text" name="observaciones" class="bco-input" placeholder="Talonario entregado por sucursal...">
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 8px;">
                <button type="button" onclick="cerrarModal('modalNuevaChequera')" class="btn-secondary">Cancelar</button>
                <button type="submit" class="btn-primary" style="background: #d97706;">Guardar Chequera</button>
            </div>
        </form>
    </div>
</div>

<script>
function abrirModalNuevaCuenta() {
    document.getElementById('modalNuevaCuenta').style.display = 'flex';
}
function abrirModalEditarCuenta(c) {
    document.getElementById('formEditarCuenta').action = `/bancos/cuentas/${c.id_cuenta_bancaria}`;
    document.getElementById('edNombreBanco').value = c.nombre_banco || '';
    document.getElementById('edNumeroCuenta').value = c.numero_cuenta || '';
    document.getElementById('edTipoCuenta').value = c.tipo_cuenta || 'CORRIENTE';
    document.getElementById('edAlias').value = c.alias || '';
    document.getElementById('edCuentaContable').value = c.id_cuenta_contable || '';
    document.getElementById('edObservaciones').value = c.observaciones || '';
    document.getElementById('edCajaDefecto').checked = !!c.es_caja_defecto;
    document.getElementById('edActiva').checked = !!c.activa;
    document.getElementById('modalEditarCuenta').style.display = 'flex';
}
function abrirModalChequera(idCuenta, nombre) {
    document.getElementById('chCuentaId').value = idCuenta;
    document.getElementById('chCuentaNombre').textContent = nombre;
    document.getElementById('modalNuevaChequera').style.display = 'flex';
}
function cerrarModal(id) {
    document.getElementById(id).style.display = 'none';
}
</script>
@endsection
