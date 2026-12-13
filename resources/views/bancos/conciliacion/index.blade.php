@extends('layouts.app')

@section('content')
<div class="erp-section" style="max-width: 1440px;">

    {{-- ENCABEZADO --}}
    <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 12px; margin-bottom: 16px;">
        <div>
            <h2 class="erp-title" style="margin-bottom: 4px;">
                <i class="fa-solid fa-scale-balanced" style="color: #059669;"></i> Conciliación Bancaria Mensual
            </h2>
            <div style="font-size: 13px; color: #475569;">
                Cruce manual o automático con extracto bancario (`.xlsx` / `.csv`), control de partidas en tránsito y emisión de Acta PDF/Excel.
            </div>
        </div>
        <div style="display: flex; gap: 8px; flex-wrap: wrap;">
            @if($estado)
                <a href="{{ route('bancos.conciliacion.pdf', $estado['conciliacion']->id_conciliacion) }}" class="btn-primary" style="background: #dc2626; text-decoration: none;">
                    <i class="fa-solid fa-file-pdf"></i> Acta PDF
                </a>
                <a href="{{ route('bancos.conciliacion.excel', $estado['conciliacion']->id_conciliacion) }}" class="btn-primary" style="background: #15803d; text-decoration: none;">
                    <i class="fa-solid fa-file-excel"></i> Acta Excel
                </a>
            @endif
            <a href="{{ route('bancos.movimientos.index', ['id_cuenta_bancaria' => $idCuenta]) }}" class="btn-secondary" style="text-decoration: none;">
                <i class="fa-solid fa-book-open"></i> Libro de Bancos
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

    {{-- SELECTOR DE CUENTA Y PERÍODO --}}
    <form method="GET" action="{{ route('bancos.conciliacion.index') }}" class="erp-search-form" style="background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 10px; padding: 14px 16px; margin-bottom: 18px;">
        <div class="search-row">
            <div style="min-width: 280px; flex: 1;">
                <label>Cuenta Bancaria / Caja:</label>
                <select name="id_cuenta_bancaria" class="search-input" onchange="this.form.submit()">
                    @foreach($cuentas as $cta)
                        <option value="{{ $cta->id_cuenta_bancaria }}" {{ (int)$idCuenta === (int)$cta->id_cuenta_bancaria ? 'selected' : '' }}>
                            {{ $cta->nombre_banco }} — {{ $cta->numero_cuenta }} ({{ $cta->tipo_texto }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label>Mes:</label>
                <select name="mes" class="search-input" onchange="this.form.submit()">
                    @foreach($mesesNombres as $mNum => $mNom)
                        <option value="{{ $mNum }}" {{ (int)$mes === (int)$mNum ? 'selected' : '' }}>{{ $mNom }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label>Año:</label>
                <select name="anio" class="search-input" onchange="this.form.submit()">
                    @for($y = now()->year + 1; $y >= now()->year - 5; $y--)
                        <option value="{{ $y }}" {{ (int)$anio === $y ? 'selected' : '' }}>{{ $y }}</option>
                    @endfor
                </select>
            </div>

            <button type="submit" class="btn-primary"><i class="fa-solid fa-magnifying-glass"></i> Cargar Período</button>
        </div>
    </form>

    @if($estado)
        @php
            $conc = $estado['conciliacion'];
            $cerrada = $conc->estado === 'CERRADA';
            $dif = (float) $estado['diferencia'];
            $cuadrada = abs($dif) <= 0.01;
        @endphp

        {{-- ESTADO DE LA CONCILIACIÓN Y CUADRE EN VIVO --}}
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 12px; margin-bottom: 18px;">
            <div style="background: #ffffff; border: 1px solid #cbd5e1; border-left: 4px solid #2563eb; border-radius: 10px; padding: 12px 14px;">
                <div style="font-size: 11px; font-weight: 800; color: #475569; text-transform: uppercase;">Saldo Extracto Banco</div>
                <div id="kpiSaldoBanco" style="font-size: 21px; font-weight: 800; color: #1e40af; margin-top: 3px;">${{ number_format($conc->saldo_banco_extracto, 2) }}</div>
                <div style="font-size: 11.5px; color: #64748b;">Corte: {{ $conc->fecha_corte->format('d/m/Y') }}</div>
            </div>

            <div style="background: #ffffff; border: 1px solid #cbd5e1; border-left: 4px solid #10b981; border-radius: 10px; padding: 12px 14px;">
                <div style="font-size: 11px; font-weight: 800; color: #475569; text-transform: uppercase;">(+) Depósitos en Tránsito</div>
                <div id="kpiDepTransito" style="font-size: 21px; font-weight: 800; color: #059669; margin-top: 3px;">+${{ number_format($conc->depositos_transito, 2) }}</div>
                <div style="font-size: 11.5px; color: #64748b;">Ingresos ERP sin reflejar en banco</div>
            </div>

            <div style="background: #ffffff; border: 1px solid #cbd5e1; border-left: 4px solid #f59e0b; border-radius: 10px; padding: 12px 14px;">
                <div style="font-size: 11px; font-weight: 800; color: #475569; text-transform: uppercase;">(-) Cheques / Egresos Tránsito</div>
                <div id="kpiChTransito" style="font-size: 21px; font-weight: 800; color: #b45309; margin-top: 3px;">-${{ number_format($conc->cheques_transito, 2) }}</div>
                <div style="font-size: 11.5px; color: #64748b;">Emitidos aún no cobrados</div>
            </div>

            <div style="background: #ffffff; border: 1px solid #cbd5e1; border-left: 4px solid #0f172a; border-radius: 10px; padding: 12px 14px;">
                <div style="font-size: 11px; font-weight: 800; color: #475569; text-transform: uppercase;">Saldo Libros ERP al Corte</div>
                <div style="font-size: 21px; font-weight: 800; color: #0f172a; margin-top: 3px;">${{ number_format($estado['saldo_libros_corte'], 2) }}</div>
                <div style="font-size: 11.5px; color: #64748b;">Banco ajustado: <strong id="kpiBancoAjustado">${{ number_format($estado['saldo_banco_ajustado'], 2) }}</strong></div>
            </div>

            <div id="cardDiferencia" style="background: {{ $cuadrada ? '#ecfdf5' : '#fef2f2' }}; border: 2px solid {{ $cuadrada ? '#16a34a' : '#dc2626' }}; border-radius: 10px; padding: 12px 14px;">
                <div style="font-size: 11px; font-weight: 800; color: {{ $cuadrada ? '#166534' : '#991b1b' }}; text-transform: uppercase;">
                    Diferencia ({{ $conc->estado }})
                </div>
                <div id="kpiDiferencia" style="font-size: 22px; font-weight: 800; color: {{ $cuadrada ? '#15803d' : '#dc2626' }}; margin-top: 3px;">
                    ${{ number_format($dif, 2) }}
                </div>
                <div id="kpiDiferenciaSub" style="font-size: 11.5px; font-weight: 700; color: {{ $cuadrada ? '#166534' : '#b91c1c' }};">
                    {{ $cuadrada ? '¡Cuadrado! Listo para cerrar' : 'Pendiente de cuadrar a $0.00' }}
                </div>
            </div>
        </div>

        {{-- IMPORTAR EXTRACTO BANCARIO (.xlsx / .csv) Y AJUSTE RÁPIDO (SOLO EN BORRADOR) --}}
        @if(!$cerrada)
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(360px, 1fr)); gap: 14px; margin-bottom: 18px;">
                {{-- Subir Extracto Excel/CSV --}}
                <div style="background: #0f172a; color: #f8fafc; border: 1px solid #334155; border-radius: 10px; padding: 14px 16px;">
                    <div style="font-weight: 800; color: #38bdf8; font-size: 13.5px; margin-bottom: 8px;">
                        <i class="fa-solid fa-file-excel"></i> Cruce Automático con Extracto Bancario (.xlsx / .csv)
                    </div>
                    <form method="POST" action="{{ route('bancos.conciliacion.importar_extracto') }}" enctype="multipart/form-data"
                          style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap;">
                        @csrf
                        <input type="hidden" name="id_conciliacion" value="{{ $conc->id_conciliacion }}">
                        <input type="file" name="archivo_extracto" accept=".xlsx,.csv,.txt" required
                               style="flex: 1; min-width: 190px; padding: 7px 9px; background: #1e293b; color: #fff; border: 1px solid #475569; border-radius: 6px; font-size: 12px;">
                        <button type="submit" class="btn-primary" style="background: #0284c7; padding: 8px 14px; font-size: 12.5px; font-weight: 700;">
                            <i class="fa-solid fa-wand-magic-sparkles"></i> Cruzar Extracto
                        </button>
                    </form>
                </div>

                {{-- Registrar Comisión / Interés Rápido --}}
                <div style="background: #0f172a; color: #f8fafc; border: 1px solid #334155; border-radius: 10px; padding: 14px 16px;">
                    <div style="font-weight: 800; color: #fbbf24; font-size: 13.5px; margin-bottom: 8px;">
                        <i class="fa-solid fa-bolt"></i> Registrar Comisión / Interés Bancario Faltante
                    </div>
                    <form method="POST" action="{{ route('bancos.conciliacion.registrar_ajuste') }}"
                          style="display: flex; gap: 6px; align-items: center; flex-wrap: wrap;">
                        @csrf
                        <input type="hidden" name="id_conciliacion" value="{{ $conc->id_conciliacion }}">
                        <input type="hidden" name="fecha" value="{{ $conc->fecha_corte->toDateString() }}">
                        <select name="tipo" onchange="this.form.subtipo.value = this.value === 'EGRESO' ? 'COMISION' : 'NOTA_CREDITO';"
                                style="padding: 7px; background: #1e293b; color: #fff; border: 1px solid #475569; border-radius: 6px; font-size: 12px;">
                            <option value="EGRESO">Egreso (Comisión / ND)</option>
                            <option value="INGRESO">Ingreso (Interés / NC)</option>
                        </select>
                        <input type="hidden" name="subtipo" value="COMISION">
                        <input type="text" name="concepto" required placeholder="Ej. Comisión mantenimiento mensual"
                               style="flex: 1.4; min-width: 150px; padding: 7px 9px; background: #1e293b; color: #fff; border: 1px solid #475569; border-radius: 6px; font-size: 12px;">
                        <input type="number" step="0.01" min="0.01" name="monto" required placeholder="0.00"
                               style="width: 90px; padding: 7px 9px; background: #1e293b; color: #4ade80; border: 1px solid #475569; border-radius: 6px; font-size: 12px; font-weight: 700;">
                        <button type="submit" class="btn-primary" style="background: #d97706; padding: 8px 12px; font-size: 12px; font-weight: 700;">
                            + Registrar
                        </button>
                    </form>
                </div>
            </div>
        @endif

        {{-- PARTIDAS DEL EXTRACTO QUE NO EXISTEN EN ERP (SI SE SUBIÓ EXTRACTO) --}}
        @if(!empty($resultadoExtracto['sin_registro_erp']) && !$cerrada)
            <div style="background: #fffbeb; border: 1px solid #f59e0b; border-radius: 10px; padding: 14px 16px; margin-bottom: 18px;">
                <div style="font-weight: 800; color: #92400e; font-size: 14px; margin-bottom: 8px;">
                    <i class="fa-solid fa-circle-exclamation"></i>
                    Partidas detectadas en el extracto bancario sin registro en ERP ({{ count($resultadoExtracto['sin_registro_erp']) }})
                </div>
                <div class="erp-table-container" style="overflow-x: auto;">
                    <table class="erp-table" style="width: 100%;">
                        <thead>
                            <tr>
                                <th>Fecha</th>
                                <th>Referencia</th>
                                <th>Descripción Extracto</th>
                                <th>Tipo</th>
                                <th style="text-align: right;">Monto ($)</th>
                                <th style="text-align: center;">Acción Rápida</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($resultadoExtracto['sin_registro_erp'] as $item)
                                <tr>
                                    <td style="color: #e2e8f0;">{{ $item['fecha_fmt'] }}</td>
                                    <td style="color: #38bdf8; font-weight: 700;">{{ $item['referencia'] ?: '---' }}</td>
                                    <td style="color: #ffffff;">{{ $item['descripcion'] }}</td>
                                    <td>
                                        <span style="color: {{ $item['tipo'] === 'INGRESO' ? '#4ade80' : '#f87171' }}; font-weight: 800;">
                                            {{ $item['tipo'] }}
                                        </span>
                                    </td>
                                    <td style="text-align: right; font-weight: 800; color: #fbbf24;">${{ number_format($item['monto'], 2) }}</td>
                                    <td style="text-align: center;">
                                        <form method="POST" action="{{ route('bancos.conciliacion.registrar_ajuste') }}" style="display: inline;">
                                            @csrf
                                            <input type="hidden" name="id_conciliacion" value="{{ $conc->id_conciliacion }}">
                                            <input type="hidden" name="fecha" value="{{ $item['fecha'] }}">
                                            <input type="hidden" name="tipo" value="{{ $item['tipo'] }}">
                                            <input type="hidden" name="subtipo" value="{{ $item['tipo'] === 'EGRESO' ? 'COMISION' : 'NOTA_CREDITO' }}">
                                            <input type="hidden" name="numero_documento" value="{{ $item['referencia'] }}">
                                            <input type="hidden" name="concepto" value="{{ $item['descripcion'] }}">
                                            <input type="hidden" name="monto" value="{{ $item['monto'] }}">
                                            <button type="submit" style="background: #059669; color: #fff; border: none; padding: 5px 10px; border-radius: 5px; font-size: 11.5px; font-weight: 700; cursor: pointer;">
                                                + Registrar y Conciliar
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        {{-- FORMULARIO PRINCIPAL DE CONCILIACIÓN (SALDO EXTRACTO + CHECKBOXES DE MOVIMIENTOS) --}}
        <form method="POST" action="{{ route('bancos.conciliacion.guardar') }}">
            @csrf
            <input type="hidden" name="id_conciliacion" value="{{ $conc->id_conciliacion }}">

            <div style="background: #0f172a; color: #f8fafc; border: 1px solid #334155; border-radius: 10px; padding: 14px 18px; margin-bottom: 14px; display: flex; justify-content: space-between; align-items: flex-end; flex-wrap: wrap; gap: 14px;">
                <div style="display: flex; gap: 14px; flex-wrap: wrap; align-items: flex-end;">
                    <div>
                        <label style="display: block; font-size: 12px; color: #38bdf8; font-weight: 700; margin-bottom: 5px;">
                            Saldo Final según Estado de Cuenta del Banco ($) *
                        </label>
                        <input type="number" step="0.01" name="saldo_banco_extracto" id="inSaldoBancoExtracto"
                               value="{{ number_format($conc->saldo_banco_extracto, 2, '.', '') }}"
                               {{ $cerrada ? 'readonly' : '' }}
                               oninput="recalcularConciliacionVivo()"
                               style="width: 210px; padding: 9px 12px; background: #1e293b; color: #4ade80; border: 1px solid #3b82f6; border-radius: 6px; font-size: 16px; font-weight: 800;">
                    </div>

                    <div style="min-width: 260px;">
                        <label style="display: block; font-size: 12px; color: #cbd5e1; font-weight: 700; margin-bottom: 5px;">
                            Observaciones del Acta
                        </label>
                        <input type="text" name="observaciones" value="{{ $conc->observaciones }}" {{ $cerrada ? 'readonly' : '' }}
                               placeholder="Notas de cierre o partidas pendientes..."
                               style="width: 100%; padding: 9px 12px; background: #1e293b; color: #fff; border: 1px solid #475569; border-radius: 6px;">
                    </div>
                </div>

                <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                    @if(!$cerrada)
                        <button type="submit" class="btn-primary" style="background: #2563eb; padding: 10px 18px; font-weight: 800;">
                            <i class="fa-solid fa-floppy-disk"></i> Guardar Avance
                        </button>
                    @endif
                </div>
            </div>

            {{-- TABLA DE MOVIMIENTOS A CONCILIAR --}}
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                <strong style="color: #0f172a; font-size: 14px;">
                    Movimientos al {{ $conc->fecha_corte->format('d/m/Y') }} ({{ $estado['movimientos']->count() }})
                </strong>
                @if(!$cerrada && $estado['movimientos']->isNotEmpty())
                    <label style="cursor: pointer; font-size: 12.5px; font-weight: 700; color: #1d4ed8;">
                        <input type="checkbox" onchange="toggleTodosMovsConc(this)" style="margin-right: 4px;">
                        Marcar / Desmarcar Todos
                    </label>
                @endif
            </div>

            <div class="erp-table-container" style="overflow-x: auto; margin-bottom: 18px;">
                <table class="erp-table" style="width: 100%;">
                    <thead>
                        <tr>
                            <th style="width: 55px; text-align: center;">Conc.</th>
                            <th>Fecha</th>
                            <th>Documento</th>
                            <th>Subtipo</th>
                            <th>Beneficiario / Concepto</th>
                            <th style="text-align: right;">Ingreso (+)</th>
                            <th style="text-align: right;">Egreso (-)</th>
                            <th style="text-align: center;">Estado</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($estado['movimientos'] as $m)
                            @php $marcado = $m->conciliado && (int)$m->id_conciliacion === (int)$conc->id_conciliacion; @endphp
                            <tr>
                                <td style="text-align: center;">
                                    <input type="checkbox" class="chk-mov-conc" name="ids_conciliados[]"
                                           value="{{ $m->id_movimiento }}"
                                           data-tipo="{{ $m->tipo }}"
                                           data-monto="{{ number_format($m->monto, 2, '.', '') }}"
                                           {{ $marcado ? 'checked' : '' }}
                                           {{ $cerrada ? 'disabled' : '' }}
                                           onchange="recalcularConciliacionVivo()"
                                           style="width: 18px; height: 18px; cursor: pointer;">
                                </td>
                                <td style="white-space: nowrap; color: #e2e8f0; font-weight: 700;">{{ $m->fecha?->format('d/m/Y') }}</td>
                                <td style="font-weight: 700; color: #38bdf8;">{{ $m->numero_documento ?: ('MOV-' . $m->id_movimiento) }}</td>
                                <td style="color: #cbd5e1; font-size: 12px;">{{ $m->subtipo_texto }}</td>
                                <td>
                                    @if($m->beneficiario_origen)
                                        <strong style="color: #ffffff;">{{ $m->beneficiario_origen }}</strong> —
                                    @endif
                                    <span style="color: #cbd5e1; font-size: 12px;">{{ $m->concepto }}</span>
                                </td>
                                <td style="text-align: right; font-weight: 800; color: #4ade80;">
                                    {{ $m->tipo === 'INGRESO' ? ('$' . number_format($m->monto, 2)) : '---' }}
                                </td>
                                <td style="text-align: right; font-weight: 800; color: #f87171;">
                                    {{ $m->tipo === 'EGRESO' ? ('$' . number_format($m->monto, 2)) : '---' }}
                                </td>
                                <td style="text-align: center;">
                                    @if($marcado)
                                        <span style="background: #14532d; color: #4ade80; padding: 3px 8px; border-radius: 999px; font-size: 11px; font-weight: 700;">CONCILIADO</span>
                                    @else
                                        <span style="background: #78350f; color: #fde68a; padding: 3px 8px; border-radius: 999px; font-size: 11px; font-weight: 700;">EN TRÁNSITO</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" style="text-align: center; padding: 24px; color: #94a3b8;">
                                    No hay movimientos pendientes de conciliar hasta el {{ $conc->fecha_corte->format('d/m/Y') }}.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </form>

        {{-- ACCIÓN DE CIERRE / REAPERTURA OFICIAL --}}
        <div style="display: flex; justify-content: flex-end; gap: 10px; margin-bottom: 24px;">
            @if(!$cerrada)
                <form method="POST" action="{{ route('bancos.conciliacion.cerrar', $conc->id_conciliacion) }}"
                      onsubmit="return confirm('¿Confirma cerrar oficialmente la conciliación de {{ $conc->periodo_texto }}? Los movimientos conciliados quedarán bloqueados contra anulación.');">
                    @csrf
                    <button type="submit" class="btn-primary"
                            style="background: #15803d; padding: 11px 24px; font-size: 14px; font-weight: 800;">
                        <i class="fa-solid fa-lock"></i> Cerrar Conciliación ({{ $conc->periodo_texto }})
                    </button>
                </form>
            @else
                <form method="POST" action="{{ route('bancos.conciliacion.reabrir', $conc->id_conciliacion) }}"
                      onsubmit="return confirm('¿Desea reabrir la conciliación de {{ $conc->periodo_texto }} a estado BORRADOR?');">
                    @csrf
                    <button type="submit" class="btn-secondary" style="padding: 10px 20px; font-weight: 700;">
                        <i class="fa-solid fa-lock-open"></i> Reabrir Conciliación
                    </button>
                </form>
            @endif
        </div>

        {{-- HISTORIAL DE CONCILIACIONES DE ESTA CUENTA --}}
        @if($estado['historial']->isNotEmpty())
            <h4 style="margin: 0 0 10px; color: #0f172a; font-weight: 800;">
                <i class="fa-solid fa-clock-rotate-left"></i> Historial de Conciliaciones — {{ $estado['cuenta']->nombre_banco }}
            </h4>
            <div class="erp-table-container" style="overflow-x: auto;">
                <table class="erp-table" style="width: 100%;">
                    <thead>
                        <tr>
                            <th>Período</th>
                            <th>Fecha Corte</th>
                            <th style="text-align: right;">Saldo Banco</th>
                            <th style="text-align: right;">Dep. Tránsito</th>
                            <th style="text-align: right;">Ch. Tránsito</th>
                            <th style="text-align: right;">Saldo Libros</th>
                            <th style="text-align: right;">Diferencia</th>
                            <th style="text-align: center;">Estado</th>
                            <th style="text-align: center;">Reportes</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($estado['historial'] as $h)
                            <tr>
                                <td style="font-weight: 800; color: #38bdf8;">
                                    <a href="{{ route('bancos.conciliacion.index', ['id_cuenta_bancaria' => $h->id_cuenta_bancaria, 'anio' => $h->anio, 'mes' => $h->mes]) }}"
                                       style="color: #38bdf8; text-decoration: none;">
                                        {{ $h->periodo_texto }}
                                    </a>
                                </td>
                                <td>{{ $h->fecha_corte?->format('d/m/Y') }}</td>
                                <td style="text-align: right;">${{ number_format($h->saldo_banco_extracto, 2) }}</td>
                                <td style="text-align: right; color: #4ade80;">+${{ number_format($h->depositos_transito, 2) }}</td>
                                <td style="text-align: right; color: #fbbf24;">-${{ number_format($h->cheques_transito, 2) }}</td>
                                <td style="text-align: right; font-weight: 700; color: #ffffff;">${{ number_format($h->saldo_libros, 2) }}</td>
                                <td style="text-align: right; font-weight: 800; color: {{ abs($h->diferencia) <= 0.01 ? '#4ade80' : '#f87171' }};">
                                    ${{ number_format($h->diferencia, 2) }}
                                </td>
                                <td style="text-align: center;">
                                    @if($h->estado === 'CERRADA')
                                        <span style="background: #14532d; color: #4ade80; padding: 3px 8px; border-radius: 999px; font-size: 11px; font-weight: 700;">CERRADA</span>
                                    @else
                                        <span style="background: #1e3a8a; color: #93c5fd; padding: 3px 8px; border-radius: 999px; font-size: 11px; font-weight: 700;">BORRADOR</span>
                                    @endif
                                </td>
                                <td style="text-align: center; white-space: nowrap;">
                                    <a href="{{ route('bancos.conciliacion.pdf', $h->id_conciliacion) }}" style="color: #f87171; font-weight: 700; text-decoration: none; margin-right: 8px;">
                                        <i class="fa-solid fa-file-pdf"></i> PDF
                                    </a>
                                    <a href="{{ route('bancos.conciliacion.excel', $h->id_conciliacion) }}" style="color: #4ade80; font-weight: 700; text-decoration: none;">
                                        <i class="fa-solid fa-file-excel"></i> Excel
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    @else
        <div style="background: #0f172a; color: #cbd5e1; padding: 28px; border-radius: 10px; text-align: center;">
            No hay cuentas bancarias activas para conciliar.
        </div>
    @endif
</div>

@if($estado)
<script>
const saldoLibrosCorte = {{ number_format($estado['saldo_libros_corte'], 2, '.', '') }};

function toggleTodosMovsConc(master) {
    document.querySelectorAll('.chk-mov-conc:not(:disabled)').forEach(chk => {
        chk.checked = master.checked;
    });
    recalcularConciliacionVivo();
}

function recalcularConciliacionVivo() {
    const saldoBanco = parseFloat(document.getElementById('inSaldoBancoExtracto')?.value || '0') || 0;
    let depTrans = 0;
    let chTrans = 0;

    document.querySelectorAll('.chk-mov-conc').forEach(chk => {
        if (!chk.checked) {
            const monto = parseFloat(chk.dataset.monto || '0') || 0;
            if (chk.dataset.tipo === 'INGRESO') {
                depTrans += monto;
            } else {
                chTrans += monto;
            }
        }
    });

    const bancoAjustado = Math.round((saldoBanco + depTrans - chTrans) * 100) / 100;
    const diferencia = Math.round((bancoAjustado - saldoLibrosCorte) * 100) / 100;
    const cuadrada = Math.abs(diferencia) <= 0.01;

    document.getElementById('kpiSaldoBanco').textContent = '$' + saldoBanco.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    document.getElementById('kpiDepTransito').textContent = '+$' + depTrans.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    document.getElementById('kpiChTransito').textContent = '-$' + chTrans.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    document.getElementById('kpiBancoAjustado').textContent = '$' + bancoAjustado.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    document.getElementById('kpiDiferencia').textContent = '$' + diferencia.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

    const card = document.getElementById('cardDiferencia');
    const sub = document.getElementById('kpiDiferenciaSub');
    if (cuadrada) {
        card.style.background = '#ecfdf5';
        card.style.borderColor = '#16a34a';
        document.getElementById('kpiDiferencia').style.color = '#15803d';
        sub.style.color = '#166534';
        sub.textContent = '¡Cuadrado! Guarde avance para cerrar';
    } else {
        card.style.background = '#fef2f2';
        card.style.borderColor = '#dc2626';
        document.getElementById('kpiDiferencia').style.color = '#dc2626';
        sub.style.color = '#b91c1c';
        sub.textContent = 'Pendiente de cuadrar a $0.00';
    }
}
</script>
@endif
@endsection
