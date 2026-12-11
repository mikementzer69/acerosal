@extends('layouts.app')

<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>

@section('content')
@php
    $f = $datos['filtros'];
    $k = $datos['kpis'];
    $tf = $datos['totales_flujo'];
    $exportParams = array_filter([
        'agrupacion'  => $f['agrupacion'],
        'horizonte'   => $f['horizonte'],
        'dias_alerta' => $f['dias_alerta'],
        'id_cliente'  => $f['id_cliente'],
        'id_vendedor' => $f['id_vendedor'],
    ], fn($v) => $v !== null && $v !== '');
@endphp

<style>
    .cf-kpi-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(215px, 1fr));
        gap: 13px;
        margin-bottom: 18px;
    }
    .cf-kpi-card {
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 10px;
        padding: 14px 16px;
        box-shadow: 0 2px 6px rgba(15, 23, 42, 0.05);
    }
    .cf-kpi-lbl {
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        color: #475569;
        letter-spacing: 0.35px;
        margin-bottom: 5px;
    }
    .cf-kpi-val {
        font-size: 21px;
        font-weight: 800;
        color: #0f172a;
    }
    .cf-kpi-sub {
        font-size: 11.5px;
        color: #64748b;
        margin-top: 4px;
    }
    .select2-container--default .select2-selection--single {
        height: 38px !important;
        border: 1px solid #cbd5e1 !important;
        border-radius: 6px !important;
        background-color: #fff !important;
    }
    .select2-container--default .select2-selection--single .select2-selection__rendered {
        line-height: 36px !important;
        color: #0f172a !important;
        font-size: 13px;
    }
    .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 36px !important;
    }
    /* Modal oscuro para registrar promesa */
    .cxc-modal-backdrop {
        display: none;
        position: fixed;
        inset: 0;
        background: rgba(2, 6, 23, 0.75);
        z-index: 100000;
        align-items: center;
        justify-content: center;
        padding: 16px;
    }
    .cxc-modal-box {
        background: #1e293b;
        border: 1px solid #475569;
        border-radius: 12px;
        width: 100%;
        max-width: 580px;
        padding: 22px 24px;
        color: #f8fafc;
        box-shadow: 0 20px 40px rgba(0, 0, 0, 0.55);
    }
    .cxc-modal-box label {
        color: #f1f5f9 !important;
        font-size: 12.5px !important;
        font-weight: 700 !important;
        display: block;
        margin-bottom: 5px;
    }
    .cxc-modal-input {
        width: 100%;
        padding: 9px 11px;
        background: #0f172a;
        color: #ffffff;
        border: 1px solid #475569;
        border-radius: 6px;
        font-size: 13.5px;
    }
</style>

