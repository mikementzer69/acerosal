@extends('layouts.app')

@section('content')
@php
    $empresa = $reporte['empresa'];
    $f       = $reporte['filtros'];
    $contrib = $reporte['contribuyentes'];
    $cf      = $reporte['consumidor_final'];
    $resF07  = $reporte['resumen_f07'];

    $tc  = $contrib['totales'];
    $tcf = $cf['totales'];
    $rl  = $cf['resumen_legal'];

    $baseQuery = [
        'anio'               => $f['anio'],
        'mes'                => $f['mes'],
        'tipo_libro'         => $f['tipo_libro'],
        'modo_cf'            => $f['modo_cf'],
        'incluir_anulados'   => $f['incluir_anulados'] ? 1 : 0,
        'tipo_ingreso_renta' => $f['tipo_ingreso_renta'],
        'per_page'           => $perPage ?? 25,
    ];
@endphp

<style>
    .lv-header-card {
        background: #0f172a;
        color: #f8fafc;
        border: 1px solid #334155;
        border-radius: 12px;
        padding: 18px 22px;
        margin-bottom: 16px;
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        flex-wrap: wrap;
        gap: 14px;
    }
    .lv-kpis {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
        gap: 12px;
        margin: 16px 0;
    }
    .lv-kpi {
        background: #1e293b;
        border: 1px solid #334155;
        border-radius: 10px;
        padding: 14px 16px;
        color: #f8fafc;
    }
    .lv-kpi-label {
        font-size: 11px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        color: #94a3b8;
        font-weight: 700;
        margin-bottom: 4px;
    }
    .lv-kpi-val {
        font-size: 20px;
        font-weight: 800;
        color: #ffffff;
    }
    .lv-kpi-sub {
        font-size: 12px;
        color: #cbd5e1;
        margin-top: 4px;
    }
    .lv-tabs {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
        margin-bottom: 14px;
        border-bottom: 2px solid #cbd5e1;
        padding-bottom: 10px;
    }
    .lv-tab {
        padding: 9px 16px;
        border-radius: 8px;
        text-decoration: none;
        font-weight: 700;
        font-size: 13px;
        border: 1px solid #cbd5e1;
        background: #f1f5f9;
        color: #1e293b;
        display: inline-flex;
        align-items: center;
        gap: 7px;
        transition: all 0.15s ease;
    }
    .lv-tab.active {
        background: #1d4ed8;
        color: #ffffff;
        border-color: #1d4ed8;
    }
    .lv-tab:hover:not(.active) {
        background: #e2e8f0;
    }
    .lv-table-wrap {
        overflow-x: auto;
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 10px;
    }
    .lv-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 12px;
        color: #0f172a;
    }
    .lv-table thead th {
        background: #1e293b;
        color: #f8fafc;
        padding: 9px 8px;
        font-size: 11.5px;
        font-weight: 700;
        text-align: center;
        border-bottom: 2px solid #0f172a;
        white-space: nowrap;
    }
    .lv-table tbody td {
        padding: 7px 8px;
        border-bottom: 1px solid #e2e8f0;
        vertical-align: middle;
    }
    .lv-table tbody tr:hover {
        background: #f8fafc;
    }
    .lv-table tbody tr.lv-anulado {
        background: #fef2f2;
        color: #9ca3af;
        font-style: italic;
    }
    .lv-table tbody tr.lv-nc {
        background: #fff7ed;
        color: #9a3412;
    }
    .lv-table tfoot td {
        background: #e2e8f0;
        font-weight: 800;
        padding: 9px 8px;
        border-top: 2px solid #0f172a;
        font-size: 12.5px;
    }
    .lv-num {
        text-align: right;
        font-variant-numeric: tabular-nums;
        white-space: nowrap;
    }
    .lv-mono {
        font-family: Consolas, Courier, monospace;
        font-size: 11px;
        white-space: nowrap;
    }
    .lv-badge {
        display: inline-block;
        padding: 2px 7px;
        border-radius: 5px;
        font-size: 11px;
        font-weight: 700;
    }
    .lv-badge-ccf { background: #dbeafe; color: #1e40af; }
    .lv-badge-nc  { background: #fee2e2; color: #991b1b; }
    .lv-badge-nd  { background: #fef3c7; color: #92400e; }
    .lv-badge-fe  { background: #dcfce7; color: #166534; }
    .lv-badge-fex { background: #f3e8ff; color: #6b21a8; }
    .lv-badge-an  { background: #e5e7eb; color: #6b7280; }
    .lv-btn-row {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        align-items: center;
    }
    .lv-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 8px 13px;
        border-radius: 8px;
        font-size: 12.5px;
        font-weight: 700;
        text-decoration: none;
        color: #fff !important;
        border: none;
        cursor: pointer;
    }
    .erp-pagination {
        display: flex;
        justify-content: center;
    }
    .erp-pagination nav {
        display: flex;
        flex-direction: column;
        align-items: center;
    }
    .erp-pagination .pagination {
        display: flex;
        list-style: none;
        gap: 6px;
        padding: 0;
        margin: 0;
        align-items: center;
        flex-wrap: wrap;
    }
    .erp-pagination .page-link {
        background-color: #1e293b !important;
        border: 1px solid #334155 !important;
        color: #e2e8f0 !important;
        padding: 7px 13px;
        border-radius: 6px;
        text-decoration: none;
        font-size: 0.85rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        transition: all 0.2s ease;
    }
    .erp-pagination .page-item.active .page-link {
        background-color: #2563eb !important;
        border-color: #2563eb !important;
        color: #ffffff !important;
        font-weight: 700;
    }
    .erp-pagination .page-item.disabled .page-link {
        background-color: #0f172a !important;
        border-color: #1e293b !important;
        color: #475569 !important;
        cursor: not-allowed;
        opacity: 0.6;
    }
    .erp-pagination .page-link:hover:not(.disabled) {
        background-color: #334155 !important;
        color: #38bdf8 !important;
        border-color: #38bdf8 !important;
    }
    .erp-pagination .small.text-muted,
    .erp-pagination p {
        display: none;
    }
</style>

<div class="erp-section" style="max-width: 1440px;">

    {{-- ENCABEZADO LEGAL Y DESCARGAS --}}
    <div class="lv-header-card">
        <div>
            <h2 style="margin: 0 0 6px 0; font-size: 20px; font-weight: 800; color: #38bdf8;">
                <i class="fa-solid fa-book-bookmark"></i> Libros de Ventas IVA — Normativa Ministerio de Hacienda (F07 DTE)
            </h2>
            <div style="font-size: 13px; color: #e2e8f0;">
                <strong>{{ $empresa['nombre'] }}</strong>
                &nbsp;|&nbsp; <strong>NIT:</strong> {{ $empresa['nit'] ?: 'N/D' }}
                &nbsp;|&nbsp; <strong>NRC:</strong> {{ $empresa['nrc'] ?: 'N/D' }}
            </div>
            <div style="font-size: 12px; color: #94a3b8; margin-top: 3px;">
                Período Tributario: <strong style="color: #fbbf24;">{{ $f['periodo_texto'] }}</strong>
                ({{ $f['fecha_inicio_fmt'] }} al {{ $f['fecha_fin_fmt'] }})
                &nbsp;|&nbsp; Valores expresados en USD
                &nbsp;|&nbsp; Fuente: {{ $reporte['fuente'] === 'DTE_API' ? 'Facturación Electrónica (DTE)' : 'Respaldo Local ERP' }}
            </div>
        </div>

        <div class="lv-btn-row">
            <a href="{{ route('iva.reportes.libro_ventas.pdf', array_merge($baseQuery, ['alcance' => 'ambos'])) }}"
               class="lv-btn" style="background: #dc2626;" title="Descargar ambos libros en PDF legal horizontal">
                <i class="fa-solid fa-file-pdf"></i> PDF Completo
            </a>
            <a href="{{ route('iva.reportes.libro_ventas.pdf', array_merge($baseQuery, ['alcance' => $f['tipo_libro'] === 'consumidor_final' ? 'consumidor_final' : 'contribuyentes'])) }}"
               class="lv-btn" style="background: #b91c1c;" title="Descargar solo el libro activo en PDF">
                <i class="fa-solid fa-print"></i> PDF Libro Actual
            </a>
            <a href="{{ route('iva.reportes.libro_ventas.excel', $baseQuery) }}"
               class="lv-btn" style="background: #15803d;" title="Excel con Contribuyentes, Consumidor Final, Detalle y Resumen F07">
                <i class="fa-solid fa-file-excel"></i> Excel (.xlsx)
            </a>
            <a href="{{ route('iva.reportes.libro_ventas.csv_anexo1', $baseQuery) }}"
               class="lv-btn" style="background: #0284c7;" title="Archivo plano CSV (20 cols, ';', sin encabezados) para carga directa en Anexo 1 F07">
                <i class="fa-solid fa-file-csv"></i> CSV Anexo 1 (F07)
            </a>
            <a href="{{ route('iva.reportes.libro_ventas.csv_anexo2', $baseQuery) }}"
               class="lv-btn" style="background: #7c3aed;" title="Archivo plano CSV (23 cols, ';', sin encabezados) para carga directa en Anexo 2 F07">
                <i class="fa-solid fa-file-csv"></i> CSV Anexo 2 (F07)
            </a>
        </div>
    </div>

    {{-- ADVERTENCIA DE RESPALDO LOCAL --}}
    @if(!empty($reporte['advertencia']))
        <div style="background: #fef3c7; border: 1px solid #f59e0b; color: #92400e; padding: 11px 15px; border-radius: 8px; margin-bottom: 14px; font-size: 13px;">
            <i class="fa-solid fa-triangle-exclamation"></i>
            <strong>Aviso de conexión DTE:</strong> {{ $reporte['advertencia'] }}
        </div>
    @endif

    {{-- BARRA DE FILTROS --}}
    <form method="GET" action="{{ route('iva.reportes.libro_ventas') }}"
          style="background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 10px; padding: 14px 16px; margin-bottom: 16px;">
        <input type="hidden" name="tipo_libro" value="{{ $f['tipo_libro'] }}">
        <div style="display: flex; flex-wrap: wrap; gap: 14px; align-items: flex-end;">
            <div>
                <label for="mes" style="display: block; font-size: 12px; font-weight: 700; color: #334155; margin-bottom: 4px;">Mes:</label>
                <select id="mes" name="mes" class="search-input" style="min-width: 145px;">
                    @foreach($meses as $numMes => $nomMes)
                        <option value="{{ $numMes }}" {{ (int) $f['mes'] === (int) $numMes ? 'selected' : '' }}>
                            {{ str_pad($numMes, 2, '0', STR_PAD_LEFT) }} - {{ $nomMes }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="anio" style="display: block; font-size: 12px; font-weight: 700; color: #334155; margin-bottom: 4px;">Año:</label>
                <select id="anio" name="anio" class="search-input" style="min-width: 100px;">
                    @foreach($anios as $a)
                        <option value="{{ $a }}" {{ (int) $f['anio'] === (int) $a ? 'selected' : '' }}>{{ $a }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="modo_cf" style="display: block; font-size: 12px; font-weight: 700; color: #334155; margin-bottom: 4px;">Vista Consumidor Final:</label>
                <select id="modo_cf" name="modo_cf" class="search-input" style="min-width: 215px;">
                    <option value="diario" {{ $f['modo_cf'] === 'diario' ? 'selected' : '' }}>Consolidado por Día (Normativa MH)</option>
                    <option value="detalle" {{ $f['modo_cf'] === 'detalle' ? 'selected' : '' }}>Detallado por DTE (Auditoría)</option>
                </select>
            </div>

            <div>
                <label for="tipo_ingreso_renta" style="display: block; font-size: 12px; font-weight: 700; color: #334155; margin-bottom: 4px;">Tipo Ingreso Renta (CSV F07):</label>
                <select id="tipo_ingreso_renta" name="tipo_ingreso_renta" class="search-input" style="min-width: 230px;">
                    @foreach($tiposIngresoRenta as $cod => $desc)
                        <option value="{{ $cod }}" {{ (string) $f['tipo_ingreso_renta'] === (string) $cod ? 'selected' : '' }}>
                            {{ $desc }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="per_page" style="display: block; font-size: 12px; font-weight: 700; color: #334155; margin-bottom: 4px;">Por página:</label>
                <select id="per_page" name="per_page" class="search-input" style="min-width: 85px;">
                    @foreach([15, 25, 50, 100] as $optPerPage)
                        <option value="{{ $optPerPage }}" {{ (int) ($perPage ?? 25) === $optPerPage ? 'selected' : '' }}>
                            {{ $optPerPage }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div style="padding-bottom: 7px;">
                <label style="display: inline-flex; align-items: center; gap: 6px; font-size: 12.5px; font-weight: 600; color: #334155; cursor: pointer; margin: 0;">
                    <input type="checkbox" name="incluir_anulados" value="1" {{ $f['incluir_anulados'] ? 'checked' : '' }}>
                    Mostrar anulados en libro ($0.00)
                </label>
            </div>

            <div>
                <button type="submit" class="btn-primary" style="background: #2563eb; padding: 9px 18px; display: inline-flex; align-items: center; gap: 6px;">
                    <i class="fa-solid fa-magnifying-glass"></i> Consultar Período
                </button>
            </div>
        </div>
    </form>

    {{-- TARJETAS KPI DEL PERÍODO --}}
    <div class="lv-kpis">
        <div class="lv-kpi" style="border-left: 4px solid #38bdf8;">
            <div class="lv-kpi-label">Contribuyentes (Anexo 1)</div>
            <div class="lv-kpi-val">${{ number_format($tc['total_ventas'], 2) }}</div>
            <div class="lv-kpi-sub">
                Gravadas: <strong>${{ number_format($tc['gravadas'], 2) }}</strong> |
                Débito 13%: <strong style="color: #38bdf8;">${{ number_format($tc['debito_fiscal'], 2) }}</strong><br>
                CCF: {{ $tc['cantidad_ccf'] }} | NC: {{ $tc['cantidad_nc'] }} | ND: {{ $tc['cantidad_nd'] }} | Anul: {{ $tc['cantidad_anulados'] }}
            </div>
        </div>

        <div class="lv-kpi" style="border-left: 4px solid #22c55e;">
            <div class="lv-kpi-label">Consumidor Final (Anexo 2 — FE 01)</div>
            <div class="lv-kpi-val">${{ number_format($rl['gravadas_con_iva'] + $rl['exentas'] + $rl['no_sujetas'], 2) }}</div>
            <div class="lv-kpi-sub">
                Neto (÷1.13): <strong>${{ number_format($rl['gravadas_netas'], 2) }}</strong> |
                Débito 13%: <strong style="color: #4ade80;">${{ number_format($rl['debito_fiscal'], 2) }}</strong><br>
                Facturas (01): {{ $tcf['cantidad_fe'] }} | Anul: {{ $tcf['cantidad_anulados'] }}
            </div>
        </div>

        <div class="lv-kpi" style="border-left: 4px solid #a855f7;">
            <div class="lv-kpi-label">Exportaciones (Anexo 2 — FEX 11)</div>
            <div class="lv-kpi-val">${{ number_format($rl['exportaciones_total'], 2) }}</div>
            <div class="lv-kpi-sub">
                Dentro C.A.: <strong>${{ number_format($rl['exportaciones_ca'], 2) }}</strong><br>
                Fuera C.A.: <strong>${{ number_format($rl['exportaciones_fuera_ca'], 2) }}</strong> | FEX: {{ $tcf['cantidad_fex'] }}
            </div>
        </div>

        <div class="lv-kpi" style="border-left: 4px solid #f59e0b;">
            <div class="lv-kpi-label">Total Consolidado F07</div>
            <div class="lv-kpi-val" style="color: #fbbf24;">${{ number_format($resF07['total_general_ventas'], 2) }}</div>
            <div class="lv-kpi-sub">
                Débito Fiscal Total: <strong style="color: #fbbf24;">${{ number_format($resF07['debito_fiscal_total'], 2) }}</strong><br>
                Percibido: ${{ number_format($resF07['iva_percibido'], 2) }} | Retenido: ${{ number_format($resF07['iva_retenido'], 2) }}
            </div>
        </div>
    </div>

    {{-- PESTAÑAS DE NAVEGACIÓN --}}
    <div class="lv-tabs">
        <a href="{{ route('iva.reportes.libro_ventas', array_merge($baseQuery, ['tipo_libro' => 'contribuyentes'])) }}"
           class="lv-tab {{ $f['tipo_libro'] === 'contribuyentes' ? 'active' : '' }}">
            <i class="fa-solid fa-building"></i> 1. Libro Contribuyentes — Anexo 1 ({{ count($contrib['registros']) }})
        </a>
        <a href="{{ route('iva.reportes.libro_ventas', array_merge($baseQuery, ['tipo_libro' => 'consumidor_final'])) }}"
           class="lv-tab {{ $f['tipo_libro'] === 'consumidor_final' ? 'active' : '' }}">
            <i class="fa-solid fa-users"></i> 2. Consumidor Final y Exportaciones — Anexo 2 ({{ $f['modo_cf'] === 'diario' ? count($cf['agrupado_dia']) . ' días' : count($cf['detalle_docs']) . ' docs' }})
        </a>
        <a href="{{ route('iva.reportes.libro_ventas', array_merge($baseQuery, ['tipo_libro' => 'resumen'])) }}"
           class="lv-tab {{ $f['tipo_libro'] === 'resumen' ? 'active' : '' }}">
            <i class="fa-solid fa-calculator"></i> 3. Resumen Mensual F07
        </a>
    </div>

    {{-- ================================================================
         TAB 1: LIBRO DE VENTAS A CONTRIBUYENTES (ANEXO 1)
         ================================================================ --}}
    @if($f['tipo_libro'] === 'contribuyentes')
        <div class="lv-table-wrap">
            <table class="lv-table">
                <thead>
                    <tr>
                        <th>N°</th>
                        <th>Fecha</th>
                        <th>Tipo</th>
                        <th>N° Control DTE</th>
                        <th>Código Generación (UUID)</th>
                        <th>Sello Recepción MH</th>
                        <th>NRC</th>
                        <th>NIT / DUI</th>
                        <th>Cliente / Razón Social</th>
                        <th>Exentas</th>
                        <th>No Sujetas</th>
                        <th>Gravadas Locales</th>
                        <th>Débito Fiscal (13%)</th>
                        <th>IVA Perc. (1%)</th>
                        <th>IVA Ret. (1%)</th>
                        <th>Total Ventas</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($contribuyentesPaginados as $r)
                        @php
                            $rowClass = $r['invalidado'] ? 'lv-anulado' : ($r['tipo_dte'] === '05' ? 'lv-nc' : '');
                            $badgeClass = $r['invalidado'] ? 'lv-badge-an' : match($r['tipo_dte']) {
                                '03' => 'lv-badge-ccf',
                                '05' => 'lv-badge-nc',
                                '06' => 'lv-badge-nd',
                                default => 'lv-badge-ccf',
                            };
                            $docId = $r['cliente_nit'] !== '' ? $r['cliente_nit'] : ($r['cliente_dui'] ?: '—');
                        @endphp
                        <tr class="{{ $rowClass }}">
                            <td style="text-align: center;">{{ $r['correlativo'] }}</td>
                            <td style="text-align: center; white-space: nowrap;">{{ $r['fecha_larga'] }}</td>
                            <td style="text-align: center;">
                                <span class="lv-badge {{ $badgeClass }}">{{ $r['tipo_dte'] }} {{ $r['tipo_dte_corto'] }}</span>
                            </td>
                            <td class="lv-mono">{{ $r['numero_control'] }}</td>
                            <td class="lv-mono" style="font-size: 10.5px;">{{ $r['codigo_generacion'] }}</td>
                            <td class="lv-mono" style="font-size: 10.5px;">{{ $r['sello_recibido'] ?: '—' }}</td>
                            <td class="lv-mono" style="text-align: center;">{{ $r['cliente_nrc'] ?: '—' }}</td>
                            <td class="lv-mono" style="text-align: center;">{{ $docId }}</td>
                            <td style="min-width: 190px;">{{ $r['cliente_nombre'] }}</td>
                            <td class="lv-num">${{ number_format($r['exentas'], 2) }}</td>
                            <td class="lv-num">${{ number_format($r['no_sujetas'], 2) }}</td>
                            <td class="lv-num">${{ number_format($r['gravadas'], 2) }}</td>
                            <td class="lv-num">${{ number_format($r['debito_fiscal'], 2) }}</td>
                            <td class="lv-num">${{ number_format($r['iva_percibido'], 2) }}</td>
                            <td class="lv-num">${{ number_format($r['iva_retenido'], 2) }}</td>
                            <td class="lv-num"><strong>${{ number_format($r['total_ventas'], 2) }}</strong></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="16" style="text-align: center; padding: 26px; color: #64748b;">
                                No se encontraron DTE de Contribuyentes (CCF / NC / ND) en <strong>{{ $f['periodo_texto'] }}</strong>.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="9" style="text-align: right;">TOTALES DEL PERÍODO (CONTRIBUYENTES):</td>
                        <td class="lv-num">${{ number_format($tc['exentas'], 2) }}</td>
                        <td class="lv-num">${{ number_format($tc['no_sujetas'], 2) }}</td>
                        <td class="lv-num">${{ number_format($tc['gravadas'], 2) }}</td>
                        <td class="lv-num">${{ number_format($tc['debito_fiscal'], 2) }}</td>
                        <td class="lv-num">${{ number_format($tc['iva_percibido'], 2) }}</td>
                        <td class="lv-num">${{ number_format($tc['iva_retenido'], 2) }}</td>
                        <td class="lv-num">${{ number_format($tc['total_ventas'], 2) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>

        @if($contribuyentesPaginados->total() > 0)
            <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 14px; flex-wrap: wrap; gap: 12px; padding: 11px 16px; background: #0f172a; border: 1px solid #334155; border-radius: 8px;">
                <div style="color: #94a3b8; font-size: 13px;">
                    Mostrando del <strong style="color: #ffffff;">{{ $contribuyentesPaginados->firstItem() ?? 0 }}</strong>
                    al <strong style="color: #ffffff;">{{ $contribuyentesPaginados->lastItem() ?? 0 }}</strong>
                    de <strong style="color: #38bdf8;">{{ $contribuyentesPaginados->total() }}</strong> documentos
                    (Página <strong style="color: #ffffff;">{{ $contribuyentesPaginados->currentPage() }}</strong> de {{ $contribuyentesPaginados->lastPage() }})
                </div>
                @if($contribuyentesPaginados->hasPages())
                    <div class="erp-pagination" style="margin: 0;">
                        {{ $contribuyentesPaginados->onEachSide(1)->links('pagination::bootstrap-5') }}
                    </div>
                @endif
            </div>
        @endif

    {{-- ================================================================
         TAB 2: LIBRO CONSUMIDOR FINAL Y EXPORTACIONES (ANEXO 2)
         ================================================================ --}}
    @elseif($f['tipo_libro'] === 'consumidor_final')
        @if($f['modo_cf'] === 'diario')
            <div class="lv-table-wrap">
                <table class="lv-table">
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Tipo DTE</th>
                            <th>Del N° Control</th>
                            <th>Al N° Control</th>
                            <th>Docs</th>
                            <th>Anul.</th>
                            <th>Ventas Exentas</th>
                            <th>No Sujetas</th>
                            <th>Gravadas Locales (c/IVA)</th>
                            <th>Export. C.A.</th>
                            <th>Export. Fuera C.A.</th>
                            <th>Total Ventas Diarias</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($cfPaginados as $g)
                            <tr>
                                <td style="text-align: center; white-space: nowrap;">{{ $g['fecha_larga'] }}</td>
                                <td style="text-align: center;">
                                    <span class="lv-badge {{ $g['tipo_dte'] === '11' ? 'lv-badge-fex' : 'lv-badge-fe' }}">
                                        {{ $g['tipo_dte'] }} {{ $g['tipo_dte_corto'] }}
                                    </span>
                                </td>
                                <td class="lv-mono">{{ $g['del_numero_control'] }}</td>
                                <td class="lv-mono">{{ $g['al_numero_control'] }}</td>
                                <td style="text-align: center;">{{ $g['cantidad_docs'] }}</td>
                                <td style="text-align: center;">{{ $g['cantidad_anulados'] }}</td>
                                <td class="lv-num">${{ number_format($g['exentas'], 2) }}</td>
                                <td class="lv-num">${{ number_format($g['no_sujetas'], 2) }}</td>
                                <td class="lv-num">${{ number_format($g['gravadas_locales'], 2) }}</td>
                                <td class="lv-num">${{ number_format($g['exportaciones_ca'], 2) }}</td>
                                <td class="lv-num">${{ number_format($g['exportaciones_fuera_ca'], 2) }}</td>
                                <td class="lv-num"><strong>${{ number_format($g['total_ventas'], 2) }}</strong></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="12" style="text-align: center; padding: 26px; color: #64748b;">
                                    No se encontraron DTE de Consumidor Final (01) ni Exportaciones (11) en <strong>{{ $f['periodo_texto'] }}</strong>.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="4" style="text-align: right;">TOTALES DEL PERÍODO (CONSUMIDOR FINAL Y EXP.):</td>
                            <td style="text-align: center;">{{ $tcf['cantidad_docs'] }}</td>
                            <td style="text-align: center;">{{ $tcf['cantidad_anulados'] }}</td>
                            <td class="lv-num">${{ number_format($tcf['exentas'], 2) }}</td>
                            <td class="lv-num">${{ number_format($tcf['no_sujetas'], 2) }}</td>
                            <td class="lv-num">${{ number_format($tcf['gravadas_locales'], 2) }}</td>
                            <td class="lv-num">${{ number_format($tcf['exportaciones_ca'], 2) }}</td>
                            <td class="lv-num">${{ number_format($tcf['exportaciones_fuera_ca'], 2) }}</td>
                            <td class="lv-num">${{ number_format($tcf['total_ventas'], 2) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        @else
            <div class="lv-table-wrap">
                <table class="lv-table">
                    <thead>
                        <tr>
                            <th>N°</th>
                            <th>Fecha</th>
                            <th>Tipo</th>
                            <th>N° Control DTE</th>
                            <th>Código Generación</th>
                            <th>Sello MH</th>
                            <th>Cliente</th>
                            <th>Exentas</th>
                            <th>No Sujetas</th>
                            <th>Gravadas (c/IVA)</th>
                            <th>Exportaciones</th>
                            <th>Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($cfPaginados as $d)
                            <tr class="{{ $d['invalidado'] ? 'lv-anulado' : '' }}">
                                <td style="text-align: center;">{{ $d['correlativo'] }}</td>
                                <td style="text-align: center; white-space: nowrap;">{{ $d['fecha_larga'] }}</td>
                                <td style="text-align: center;">
                                    <span class="lv-badge {{ $d['invalidado'] ? 'lv-badge-an' : ($d['tipo_dte'] === '11' ? 'lv-badge-fex' : 'lv-badge-fe') }}">
                                        {{ $d['tipo_dte'] }} {{ $d['tipo_dte_corto'] }}
                                    </span>
                                </td>
                                <td class="lv-mono">{{ $d['numero_control'] }}</td>
                                <td class="lv-mono" style="font-size: 10.5px;">{{ $d['codigo_generacion'] }}</td>
                                <td class="lv-mono" style="font-size: 10.5px;">{{ $d['sello_recibido'] ?: '—' }}</td>
                                <td>{{ $d['cliente_nombre'] }}</td>
                                <td class="lv-num">${{ number_format($d['exentas'], 2) }}</td>
                                <td class="lv-num">${{ number_format($d['no_sujetas'], 2) }}</td>
                                <td class="lv-num">${{ number_format($d['gravadas_locales'], 2) }}</td>
                                <td class="lv-num">${{ number_format($d['exportaciones_total'], 2) }}</td>
                                <td class="lv-num"><strong>${{ number_format($d['total_ventas'], 2) }}</strong></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="12" style="text-align: center; padding: 26px; color: #64748b;">
                                    No se encontraron DTE de Consumidor Final ni Exportaciones en <strong>{{ $f['periodo_texto'] }}</strong>.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @endif

        @if($cfPaginados->total() > 0)
            <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 14px; flex-wrap: wrap; gap: 12px; padding: 11px 16px; background: #0f172a; border: 1px solid #334155; border-radius: 8px;">
                <div style="color: #94a3b8; font-size: 13px;">
                    Mostrando del <strong style="color: #ffffff;">{{ $cfPaginados->firstItem() ?? 0 }}</strong>
                    al <strong style="color: #ffffff;">{{ $cfPaginados->lastItem() ?? 0 }}</strong>
                    de <strong style="color: #38bdf8;">{{ $cfPaginados->total() }}</strong> {{ $f['modo_cf'] === 'diario' ? 'días' : 'documentos' }}
                    (Página <strong style="color: #ffffff;">{{ $cfPaginados->currentPage() }}</strong> de {{ $cfPaginados->lastPage() }})
                </div>
                @if($cfPaginados->hasPages())
                    <div class="erp-pagination" style="margin: 0;">
                        {{ $cfPaginados->onEachSide(1)->links('pagination::bootstrap-5') }}
                    </div>
                @endif
            </div>
        @endif

        {{-- CUADRO LEGAL ART. 83 RACT --}}
        <div style="margin-top: 16px; max-width: 560px;" class="lv-table-wrap">
            <table class="lv-table">
                <thead>
                    <tr>
                        <th colspan="2" style="text-align: left;">Determinación Legal de Ventas Netas y Débito Fiscal (Art. 83 RACT)</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>Ventas Gravadas Locales (con IVA incluido)</td>
                        <td class="lv-num">${{ number_format($rl['gravadas_con_iva'], 2) }}</td>
                    </tr>
                    <tr>
                        <td>Ventas Gravadas Netas (Gravadas ÷ 1.13)</td>
                        <td class="lv-num">${{ number_format($rl['gravadas_netas'], 2) }}</td>
                    </tr>
                    <tr style="background: #eff6ff; font-weight: 800;">
                        <td>Débito Fiscal 13% Consumidor Final</td>
                        <td class="lv-num">${{ number_format($rl['debito_fiscal'], 2) }}</td>
                    </tr>
                    <tr>
                        <td>Exportaciones Dentro de Centroamérica (Tasa 0%)</td>
                        <td class="lv-num">${{ number_format($rl['exportaciones_ca'], 2) }}</td>
                    </tr>
                    <tr>
                        <td>Exportaciones Fuera de Centroamérica (Tasa 0%)</td>
                        <td class="lv-num">${{ number_format($rl['exportaciones_fuera_ca'], 2) }}</td>
                    </tr>
                    <tr>
                        <td>Ventas Exentas + No Sujetas</td>
                        <td class="lv-num">${{ number_format($rl['exentas'] + $rl['no_sujetas'], 2) }}</td>
                    </tr>
                </tbody>
                <tfoot>
                    <tr>
                        <td>TOTAL CONSUMIDOR FINAL Y EXPORTACIONES</td>
                        <td class="lv-num">${{ number_format($rl['total_general'], 2) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>

    {{-- ================================================================
         TAB 3: RESUMEN MENSUAL F07
         ================================================================ --}}
    @else
        <div class="lv-table-wrap">
            <table class="lv-table">
                <thead>
                    <tr>
                        <th style="text-align: left;">Concepto Tributario (Formulario F07 — IVA)</th>
                        <th>Contribuyentes (Anexo 1)</th>
                        <th>Consumidor Final (Anexo 2)</th>
                        <th>Exportaciones (FEX 11)</th>
                        <th>Total Consolidado</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>Ventas Exentas</td>
                        <td class="lv-num">${{ number_format($tc['exentas'], 2) }}</td>
                        <td class="lv-num">${{ number_format($rl['exentas'], 2) }}</td>
                        <td class="lv-num">$0.00</td>
                        <td class="lv-num"><strong>${{ number_format($resF07['exentas'], 2) }}</strong></td>
                    </tr>
                    <tr>
                        <td>Ventas No Sujetas</td>
                        <td class="lv-num">${{ number_format($tc['no_sujetas'], 2) }}</td>
                        <td class="lv-num">${{ number_format($rl['no_sujetas'], 2) }}</td>
                        <td class="lv-num">$0.00</td>
                        <td class="lv-num"><strong>${{ number_format($resF07['no_sujetas'], 2) }}</strong></td>
                    </tr>
                    <tr>
                        <td>Exportaciones (Tasa 0% — Dentro C.A.: ${{ number_format($resF07['exportaciones_ca'], 2) }} / Fuera C.A.: ${{ number_format($resF07['exportaciones_fuera_ca'], 2) }})</td>
                        <td class="lv-num">$0.00</td>
                        <td class="lv-num">$0.00</td>
                        <td class="lv-num">${{ number_format($resF07['exportaciones_total'], 2) }}</td>
                        <td class="lv-num"><strong>${{ number_format($resF07['exportaciones_total'], 2) }}</strong></td>
                    </tr>
                    <tr>
                        <td>Ventas Gravadas Netas (Base Imponible sin IVA)</td>
                        <td class="lv-num">${{ number_format($resF07['gravadas_contrib_netas'], 2) }}</td>
                        <td class="lv-num">${{ number_format($resF07['gravadas_cf_netas'], 2) }}</td>
                        <td class="lv-num">$0.00</td>
                        <td class="lv-num"><strong>${{ number_format($resF07['gravadas_totales_netas'], 2) }}</strong></td>
                    </tr>
                    <tr style="background: #eff6ff; font-weight: 800;">
                        <td>Débito Fiscal (IVA 13%)</td>
                        <td class="lv-num">${{ number_format($resF07['debito_contrib'], 2) }}</td>
                        <td class="lv-num">${{ number_format($resF07['debito_cf'], 2) }}</td>
                        <td class="lv-num">$0.00</td>
                        <td class="lv-num">${{ number_format($resF07['debito_fiscal_total'], 2) }}</td>
                    </tr>
                    <tr>
                        <td>IVA Percibido (1%)</td>
                        <td class="lv-num">${{ number_format($resF07['iva_percibido'], 2) }}</td>
                        <td class="lv-num">$0.00</td>
                        <td class="lv-num">$0.00</td>
                        <td class="lv-num">${{ number_format($resF07['iva_percibido'], 2) }}</td>
                    </tr>
                    <tr>
                        <td>IVA Retenido (1%)</td>
                        <td class="lv-num">${{ number_format($resF07['iva_retenido'], 2) }}</td>
                        <td class="lv-num">$0.00</td>
                        <td class="lv-num">$0.00</td>
                        <td class="lv-num">${{ number_format($resF07['iva_retenido'], 2) }}</td>
                    </tr>
                </tbody>
                <tfoot>
                    <tr>
                        <td>TOTAL GENERAL DE VENTAS DEL PERÍODO ({{ $resF07['docs_validos_total'] }} DTE válidos / {{ $resF07['docs_anulados_total'] }} anulados)</td>
                        <td class="lv-num">${{ number_format($tc['total_ventas'], 2) }}</td>
                        <td class="lv-num">${{ number_format(round($rl['total_general'] - $rl['exportaciones_total'], 2), 2) }}</td>
                        <td class="lv-num">${{ number_format($resF07['exportaciones_total'], 2) }}</td>
                        <td class="lv-num">${{ number_format($resF07['total_general_ventas'], 2) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <div style="margin-top: 14px; background: #f1f5f9; border: 1px solid #cbd5e1; border-radius: 8px; padding: 12px 16px; font-size: 12.5px; color: #334155;">
            <strong><i class="fa-solid fa-circle-info"></i> Notas técnicas de los archivos CSV F07 (v14):</strong>
            <ul style="margin: 6px 0 0 18px; padding: 0;">
                <li><strong>CSV Anexo 1 (Contribuyentes):</strong> 20 columnas separadas por <code>;</code>, sin encabezados, clase <code>4</code> (DTE), excluye invalidados y reporta Notas de Crédito (<code>05</code>) con monto positivo según regla DGII.</li>
                <li><strong>CSV Anexo 2 (Consumidor Final y Exportaciones):</strong> 23 columnas separadas por <code>;</code>, sin encabezados, consolidado por día y tipo DTE (<code>01</code> / <code>11</code>), con rango de Códigos de Generación sin guiones y separación de exportaciones dentro/fuera de Centroamérica.</li>
            </ul>
        </div>
    @endif

</div>
@endsection
