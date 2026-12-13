@extends('layouts.app')

<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

@section('content')
<style>
    .cxc-kpi-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
        gap: 14px;
        margin-bottom: 18px;
    }
    .cxc-kpi-card {
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 10px;
        padding: 15px 18px;
        box-shadow: 0 2px 6px rgba(15, 23, 42, 0.05);
    }
    .cxc-kpi-title {
        font-size: 12px;
        font-weight: 700;
        text-transform: uppercase;
        color: #475569;
        letter-spacing: 0.4px;
        margin-bottom: 6px;
    }
    .cxc-kpi-val {
        font-size: 22px;
        font-weight: 800;
        color: #0f172a;
    }
    .cxc-kpi-sub {
        font-size: 12px;
        color: #64748b;
        margin-top: 4px;
    }
    .badge-mora-ok {
        background: #dcfce7;
        color: #166534;
        padding: 3px 8px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 700;
        white-space: nowrap;
    }
    .badge-mora-warn {
        background: #fef3c7;
        color: #92400e;
        padding: 3px 8px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 700;
        white-space: nowrap;
    }
    .badge-mora-danger {
        background: #fee2e2;
        color: #991b1b;
        padding: 3px 8px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 700;
        white-space: nowrap;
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
</style>

<div class="erp-section" style="max-width: 1380px;">

    {{-- ENCABEZADO Y ACCIONES RÁPIDAS --}}
    <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 12px; margin-bottom: 16px;">
        <div>
            <h2 class="erp-title" style="margin-bottom: 4px;">
                <i class="fa-solid fa-hand-holding-dollar"></i> Cuentas por Cobrar — Cartera de Clientes
            </h2>
            <div style="font-size: 13px; color: #334155; font-weight: 600;">
                Control de facturas a crédito (DTE / Saldos Iniciales), vencimientos, mora y aplicación de cobros
            </div>
        </div>

        <div style="display: flex; gap: 8px; flex-wrap: wrap; align-items: center;">
            <a href="{{ route('cxc.pagos.create') }}" class="btn-primary" style="background: #059669; display: inline-flex; align-items: center; gap: 6px;">
                <i class="fa-solid fa-cash-register"></i> Registrar Cobro
            </a>
            <a href="{{ route('cxc.cargos.create') }}" class="btn-primary" style="background: #2563eb; display: inline-flex; align-items: center; gap: 6px;">
                <i class="fa-solid fa-file-circle-plus"></i> Saldo Inicial / Cargo
            </a>
            <a href="{{ route('cxc.cargos.importar') }}" class="btn-primary" style="background: #0d9488; display: inline-flex; align-items: center; gap: 6px;">
                <i class="fa-solid fa-file-excel"></i> Carga Masiva Excel
            </a>
            <a href="{{ route('cxc.reportes.antiguedad') }}" class="btn-primary" style="background: #475569; display: inline-flex; align-items: center; gap: 6px;">
                <i class="fa-solid fa-clock-rotate-left"></i> Antigüedad de Saldos
            </a>
            <a href="{{ route('cxc.cash_flow.index') }}" class="btn-primary" style="background: #7c3aed; display: inline-flex; align-items: center; gap: 6px;">
                <i class="fa-solid fa-chart-line"></i> Cash Flow y Alertas
            </a>
            <button type="button" onclick="document.getElementById('panelSyncDte').style.display = document.getElementById('panelSyncDte').style.display === 'none' ? 'block' : 'none';"
                    class="btn-primary" style="background: #0284c7; display: inline-flex; align-items: center; gap: 6px; border: none; cursor: pointer;">
                <i class="fa-solid fa-rotate"></i> Sincronizar DTE
            </button>
        </div>
    </div>

    {{-- ALERTAS --}}
    @if(session('success'))
        <div style="background: #dcfce7; border: 1px solid #16a34a; color: #14532d; padding: 12px 16px; border-radius: 8px; margin-bottom: 15px; font-weight: 600; font-size: 13.5px;">
            <i class="fa-solid fa-circle-check"></i> {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div style="background: #fee2e2; border: 1px solid #dc2626; color: #7f1d1d; padding: 12px 16px; border-radius: 8px; margin-bottom: 15px; font-weight: 600; font-size: 13.5px;">
            <i class="fa-solid fa-triangle-exclamation"></i> {{ session('error') }}
        </div>
    @endif

    {{-- PANEL DESPLEGABLE DE SINCRONIZACIÓN DTE --}}
    <div id="panelSyncDte" style="display: none; background: #eff6ff; border: 1px solid #93c5fd; border-radius: 10px; padding: 14px 18px; margin-bottom: 16px;">
        <form method="POST" action="{{ route('cxc.sincronizar_dte') }}" style="display: flex; align-items: flex-end; gap: 14px; flex-wrap: wrap; margin: 0;">
            @csrf
            <div>
                <label style="color: #1e3a8a !important;">Desde Fecha DTE:</label>
                <input type="date" name="sync_inicio" value="2025-01-01" class="search-input" required>
            </div>
            <div>
                <label style="color: #1e3a8a !important;">Hasta Fecha DTE:</label>
                <input type="date" name="sync_fin" value="{{ now()->toDateString() }}" class="search-input" required>
            </div>
            <div style="display: flex; align-items: center; gap: 6px; padding-bottom: 8px;">
                <input type="checkbox" name="incluir_pendientes" id="chkSyncPendientes" value="1">
                <label for="chkSyncPendientes" style="color: #1e3a8a !important; margin: 0 !important; cursor: pointer; font-size: 12.5px;">
                    Incluir DTE en estado PENDIENTE (Pruebas)
                </label>
            </div>
            <button type="submit" class="btn-primary" style="background: #1d4ed8;">
                <i class="fa-solid fa-cloud-arrow-down"></i> Importar Ventas a Crédito y Notas de Crédito DTE
            </button>
            <span style="font-size: 12px; color: #1e40af;">
                Importa automáticamente DTEs con Condición = Crédito (2), aplica Notas de Crédito (05) y procesa invalidaciones sin duplicar.
            </span>
        </form>
    </div>

    {{-- TARJETAS KPI (CLICABLES PARA FILTRAR CARTERA AL INSTANTE) --}}
    @php
        $baseQueryEstado = request()->except(['estado', 'page']);
    @endphp
    <div class="cxc-kpi-grid">
        <a href="{{ route('cxc.index', array_merge($baseQueryEstado, ['estado' => 'ABIERTAS'])) }}"
           class="cxc-kpi-card" style="border-left: 4px solid #2563eb; text-decoration: none; display: block; {{ $estadoFiltro === 'ABIERTAS' ? 'box-shadow: 0 0 0 2px #2563eb;' : '' }}">
            <div class="cxc-kpi-title">Total Cartera por Cobrar</div>
            <div class="cxc-kpi-val">${{ number_format($kpis['cartera_total'], 2) }}</div>
            <div class="cxc-kpi-sub" style="display: flex; justify-content: space-between; align-items: center;">
                <span>{{ $kpis['docs_abiertos'] }} documento(s) abiertos</span>
                <span style="color: #2563eb; font-weight: 700;">Ver &rarr;</span>
            </div>
        </a>

        <a href="{{ route('cxc.index', array_merge($baseQueryEstado, ['estado' => 'AL_DIA'])) }}"
           class="cxc-kpi-card" style="border-left: 4px solid #16a34a; text-decoration: none; display: block; {{ $estadoFiltro === 'AL_DIA' ? 'box-shadow: 0 0 0 2px #16a34a;' : '' }}">
            <div class="cxc-kpi-title">Cartera Vigente (Al Día)</div>
            <div class="cxc-kpi-val" style="color: #15803d;">${{ number_format($kpis['cartera_vigente'], 2) }}</div>
            <div class="cxc-kpi-sub" style="display: flex; justify-content: space-between; align-items: center;">
                <span>Dentro del plazo otorgado</span>
                <span style="color: #15803d; font-weight: 700;">Filtrar &rarr;</span>
            </div>
        </a>

        <a href="{{ route('cxc.index', array_merge($baseQueryEstado, ['estado' => 'VENCIDAS'])) }}"
           class="cxc-kpi-card" style="border-left: 4px solid #dc2626; text-decoration: none; display: block; {{ $estadoFiltro === 'VENCIDAS' ? 'background: #fef2f2; box-shadow: 0 0 0 2px #dc2626;' : '' }}">
            <div class="cxc-kpi-title" style="color: #b91c1c;">Cartera Vencida (En Mora)</div>
            <div class="cxc-kpi-val" style="color: #b91c1c;">${{ number_format($kpis['cartera_vencida'], 2) }}</div>
            <div class="cxc-kpi-sub" style="display: flex; justify-content: space-between; align-items: center;">
                <span>{{ $kpis['docs_vencidos'] }} doc(s) | {{ $kpis['clientes_mora'] }} cli. ({{ $kpis['porcentaje_vencida'] }}%)</span>
                <span style="color: #dc2626; font-weight: 800;">Ver vencidos &rarr;</span>
            </div>
        </a>

        <div class="cxc-kpi-card" style="border-left: 4px solid #0d9488;">
            <div class="cxc-kpi-title">Recuperado Este Mes</div>
            <div class="cxc-kpi-val" style="color: #0f766e;">${{ number_format($kpis['cobrado_mes'], 2) }}</div>
            <div class="cxc-kpi-sub">
                <a href="{{ route('cxc.pagos.index') }}" style="color: #0284c7; text-decoration: none; font-weight: 700;">
                    Ver recibos del mes &rarr;
                </a>
            </div>
        </div>
    </div>

    {{-- BOTONES DE ACCESO RÁPIDO POR ESTADO --}}
    <div style="display: flex; gap: 8px; flex-wrap: wrap; align-items: center; margin-bottom: 12px;">
        <span style="font-size: 12px; font-weight: 700; color: #475569; margin-right: 4px;">Filtro rápido:</span>

        <a href="{{ route('cxc.index', array_merge($baseQueryEstado, ['estado' => 'ABIERTAS'])) }}"
           style="text-decoration: none; padding: 6px 14px; border-radius: 999px; font-size: 12.5px; font-weight: 700; border: 1px solid #2563eb; {{ $estadoFiltro === 'ABIERTAS' ? 'background: #2563eb; color: #ffffff;' : 'background: #ffffff; color: #1e40af;' }}">
            <i class="fa-solid fa-folder-open"></i> Abiertas ({{ $kpis['docs_abiertos'] }})
        </a>

        <a href="{{ route('cxc.index', array_merge($baseQueryEstado, ['estado' => 'VENCIDAS'])) }}"
           style="text-decoration: none; padding: 6px 14px; border-radius: 999px; font-size: 12.5px; font-weight: 800; border: 1px solid #dc2626; {{ $estadoFiltro === 'VENCIDAS' ? 'background: #dc2626; color: #ffffff;' : 'background: #fef2f2; color: #b91c1c;' }}">
            <i class="fa-solid fa-triangle-exclamation"></i> Solo Vencidos ({{ $kpis['docs_vencidos'] }})
        </a>

        <a href="{{ route('cxc.index', array_merge($baseQueryEstado, ['estado' => 'AL_DIA'])) }}"
           style="text-decoration: none; padding: 6px 14px; border-radius: 999px; font-size: 12.5px; font-weight: 700; border: 1px solid #16a34a; {{ $estadoFiltro === 'AL_DIA' ? 'background: #16a34a; color: #ffffff;' : 'background: #f0fdf4; color: #166534;' }}">
            <i class="fa-solid fa-circle-check"></i> Al Día ({{ max(0, $kpis['docs_abiertos'] - $kpis['docs_vencidos']) }})
        </a>

        <a href="{{ route('cxc.index', array_merge($baseQueryEstado, ['estado' => 'PAGADA'])) }}"
           style="text-decoration: none; padding: 6px 14px; border-radius: 999px; font-size: 12.5px; font-weight: 700; border: 1px solid #475569; {{ $estadoFiltro === 'PAGADA' ? 'background: #475569; color: #ffffff;' : 'background: #ffffff; color: #334155;' }}">
            <i class="fa-solid fa-check-double"></i> Pagadas
        </a>

        <a href="{{ route('cxc.index', array_merge($baseQueryEstado, ['estado' => 'TODAS'])) }}"
           style="text-decoration: none; padding: 6px 14px; border-radius: 999px; font-size: 12.5px; font-weight: 700; border: 1px solid #94a3b8; {{ $estadoFiltro === 'TODAS' ? 'background: #0f172a; color: #ffffff;' : 'background: #ffffff; color: #475569;' }}">
            Todas
        </a>
    </div>

    {{-- FILTROS DE CARTERA --}}
    <form method="GET" action="{{ route('cxc.index') }}" class="erp-search-form" style="background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 10px; padding: 14px 16px; margin-bottom: 16px;">
        <div class="search-row">
            <div>
                <label>Estado de Cartera:</label>
                <select name="estado" class="search-input" style="min-width: 175px;">
                    <option value="ABIERTAS" {{ $estadoFiltro === 'ABIERTAS' ? 'selected' : '' }}>Abiertas (Pendientes + Parcial)</option>
                    <option value="VENCIDAS" {{ $estadoFiltro === 'VENCIDAS' ? 'selected' : '' }}>Solo Vencidas (En Mora)</option>
                    <option value="AL_DIA" {{ $estadoFiltro === 'AL_DIA' ? 'selected' : '' }}>Solo Vigentes (Al Día)</option>
                    <option value="PAGADA" {{ $estadoFiltro === 'PAGADA' ? 'selected' : '' }}>Pagadas / Liquidadas</option>
                    <option value="ANULADA" {{ $estadoFiltro === 'ANULADA' ? 'selected' : '' }}>Anuladas</option>
                    <option value="TODAS" {{ $estadoFiltro === 'TODAS' ? 'selected' : '' }}>Todas</option>
                </select>
            </div>

            <div style="min-width: 260px;">
                <label>Cliente:</label>
                <select name="id_cliente" id="filtroCliente" class="search-input">
                    <option value="">-- Todos los Clientes --</option>
                    @foreach($clientes as $cli)
                        <option value="{{ $cli->id_cliente }}" {{ (string)request('id_cliente') === (string)$cli->id_cliente ? 'selected' : '' }}>
                            {{ $cli->nombre }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label>Tipo Doc:</label>
                <select name="tipo_dte" class="search-input" style="min-width: 150px;">
                    <option value="">-- Todos --</option>
                    @foreach($tiposDocumento as $cod => $lbl)
                        <option value="{{ $cod }}" {{ request('tipo_dte') === (string)$cod ? 'selected' : '' }}>{{ $cod }} - {{ $lbl }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label>Vendedor:</label>
                <select name="id_vendedor" class="search-input" style="min-width: 165px;">
                    <option value="">-- Todos --</option>
                    @foreach($vendedores as $v)
                        <option value="{{ $v->id_usuario }}" {{ (string)request('id_vendedor') === (string)$v->id_usuario ? 'selected' : '' }}>
                            {{ trim($v->nombre . ' ' . $v->apellidos) }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label>N° Doc / Control:</label>
                <input type="text" name="busqueda" value="{{ request('busqueda') }}" class="search-input" placeholder="Ej. CCF 135, INI-..." style="width: 150px;">
            </div>

            <div>
                <label>Ordenar por:</label>
                <select name="orden" class="search-input" style="min-width: 195px;" onchange="this.form.submit()">
                    <option value="cliente_fecha" {{ ($orden ?? 'cliente_fecha') === 'cliente_fecha' ? 'selected' : '' }}>Cliente (A–Z) y Fecha ↑</option>
                    <option value="vencimiento" {{ ($orden ?? '') === 'vencimiento' ? 'selected' : '' }}>Más Vencidas / Urgentes ↑</option>
                    <option value="mayor_saldo" {{ ($orden ?? '') === 'mayor_saldo' ? 'selected' : '' }}>Mayor Saldo Pendiente ↓</option>
                    <option value="emision_desc" {{ ($orden ?? '') === 'emision_desc' ? 'selected' : '' }}>Emisión Más Reciente ↓</option>
                </select>
            </div>

            <div>
                <label>Mostrar:</label>
                <select name="per_page" class="search-input" style="min-width: 85px;" onchange="this.form.submit()">
                    @foreach([10, 15, 25, 50, 100] as $n)
                        <option value="{{ $n }}" {{ (int)($perPage ?? 15) === $n ? 'selected' : '' }}>{{ $n }} filas</option>
                    @endforeach
                </select>
            </div>

            <button type="submit" class="btn-primary">
                <i class="fa-solid fa-filter"></i> Filtrar
            </button>

            <a href="{{ route('cxc.index') }}" class="btn-secondary">
                <i class="fa-solid fa-eraser"></i> Limpiar
            </a>
        </div>
    </form>

    {{-- TABLA DE FACTURAS / DOCUMENTOS POR COBRAR --}}
    <div class="erp-table-container">
        <table class="erp-table">
            <thead>
                <tr>
                    <th>Documento</th>
                    <th>Cliente</th>
                    <th>Emisión</th>
                    <th>Vencimiento</th>
                    <th style="text-align: center;">Mora / Plazo</th>
                    <th style="text-align: right;">Original</th>
                    <th style="text-align: right;">Abonos / NC</th>
                    <th style="text-align: right;">Saldo Pendiente</th>
                    <th style="text-align: center;">Estado</th>
                    <th style="text-align: center; width: 155px;">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse($cuentas as $c)
                    @php
                        $mora = $c->dias_mora;
                        $abonadoTotal = round((float)$c->monto_abonado + (float)$c->monto_notas_credito, 2);
                    @endphp
                    <tr style="{{ $c->estado === 'ANULADA' ? 'opacity: 0.55;' : '' }}">
                        <td>
                            <a href="{{ route('cxc.cuentas.show', $c->id_cxc) }}" style="font-weight: 800; color: #38bdf8; text-decoration: none; font-size: 14px;">
                                {{ $c->numero_documento }}
                            </a>
                            <div style="font-size: 11.5px; color: #cbd5e1; margin-top: 2px;">
                                {{ $c->origen }} {{ $c->dte_numero_control ? '• ' . $c->dte_numero_control : '' }}
                            </div>
                        </td>
                        <td>
                            <div style="font-weight: 700; color: #ffffff; font-size: 13.5px;">
                                {{ $c->cliente?->nombre ?? 'Cliente #' . $c->id_cliente }}
                            </div>
                            <div style="font-size: 12px; color: #93c5fd; margin-top: 2px;">
                                {{ $c->cliente?->codigo ?? '' }}
                                @if($c->vendedor)
                                    &nbsp;|&nbsp; <span style="color: #cbd5e1;"><i class="fa-solid fa-user-tag"></i> {{ trim($c->vendedor->nombre . ' ' . $c->vendedor->apellidos) }}</span>
                                @endif
                            </div>
                        </td>
                        <td style="color: #f1f5f9;">{{ $c->fecha_emision?->format('d/m/Y') }}</td>
                        <td style="font-weight: 700; color: #ffffff;">{{ $c->fecha_vencimiento?->format('d/m/Y') }}</td>
                        <td style="text-align: center;">
                            @php
                                $diasVencer = $c->diasParaVencer();
                                $promActiva = $c->relationLoaded('promesasActivas') ? $c->promesasActivas->first() : null;
                            @endphp
                            @if($c->estado === 'PAGADA')
                                <span class="badge-mora-ok">Liquidada</span>
                            @elseif($c->estado === 'ANULADA')
                                <span style="font-size: 11px; color: #cbd5e1;">Anulada</span>
                            @elseif($mora > 30)
                                <span class="badge-mora-danger"><i class="fa-solid fa-circle-exclamation"></i> {{ $mora }} días mora</span>
                            @elseif($mora > 0)
                                <span class="badge-mora-warn">{{ $mora }} días mora</span>
                            @elseif($diasVencer >= 0 && $diasVencer <= 7)
                                <span style="background: #fef08a; color: #854d0e; padding: 3px 8px; border-radius: 999px; font-size: 11px; font-weight: 800; white-space: nowrap;">
                                    {{ $diasVencer === 0 ? '¡Vence HOY!' : "Vence en {$diasVencer}d" }}
                                </span>
                            @else
                                <span class="badge-mora-ok">Al día ({{ $c->dias_credito }}d)</span>
                            @endif

                            @if($promActiva && !in_array($c->estado, ['PAGADA', 'ANULADA']))
                                <div style="margin-top: 4px; font-size: 11px; color: #c084fc; font-weight: 700;">
                                    <i class="fa-solid fa-handshake"></i> {{ $promActiva->fecha_promesa?->format('d/m') }} (${{ number_format($promActiva->monto_restante, 2) }})
                                </div>
                            @endif
                        </td>
                        <td style="text-align: right; color: #f8fafc; font-weight: 600;">${{ number_format($c->monto_original, 2) }}</td>
                        <td style="text-align: right; color: #4ade80; font-weight: 700;">${{ number_format($abonadoTotal, 2) }}</td>
                        <td style="text-align: right; font-weight: 800; font-size: 14px; color: {{ $c->saldo_pendiente > 0 ? ($mora > 0 ? '#f87171' : '#fbbf24') : '#4ade80' }};">
                            ${{ number_format($c->saldo_pendiente, 2) }}
                        </td>
                        <td style="text-align: center;">
                            @if($c->estado === 'PENDIENTE')
                                <span style="background: #fef3c7; color: #92400e; padding: 3px 8px; border-radius: 6px; font-size: 11px; font-weight: 700;">PENDIENTE</span>
                            @elseif($c->estado === 'PARCIAL')
                                <span style="background: #dbeafe; color: #1e40af; padding: 3px 8px; border-radius: 6px; font-size: 11px; font-weight: 700;">PARCIAL</span>
                            @elseif($c->estado === 'PAGADA')
                                <span style="background: #dcfce7; color: #166534; padding: 3px 8px; border-radius: 6px; font-size: 11px; font-weight: 700;">PAGADA</span>
                            @else
                                <span style="background: #e2e8f0; color: #475569; padding: 3px 8px; border-radius: 6px; font-size: 11px; font-weight: 700;">ANULADA</span>
                            @endif
                        </td>
                        <td style="text-align: center; white-space: nowrap;">
                            @if(!in_array($c->estado, ['PAGADA', 'ANULADA']) && $c->saldo_pendiente > 0)
                                <a href="{{ route('cxc.pagos.create', ['id_cxc' => $c->id_cxc]) }}"
                                   class="btn-table"
                                   style="background: #059669; color: #fff; padding: 5px 9px; border-radius: 6px; text-decoration: none; font-size: 12px; font-weight: 700;"
                                   title="Registrar Abono">
                                    <i class="fa-solid fa-dollar-sign"></i> Cobrar
                                </a>
                            @endif
                            <a href="{{ route('cxc.cuentas.show', $c->id_cxc) }}"
                               class="btn-table btn-edit"
                               title="Ver Detalle del Documento">
                                <i class="fa-solid fa-eye"></i>
                            </a>
                            <a href="{{ route('cxc.reportes.estado_cuenta', $c->id_cliente) }}"
                               class="btn-table"
                               style="background: #334155; color: #fff; padding: 5px 8px; border-radius: 6px; text-decoration: none;"
                               title="Estado de Cuenta del Cliente">
                                <i class="fa-solid fa-address-card"></i>
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" style="text-align: center; padding: 28px; color: #64748b;">
                            <i class="fa-solid fa-folder-open" style="font-size: 26px; margin-bottom: 8px; display: block;"></i>
                            No se encontraron documentos por cobrar con los filtros actuales.
                            <div style="margin-top: 8px;">
                                Puede <strong>Sincronizar DTE</strong> o registrar un <a href="{{ route('cxc.cargos.create') }}">Saldo Inicial / Cargo Manual</a>.
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @include('cxc.partials.paginacion', ['paginator' => $cuentas, 'etiqueta' => 'documentos'])
</div>

<script>
$(document).ready(function() {
    $('#filtroCliente').select2({
        placeholder: '-- Todos los Clientes --',
        allowClear: true,
        width: '100%'
    });
});
</script>
@endsection