<div class="erp-section" style="max-width: 1380px;">

    {{-- ENCABEZADO --}}
    <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 12px; margin-bottom: 16px;">
        <div>
            <h2 class="erp-title" style="margin-bottom: 4px;">
                <i class="fa-solid fa-chart-line"></i> Cash Flow Proyectado y Alertas de Vencimiento
            </h2>
            <div style="font-size: 13px; color: #334155; font-weight: 600;">
                Estimación de ingresos cruzando <strong>Fechas de Vencimiento</strong> vs. <strong>Promesas de Pago</strong> + Alertas Preventivas
            </div>
        </div>

        <div style="display: flex; gap: 8px; flex-wrap: wrap;">
            <button type="button" onclick="abrirModalPromesa()" class="btn-primary" style="background: #7c3aed; border: none; cursor: pointer;">
                <i class="fa-solid fa-handshake"></i> + Registrar Promesa
            </button>
            <a href="{{ route('cxc.promesas.index') }}" class="btn-primary" style="background: #2563eb;">
                <i class="fa-solid fa-list-check"></i> Bitácora Promesas
            </a>
            <a href="{{ route('cxc.cash_flow.pdf', $exportParams) }}" class="btn-primary" style="background: #dc2626;">
                <i class="fa-solid fa-file-pdf"></i> PDF
            </a>
            <a href="{{ route('cxc.cash_flow.excel', $exportParams) }}" class="btn-primary" style="background: #15803d;">
                <i class="fa-solid fa-file-excel"></i> Excel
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

    {{-- TARJETAS KPI --}}
    <div class="cf-kpi-grid">
        @php
            $unidadHorizonte = $f['agrupacion'] === 'semanal'
                ? ((int)$f['horizonte'] === 1 ? 'Sem.' : 'Sem.')
                : ((int)$f['horizonte'] === 1 ? 'Mes' : 'Meses');
            $opcionesHorizonte = $f['agrupacion'] === 'semanal'
                ? [1 => '1 semana', 2 => '2 semanas', 4 => '4 semanas (1 mes)', 8 => '8 semanas', 12 => '12 semanas']
                : [1 => '1 mes', 2 => '2 meses', 3 => '3 meses', 6 => '6 meses', 12 => '12 meses'];
        @endphp
        <div class="cf-kpi-card" style="border-left: 4px solid #10b981;">
            <div class="cf-kpi-lbl">Cash Flow Proyectado ({{ $f['horizonte'] }} {{ $unidadHorizonte }})</div>
            <div class="cf-kpi-val" style="color: #059669;">${{ number_format($tf['flujo_ajustado'], 2) }}</div>
            <div class="cf-kpi-sub">Teórico por vencimiento: ${{ number_format($tf['teorico_vencimiento'], 2) }}</div>
        </div>

        <div class="cf-kpi-card" style="border-left: 4px solid #7c3aed;">
            <div class="cf-kpi-lbl">Comprometido en Promesas</div>
            <div class="cf-kpi-val" style="color: #6d28d9;">${{ number_format($k['promesas_vigentes_monto'], 2) }}</div>
            <div class="cf-kpi-sub">
                {{ $k['promesas_vigentes_count'] }} activa(s) | Próx. 7d: <strong>${{ number_format($k['promesas_hoy_semana_monto'], 2) }}</strong>
            </div>
        </div>

        <div class="cf-kpi-card" style="border-left: 4px solid #f59e0b;">
            <div class="cf-kpi-lbl">Próximos a Vencer (0 a {{ $f['dias_alerta'] }} días)</div>
            <div class="cf-kpi-val" style="color: #b45309;">${{ number_format($k['proximos_vencer_monto'], 2) }}</div>
            <div class="cf-kpi-sub">
                {{ $k['proximos_vencer_count'] }} factura(s) {{ $k['vencen_hoy_count'] > 0 ? "({$k['vencen_hoy_count']} vencen HOY)" : '' }}
            </div>
        </div>

        <div class="cf-kpi-card" style="border-left: 4px solid #dc2626;">
            <div class="cf-kpi-lbl">Promesas Incumplidas</div>
            <div class="cf-kpi-val" style="color: #b91c1c;">${{ number_format($k['promesas_incumplidas_monto'], 2) }}</div>
            <div class="cf-kpi-sub">
                {{ $k['promesas_incumplidas_count'] }} vencida(s) | Cumplimiento: <strong>{{ $k['tasa_cumplimiento_pct'] }}%</strong>
            </div>
        </div>

        <a href="{{ route('cxc.index', array_filter(['estado' => 'VENCIDAS', 'id_cliente' => $f['id_cliente'], 'id_vendedor' => $f['id_vendedor']])) }}"
           class="cf-kpi-card" style="border-left: 4px solid #dc2626; text-decoration: none; display: block; transition: transform 0.12s;">
            <div class="cf-kpi-lbl" style="color: #b91c1c;">Mora Sin Promesa (En Riesgo)</div>
            <div class="cf-kpi-val" style="color: #991b1b;">${{ number_format($k['mora_sin_promesa_monto'], 2) }}</div>
            <div class="cf-kpi-sub" style="display: flex; justify-content: space-between; align-items: center; gap: 6px;">
                <span>{{ $k['mora_sin_promesa_count'] }} doc(s) vencido(s)</span>
                <span style="color: #dc2626; font-weight: 700;">Ver vencidos &rarr;</span>
            </div>
        </a>
    </div>

    {{-- FILTROS DE ESCENARIO --}}
    <form method="GET" action="{{ route('cxc.cash_flow.index') }}" class="erp-search-form" style="background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 10px; padding: 14px 16px; margin-bottom: 18px;">
        <div class="search-row">
            <div>
                <label>Vista de Flujo:</label>
                <select name="agrupacion" class="search-input" onchange="this.form.submit()">
                    <option value="mensual" {{ $f['agrupacion'] === 'mensual' ? 'selected' : '' }}>Mensual</option>
                    <option value="semanal" {{ $f['agrupacion'] === 'semanal' ? 'selected' : '' }}>Semanal</option>
                </select>
            </div>

            <div>
                <label>Horizonte:</label>
                <select name="horizonte" class="search-input" onchange="this.form.submit()">
                    @foreach($opcionesHorizonte as $hVal => $hLbl)
                        <option value="{{ $hVal }}" {{ (int)$f['horizonte'] === (int)$hVal ? 'selected' : '' }}>
                            {{ $hLbl }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label>Alerta Próximos Vencer:</label>
                <select name="dias_alerta" class="search-input" onchange="this.form.submit()">
                    <option value="7" {{ (int)$f['dias_alerta'] === 7 ? 'selected' : '' }}>Próximos 7 días</option>
                    <option value="15" {{ (int)$f['dias_alerta'] === 15 ? 'selected' : '' }}>Próximos 15 días</option>
                    <option value="30" {{ (int)$f['dias_alerta'] === 30 ? 'selected' : '' }}>Próximos 30 días</option>
                </select>
            </div>

            <div style="min-width: 240px;">
                <label>Cliente:</label>
                <select name="id_cliente" id="filtroCliCf" class="search-input">
                    <option value="">-- Todos los Clientes --</option>
                    @foreach($clientes as $cli)
                        <option value="{{ $cli->id_cliente }}" {{ (int)$f['id_cliente'] === (int)$cli->id_cliente ? 'selected' : '' }}>
                            {{ $cli->codigo }} — {{ $cli->nombre }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label>Vendedor:</label>
                <select name="id_vendedor" class="search-input">
                    <option value="">-- Todos --</option>
                    @foreach($vendedores as $v)
                        <option value="{{ $v->id_usuario }}" {{ (int)$f['id_vendedor'] === (int)$v->id_usuario ? 'selected' : '' }}>
                            {{ trim($v->nombre . ' ' . $v->apellidos) }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label>Filas Tablas:</label>
                <select name="per_page" class="search-input" style="min-width: 80px;" onchange="this.form.submit()">
                    @foreach([10, 15, 25, 50] as $n)
                        <option value="{{ $n }}" {{ (int)$perPage === $n ? 'selected' : '' }}>{{ $n }}</option>
                    @endforeach
                </select>
            </div>

            <button type="submit" class="btn-primary"><i class="fa-solid fa-filter"></i> Actualizar</button>
        </div>
    </form>

    {{-- GRÁFICA COMPARATIVA DE CASH FLOW --}}
    <div style="background: #0f172a; border: 1px solid #334155; border-radius: 12px; padding: 18px 20px; margin-bottom: 18px;">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; margin-bottom: 12px;">
            <h3 style="margin: 0; font-size: 15px; color: #f8fafc;">
                <i class="fa-solid fa-chart-column" style="color: #38bdf8;"></i>
                Curva de Ingresos Estimados ({{ ucfirst($f['agrupacion']) }}): Vencimientos vs. Promesas de Pago
            </h3>
            <span style="font-size: 12px; color: #94a3b8;">
                El Cash Flow Real suma las <strong>Promesas Confirmadas</strong> + el saldo <strong>Vigente por Vencer</strong> (excluyendo mora sin promesa)
            </span>
        </div>
        <div style="position: relative; height: 270px; width: 100%;">
            <canvas id="chartCashFlowCxc"></canvas>
        </div>
    </div>

    {{-- TABLA 1: MATRIZ DE PROYECCIÓN DE FLUJO DE EFECTIVO --}}
    <h3 style="font-size: 16px; color: #0f172a; margin-bottom: 8px;">
        <i class="fa-solid fa-coins"></i> 1. Proyección Estimada de Ingresos ({{ ucfirst($f['agrupacion']) }})
    </h3>
    <div class="erp-table-container" style="margin-bottom: 24px;">
        <table class="erp-table">
            <thead>
                <tr>
                    <th>Período</th>
                    <th>Rango</th>
                    <th style="text-align: right;">Flujo Teórico (Por Vencimiento)</th>
                    <th style="text-align: right;">Comprometido (Promesas Activas)</th>
                    <th style="text-align: right;">Vigente sin Promesa</th>
                    <th style="text-align: right;">Cash Flow Proyectado Real</th>
                    <th style="text-align: right;">Variación vs Teórico</th>
                </tr>
            </thead>
            <tbody>
                @foreach($datos['periodos'] as $p)
                    <tr>
                        <td style="font-weight: 800; color: #ffffff;">{{ $p['etiqueta'] }}</td>
                        <td style="color: #cbd5e1; font-size: 12px;">{{ $p['rango_fmt'] }}</td>
                        <td style="text-align: right; color: #fbbf24; font-weight: 600;">
                            ${{ number_format($p['teorico_vencimiento'], 2) }}
                            <div style="font-size: 10.5px; color: #94a3b8;">{{ $p['cant_docs_vencen'] }} doc(s)</div>
                        </td>
                        <td style="text-align: right; color: #c084fc; font-weight: 700;">
                            ${{ number_format($p['comprometido_promesas'], 2) }}
                            <div style="font-size: 10.5px; color: #cbd5e1;">{{ $p['cant_promesas'] }} promesa(s)</div>
                        </td>
                        <td style="text-align: right; color: #38bdf8; font-weight: 600;">
                            ${{ number_format($p['vigente_sin_promesa'], 2) }}
                        </td>
                        <td style="text-align: right; color: #4ade80; font-weight: 800; font-size: 14.5px;">
                            ${{ number_format($p['flujo_ajustado'], 2) }}
                        </td>
                        <td style="text-align: right; font-weight: 700; color: {{ $p['diferencia'] >= 0 ? '#4ade80' : '#f87171' }};">
                            {{ $p['diferencia'] >= 0 ? '+' : '' }}${{ number_format($p['diferencia'], 2) }}
                        </td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr style="background: #0f172a; color: #ffffff; font-weight: 800;">
                    <td colspan="2" style="padding: 11px;">TOTAL PROYECTADO EN EL HORIZONTE</td>
                    <td style="text-align: right; padding: 11px; color: #fbbf24;">${{ number_format($tf['teorico_vencimiento'], 2) }}</td>
                    <td style="text-align: right; padding: 11px; color: #c084fc;">${{ number_format($tf['comprometido_promesas'], 2) }}</td>
                    <td style="text-align: right; padding: 11px; color: #38bdf8;">${{ number_format($tf['vigente_sin_promesa'], 2) }}</td>
                    <td style="text-align: right; padding: 11px; color: #4ade80; font-size: 15px;">${{ number_format($tf['flujo_ajustado'], 2) }}</td>
                    <td style="text-align: right; padding: 11px; color: {{ $tf['diferencia'] >= 0 ? '#4ade80' : '#f87171' }};">
                        {{ $tf['diferencia'] >= 0 ? '+' : '' }}${{ number_format($tf['diferencia'], 2) }}
                    </td>
                </tr>
            </tfoot>
        </table>
    </div>

    {{-- TABLA 2: ALERTA ROJA — PROMESAS INCUMPLIDAS (Si existen) --}}
    @if($k['promesas_incumplidas_count'] > 0)
        <h3 style="font-size: 16px; color: #b91c1c; margin-bottom: 8px;">
            <i class="fa-solid fa-bell"></i> Alerta Crítica: Promesas de Pago Incumplidas ({{ $k['promesas_incumplidas_count'] }})
        </h3>
        <div class="erp-table-container" style="border: 1.5px solid #ef4444; margin-bottom: 10px;">
            <table class="erp-table">
                <thead>
                    <tr>
                        <th>Fecha Prometida</th>
                        <th>Atraso</th>
                        <th>Documento</th>
                        <th>Cliente</th>
                        <th>Canal / Contacto</th>
                        <th style="text-align: right;">Monto Prometido</th>
                        <th style="text-align: center;">Acciones Rápidas</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($incumplidasPaginadas as $pi)
                        <tr>
                            <td style="color: #fca5a5; font-weight: 700;">{{ $pi['fecha_promesa'] }}</td>
                            <td>
                                <span style="background: #991b1b; color: #fee2e2; padding: 3px 8px; border-radius: 999px; font-size: 11px; font-weight: 700;">
                                    {{ $pi['dias_atraso'] }}d vencida
                                </span>
                            </td>
                            <td>
                                <a href="{{ route('cxc.cuentas.show', $pi['id_cxc']) }}" style="color: #38bdf8; font-weight: 800; text-decoration: none;">
                                    {{ $pi['numero_documento'] }}
                                </a>
                            </td>
                            <td>
                                <strong style="color: #ffffff;">{{ $pi['cliente_nombre'] }}</strong>
                                <div style="font-size: 11.5px; color: #cbd5e1;">
                                    {{ $pi['cliente_codigo'] }} {{ $pi['cliente_telefono'] ? '• Tel: '.$pi['cliente_telefono'] : '' }}
                                </div>
                            </td>
                            <td style="color: #e2e8f0; font-size: 12.5px;">
                                {{ $pi['canal'] }}
                                @if($pi['contacto_cliente']) <div style="color: #93c5fd; font-size: 11px;">{{ $pi['contacto_cliente'] }}</div> @endif
                            </td>
                            <td style="text-align: right; color: #f87171; font-weight: 800;">${{ number_format($pi['monto_prometido'], 2) }}</td>
                            <td style="text-align: center; white-space: nowrap;">
                                <button type="button"
                                        onclick="abrirModalPromesa({{ $pi['id_cxc'] }}, '{{ addslashes($pi['numero_documento'] . ' — ' . $pi['cliente_nombre']) }}', {{ $pi['saldo_factura'] }}, true)"
                                        class="btn-table"
                                        style="background: #d97706; color: #fff; border: none; cursor: pointer; font-size: 11.5px; font-weight: 700;">
                                    <i class="fa-solid fa-calendar-plus"></i> Reprogramar
                                </button>
                                <a href="{{ route('cxc.pagos.create', ['id_cxc' => $pi['id_cxc']]) }}"
                                   class="btn-table"
                                   style="background: #059669; color: #fff; text-decoration: none; font-size: 11.5px; font-weight: 700;">
                                    <i class="fa-solid fa-dollar-sign"></i> Cobrar
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @include('cxc.partials.paginacion', ['paginator' => $incumplidasPaginadas, 'etiqueta' => 'promesas incumplidas'])
    @endif

    {{-- TABLA 3: ALERTAS PREVENTIVAS — PRÓXIMOS A VENCER --}}
    <h3 style="font-size: 16px; color: #0f172a; margin-top: 12px; margin-bottom: 8px;">
        <i class="fa-solid fa-hourglass-half" style="color: #d97706;"></i>
        2. Alertas Preventivas: Facturas Próximas a Vencer (Próximos {{ $f['dias_alerta'] }} días)
    </h3>
    <div class="erp-table-container" style="margin-bottom: 10px;">
        <table class="erp-table">
            <thead>
                <tr>
                    <th>Vencimiento</th>
                    <th style="text-align: center;">Urgencia</th>
                    <th>Documento</th>
                    <th>Cliente</th>
                    <th>Promesa Registrada</th>
                    <th style="text-align: right;">Saldo Pendiente</th>
                    <th style="text-align: center;">Gestión</th>
                </tr>
            </thead>
            <tbody>
                @forelse($vencerPaginados as $pv)
                    <tr>
                        <td style="color: #ffffff; font-weight: 700;">{{ $pv['fecha_vencimiento'] }}</td>
                        <td style="text-align: center;">
                            @if($pv['dias_para_vencer'] === 0)
                                <span style="background: #dc2626; color: #ffffff; padding: 3px 9px; border-radius: 999px; font-size: 11px; font-weight: 800;">
                                    ¡VENCE HOY!
                                </span>
                            @elseif($pv['dias_para_vencer'] <= 3)
                                <span style="background: #f59e0b; color: #111827; padding: 3px 9px; border-radius: 999px; font-size: 11px; font-weight: 800;">
                                    En {{ $pv['dias_para_vencer'] }} día(s)
                                </span>
                            @else
                                <span style="background: #1e3a8a; color: #bfdbfe; padding: 3px 9px; border-radius: 999px; font-size: 11px; font-weight: 700;">
                                    En {{ $pv['dias_para_vencer'] }} días
                                </span>
                            @endif
                        </td>
                        <td>
                            <a href="{{ route('cxc.cuentas.show', $pv['id_cxc']) }}" style="color: #38bdf8; font-weight: 800; text-decoration: none;">
                                {{ $pv['numero_documento'] }}
                            </a>
                            <div style="font-size: 11px; color: #cbd5e1;">Emisión: {{ $pv['fecha_emision'] }}</div>
                        </td>
                        <td>
                            <strong style="color: #ffffff;">{{ $pv['cliente_nombre'] }}</strong>
                            <div style="font-size: 11.5px; color: #93c5fd;">
                                {{ $pv['cliente_codigo'] }}
                                {{ $pv['cliente_telefono'] ? '• Tel: '.$pv['cliente_telefono'] : '' }}
                            </div>
                        </td>
                        <td>
                            @if($pv['promesa_activa'])
                                <span style="background: #064e3b; color: #6ee7b7; border: 1px solid #10b981; padding: 3px 8px; border-radius: 6px; font-size: 11.5px; font-weight: 700;">
                                    <i class="fa-solid fa-handshake"></i> {{ $pv['promesa_activa']['fecha_fmt'] }} (${{ number_format($pv['promesa_activa']['monto'], 2) }})
                                </span>
                            @else
                                <span style="color: #94a3b8; font-size: 12px;">Sin promesa aún</span>
                            @endif
                        </td>
                        <td style="text-align: right; color: #fbbf24; font-weight: 800; font-size: 14px;">
                            ${{ number_format($pv['saldo_pendiente'], 2) }}
                        </td>
                        <td style="text-align: center; white-space: nowrap;">
                            <button type="button"
                                    onclick="abrirModalPromesa({{ $pv['id_cxc'] }}, '{{ addslashes($pv['numero_documento'] . ' — ' . $pv['cliente_nombre']) }}', {{ $pv['saldo_pendiente'] }}, false, '{{ $pv['fecha_venc_iso'] }}')"
                                    class="btn-table"
                                    style="background: #7c3aed; color: #fff; border: none; cursor: pointer; font-size: 11.5px; font-weight: 700;">
                                <i class="fa-solid fa-handshake"></i> Promesa
                            </button>
                            <a href="{{ route('cxc.pagos.create', ['id_cxc' => $pv['id_cxc']]) }}"
                               class="btn-table"
                               style="background: #059669; color: #fff; text-decoration: none; font-size: 11.5px; font-weight: 700;">
                                <i class="fa-solid fa-dollar-sign"></i> Cobrar
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" style="text-align: center; padding: 20px; color: #86efac; font-weight: 600;">
                            <i class="fa-solid fa-circle-check"></i> No hay facturas próximas a vencer en los próximos {{ $f['dias_alerta'] }} días.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('cxc.partials.paginacion', ['paginator' => $vencerPaginados, 'etiqueta' => 'facturas próximas a vencer'])

    {{-- TABLA 4: AGENDA ACTIVA DE PROMESAS DE PAGO --}}
    <h3 style="font-size: 16px; color: #0f172a; margin-top: 12px; margin-bottom: 8px;">
        <i class="fa-solid fa-calendar-check" style="color: #7c3aed;"></i>
        3. Agenda de Promesas de Pago Activas (Cobros Comprometidos)
    </h3>
    <div class="erp-table-container" style="margin-bottom: 10px;">
        <table class="erp-table">
            <thead>
                <tr>
                    <th>Fecha Prometida</th>
                    <th>Documento</th>
                    <th>Cliente</th>
                    <th>Canal / Contacto</th>
                    <th>Notas</th>
                    <th style="text-align: right;">Monto Prometido</th>
                    <th style="text-align: center;">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse($agendaPaginada as $pa)
                    <tr>
                        <td style="font-weight: 800; color: {{ $pa['dias_faltan'] === 0 ? '#4ade80' : '#ffffff' }};">
                            {{ $pa['fecha_promesa'] }}
                            @if($pa['dias_faltan'] === 0)
                                <span style="background: #16a34a; color: #fff; padding: 2px 6px; border-radius: 4px; font-size: 10px; margin-left: 4px;">HOY</span>
                            @else
                                <div style="font-size: 11px; color: #93c5fd;">En {{ $pa['dias_faltan'] }} día(s)</div>
                            @endif
                        </td>
                        <td>
                            <a href="{{ route('cxc.cuentas.show', $pa['id_cxc']) }}" style="color: #38bdf8; font-weight: 800; text-decoration: none;">
                                {{ $pa['numero_documento'] }}
                            </a>
                        </td>
                        <td>
                            <strong style="color: #ffffff;">{{ $pa['cliente_nombre'] }}</strong>
                            <div style="font-size: 11.5px; color: #cbd5e1;">
                                {{ $pa['cliente_codigo'] }} {{ $pa['cliente_telefono'] ? '• Tel: '.$pa['cliente_telefono'] : '' }}
                            </div>
                        </td>
                        <td style="color: #e2e8f0; font-size: 12.5px;">
                            {{ $pa['canal'] }}
                            @if($pa['contacto_cliente'])
                                <div style="color: #93c5fd; font-size: 11px;">{{ $pa['contacto_cliente'] }}</div>
                            @endif
                        </td>
                        <td style="color: #cbd5e1; font-size: 12px;">{{ $pa['observaciones'] ?: '---' }}</td>
                        <td style="text-align: right; color: #4ade80; font-weight: 800; font-size: 14px;">
                            ${{ number_format($pa['monto_prometido'], 2) }}
                        </td>
                        <td style="text-align: center; white-space: nowrap;">
                            <a href="{{ route('cxc.pagos.create', ['id_cxc' => $pa['id_cxc']]) }}"
                               class="btn-table"
                               style="background: #059669; color: #fff; text-decoration: none; font-size: 11.5px; font-weight: 700;">
                                <i class="fa-solid fa-dollar-sign"></i> Aplicar Cobro
                            </a>
                            <form method="POST" action="{{ route('cxc.promesas.cancelar', $pa['id_promesa']) }}" style="display: inline;"
                                  onsubmit="return confirm('¿Cancelar esta promesa de pago?');">
                                @csrf
                                <button type="submit" class="btn-table btn-delete" title="Cancelar Promesa" style="font-size: 11.5px;">
                                    <i class="fa-solid fa-xmark"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" style="text-align: center; padding: 20px; color: #94a3b8;">
                            Aún no hay promesas de pago activas registradas. Use el botón <strong>+ Registrar Promesa</strong> para agendar compromisos de cobro.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('cxc.partials.paginacion', ['paginator' => $agendaPaginada, 'etiqueta' => 'promesas activas'])

</div>

{{-- MODAL RÁPIDO PARA REGISTRAR / REPROGRAMAR PROMESA DE PAGO --}}
<div id="modalPromesaPago" class="cxc-modal-backdrop">
    <div class="cxc-modal-box">
        <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #334155; padding-bottom: 10px; margin-bottom: 14px;">
            <h3 style="margin: 0; font-size: 17px; color: #38bdf8;">
                <i class="fa-solid fa-handshake"></i> <span id="tituloModalPromesa">Registrar Promesa de Pago</span>
            </h3>
            <button type="button" onclick="cerrarModalPromesa()" style="background: none; border: none; color: #94a3b8; font-size: 20px; cursor: pointer;">&times;</button>
        </div>

        <form method="POST" action="{{ route('cxc.promesas.store') }}">
            @csrf

            <div id="bloqueSelectFacturaModal" style="margin-bottom: 14px;">
                <label>Documento / Factura Pendiente *</label>
                <select name="id_cxc" id="selCuentaPromesaModal" class="cxc-modal-input" required>
                    <option value="">-- Seleccione factura con saldo abierto --</option>
                    @foreach($cuentasAbiertas as $ca)
                        <option value="{{ $ca->id_cxc }}"
                                data-saldo="{{ number_format((float)$ca->saldo_pendiente, 2, '.', '') }}"
                                data-venc="{{ $ca->fecha_vencimiento?->toDateString() }}">
                            {{ $ca->numero_documento }} — {{ $ca->cliente?->nombre }} (Saldo: ${{ number_format($ca->saldo_pendiente, 2) }} | Vence: {{ $ca->fecha_vencimiento?->format('d/m/Y') }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div id="lblFacturaFijaModal" style="display: none; background: #0f172a; border: 1px solid #3b82f6; padding: 10px 12px; border-radius: 8px; margin-bottom: 14px; font-size: 13px; color: #93c5fd; font-weight: 700;"></div>

            <div style="display: flex; gap: 14px; flex-wrap: wrap; margin-bottom: 14px;">
                <div style="flex: 1; min-width: 170px;">
                    <label>Fecha Prometida de Pago *</label>
                    <input type="date" name="fecha_promesa" id="inFechaPromesaModal" value="{{ now()->addDays(3)->toDateString() }}" class="cxc-modal-input" required>
                </div>
                <div style="flex: 1; min-width: 170px;">
                    <label>Monto Prometido ($) *</label>
                    <input type="number" step="0.01" min="0.01" name="monto_prometido" id="inMontoPromesaModal" placeholder="0.00" class="cxc-modal-input" style="color: #4ade80; font-weight: 800;" required>
                </div>
            </div>

            <div style="display: flex; gap: 14px; flex-wrap: wrap; margin-bottom: 14px;">
                <div style="flex: 1; min-width: 160px;">
                    <label>Medio / Canal *</label>
                    <select name="canal" class="cxc-modal-input">
                        @foreach($canales as $cod => $txt)
                            <option value="{{ $cod }}">{{ $txt }}</option>
                        @endforeach
                    </select>
                </div>
                <div style="flex: 1.3; min-width: 200px;">
                    <label>Contacto del Cliente</label>
                    <input type="text" name="contacto_cliente" placeholder="Con quién se acordó el pago..." class="cxc-modal-input">
                </div>
            </div>

            <div style="margin-bottom: 12px;">
                <label>Observaciones / Acuerdo</label>
                <textarea name="observaciones" rows="2" placeholder="Ej. Confirmó transferencia para el viernes por la tarde..." class="cxc-modal-input"></textarea>
            </div>

            <div style="margin-bottom: 16px; display: flex; align-items: center; gap: 8px;">
                <input type="checkbox" name="reemplazar_anteriores" id="chkReemplazarProm" value="1" checked>
                <label for="chkReemplazarProm" style="margin: 0 !important; cursor: pointer; font-weight: 600 !important; color: #cbd5e1 !important;">
                    Reemplazar/reprogramar promesas anteriores abiertas de esta misma factura
                </label>
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 10px; border-top: 1px solid #334155; padding-top: 14px;">
                <button type="button" onclick="cerrarModalPromesa()" class="btn-secondary" style="padding: 9px 16px;">Cancelar</button>
                <button type="submit" class="btn-primary" style="background: #059669; padding: 9px 20px;">
                    <i class="fa-solid fa-save"></i> Guardar Promesa
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function abrirModalPromesa(idCxc = null, etiquetaDoc = '', saldo = null, esReprogramacion = false, fechaSugerida = null) {
    const modal = document.getElementById('modalPromesaPago');
    const sel = document.getElementById('selCuentaPromesaModal');
    const lblFija = document.getElementById('lblFacturaFijaModal');
    const bloqueSel = document.getElementById('bloqueSelectFacturaModal');
    const inMonto = document.getElementById('inMontoPromesaModal');
    const inFecha = document.getElementById('inFechaPromesaModal');
    const chkReemp = document.getElementById('chkReemplazarProm');

    document.getElementById('tituloModalPromesa').innerText = esReprogramacion
        ? 'Reprogramar Promesa de Pago'
        : 'Registrar Promesa de Pago';

    if (idCxc) {
        // Asegurar que exista el option en el select
        if (!sel.querySelector(`option[value="${idCxc}"]`)) {
            const opt = document.createElement('option');
            opt.value = idCxc;
            opt.text = etiquetaDoc;
            sel.appendChild(opt);
        }
        sel.value = idCxc;
        bloqueSel.style.display = 'none';
        lblFija.style.display = 'block';
        lblFija.innerHTML = `<i class="fa-solid fa-file-invoice-dollar"></i> ${etiquetaDoc} (Saldo: $${Number(saldo || 0).toFixed(2)})`;
        if (saldo !== null) inMonto.value = Number(saldo).toFixed(2);
    } else {
        sel.value = '';
        bloqueSel.style.display = 'block';
        lblFija.style.display = 'none';
        inMonto.value = '';
    }

    if (fechaSugerida) {
        inFecha.value = fechaSugerida;
    }
    chkReemp.checked = true;
    modal.style.display = 'flex';
}

function cerrarModalPromesa() {
    document.getElementById('modalPromesaPago').style.display = 'none';
}

$(document).ready(function() {
    $('#filtroCliCf').select2({ placeholder: '-- Todos los Clientes --', allowClear: true, width: '100%' });

    document.getElementById('selCuentaPromesaModal').addEventListener('change', function() {
        const opt = this.options[this.selectedIndex];
        if (opt && opt.dataset.saldo) {
            document.getElementById('inMontoPromesaModal').value = opt.dataset.saldo;
        }
        if (opt && opt.dataset.venc && opt.dataset.venc >= '{{ now()->toDateString() }}') {
            document.getElementById('inFechaPromesaModal').value = opt.dataset.venc;
        }
    });

    // Renderizar Gráfica Chart.js
    const periodos = @json($datos['periodos']);
    const ctx = document.getElementById('chartCashFlowCxc');
    if (ctx && periodos.length > 0 && typeof Chart !== 'undefined') {
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: periodos.map(p => p.etiqueta),
                datasets: [
                    {
                        label: 'Comprometido (Promesas de Pago)',
                        data: periodos.map(p => p.comprometido_promesas),
                        backgroundColor: '#a855f7',
                        borderRadius: 5,
                        stack: 'realista'
                    },
                    {
                        label: 'Vigente por Vencer (Sin Promesa)',
                        data: periodos.map(p => p.vigente_sin_promesa),
                        backgroundColor: '#10b981',
                        borderRadius: 5,
                        stack: 'realista'
                    },
                    {
                        type: 'line',
                        label: 'Flujo Teórico (Solo Fechas Vencimiento)',
                        data: periodos.map(p => p.teorico_vencimiento),
                        borderColor: '#fbbf24',
                        backgroundColor: '#fbbf24',
                        borderWidth: 2.5,
                        tension: 0.25,
                        pointRadius: 4
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { labels: { color: '#e2e8f0', font: { size: 12 } } }
                },
                scales: {
                    x: {
                        stacked: true,
                        ticks: { color: '#cbd5e1' },
                        grid: { display: false }
                    },
                    y: {
                        stacked: true,
                        ticks: {
                            color: '#94a3b8',
                            callback: val => '$' + Number(val).toLocaleString()
                        },
                        grid: { color: '#1e293b' }
                    }
                }
            }
        });
    }
});
</script>
@endsection
