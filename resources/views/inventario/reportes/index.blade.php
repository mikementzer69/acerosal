@extends('layouts.app')

@section('content')
@php
    $exportParams = array_filter([
        'tipo'           => $tipo,
        'id_familia'     => request('id_familia'),
        'id_ubicacion'   => request('id_ubicacion'),
        'fecha_cierre'   => request('fecha_cierre'),
        'solo_con_stock' => request()->has('filtrar') ? (request()->boolean('solo_con_stock') ? 1 : 0) : 1,
        'filtrar'        => 1,
        'longitud_max'   => request('longitud_max'),
        'umbral_metros'  => request('umbral_metros'),
        'dias_rotacion'  => request('dias_rotacion'),
        'fecha_inicio'   => request('fecha_inicio'),
        'fecha_fin'      => request('fecha_fin'),
        'dias_sin_mov'   => request('dias_sin_mov'),
        'tipo_ajuste'    => request('tipo_ajuste'),
    ], fn($v) => $v !== null && $v !== '');
@endphp

<style>
    .rep-inv-tabs {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-bottom: 16px;
    }
    .rep-inv-tab {
        padding: 9px 15px;
        border-radius: 8px;
        text-decoration: none;
        font-size: 13px;
        font-weight: 700;
        background: #1e293b;
        color: #cbd5e1;
        border: 1px solid #334155;
        transition: all 0.15s ease;
        display: inline-flex;
        align-items: center;
        gap: 7px;
    }
    .rep-inv-tab:hover {
        background: #334155;
        color: #ffffff;
    }
    .rep-inv-tab.active {
        background: #2563eb;
        color: #ffffff;
        border-color: #3b82f6;
        box-shadow: 0 3px 10px rgba(37, 99, 235, 0.35);
    }
    .rep-kpi-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
        gap: 12px;
        margin: 16px 0;
    }
    .rep-kpi-card {
        background: #0f172a;
        border: 1px solid #334155;
        border-radius: 10px;
        padding: 14px 16px;
    }
    .rep-kpi-label {
        font-size: 11px;
        text-transform: uppercase;
        color: #94a3b8;
        font-weight: 700;
        letter-spacing: 0.5px;
        margin-bottom: 4px;
    }
    .rep-kpi-val {
        font-size: 22px;
        font-weight: 800;
    }
    .badge-sin-stock-rep {
        background: #dc2626;
        color: #fff;
        font-size: 11px;
        font-weight: 700;
        padding: 2px 8px;
        border-radius: 999px;
    }
    .badge-bajo-rep {
        background: #d97706;
        color: #fff;
        font-size: 11px;
        font-weight: 700;
        padding: 2px 8px;
        border-radius: 999px;
    }
</style>

<div class="erp-section" style="max-width: 1400px;">

    {{-- ENCABEZADO --}}
    <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 12px; margin-bottom: 14px;">
        <div>
            <h2 class="erp-title" style="margin-bottom: 4px;">
                <i class="fa-solid fa-warehouse"></i> {{ $reporte['titulo'] }}
            </h2>
            <div style="font-size: 13px; color: #334155; font-weight: 600;">
                {{ $reporte['empresa'] }} &nbsp;|&nbsp; {{ $reporte['subtitulo'] }}
            </div>
        </div>

        <div style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
            <a href="{{ route('inventario.reportes.pdf', $exportParams) }}"
               class="btn-primary"
               style="background: #dc2626; display: inline-flex; align-items: center; gap: 7px;">
                <i class="fa-solid fa-file-pdf"></i> Descargar PDF
            </a>

            <a href="{{ route('inventario.reportes.excel', $exportParams) }}"
               class="btn-primary"
               style="background: #15803d; display: inline-flex; align-items: center; gap: 7px;">
                <i class="fa-solid fa-file-excel"></i> Descargar Excel
            </a>
        </div>
    </div>

    {{-- PESTAÑAS DE LOS 6 REPORTES --}}
    @php
        $iconos = [
            'valorizado'     => 'fa-dollar-sign',
            'retazos'        => 'fa-scissors',
            'stock_critico'  => 'fa-triangle-exclamation',
            'mermas'         => 'fa-chart-pie',
            'conteo_fisico'  => 'fa-clipboard-check',
            'sin_movimiento' => 'fa-clock-rotate-left',
            'ajustes'        => 'fa-sliders',
        ];
    @endphp
    <div class="rep-inv-tabs">
        @foreach($tipos as $key => $label)
            <a href="{{ route('inventario.reportes.index', ['tipo' => $key]) }}"
               class="rep-inv-tab {{ $tipo === $key ? 'active' : '' }}">
                <i class="fa-solid {{ $iconos[$key] ?? 'fa-file-lines' }}"></i>
                {{ $label }}
            </a>
        @endforeach
    </div>

    {{-- FILTROS DINÁMICOS --}}
    <form method="GET" action="{{ route('inventario.reportes.index') }}" class="erp-search-form" style="background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 10px; padding: 14px;">
        <input type="hidden" name="tipo" value="{{ $tipo }}">
        <input type="hidden" name="filtrar" value="1">
        <div class="search-row">

            <div>
                <label for="id_familia">Calidad / Familia:</label>
                <select id="id_familia" name="id_familia" class="search-input" style="min-width: 210px;">
                    <option value="">-- Todas las calidades --</option>
                    @foreach($familias as $fam)
                        <option value="{{ $fam->id_familia }}" {{ (string)request('id_familia') === (string)$fam->id_familia ? 'selected' : '' }}>
                            {{ $fam->nombre }}
                        </option>
                    @endforeach
                </select>
            </div>

            @if($tipo === 'valorizado')
                <div>
                    <label for="fecha_cierre">Fecha de Cierre (opcional):</label>
                    <select id="fecha_cierre" name="fecha_cierre" class="search-input" style="min-width: 190px;">
                        <option value="">-- En vivo (Hoy) --</option>
                        @foreach($fechasCierre as $fc)
                            <option value="{{ $fc }}" {{ request('fecha_cierre') === $fc ? 'selected' : '' }}>
                                Cierre {{ \Carbon\Carbon::parse($fc)->format('d/m/Y') }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div style="justify-content: flex-end; padding-bottom: 8px;">
                    <label style="display: flex !important; align-items: center; gap: 6px; cursor: pointer; margin-bottom: 0 !important;">
                        <input type="checkbox" name="solo_con_stock" value="1" {{ (request()->has('filtrar') ? request()->boolean('solo_con_stock') : true) ? 'checked' : '' }}>
                        <span>Solo con existencias (&gt; 0 m)</span>
                    </label>
                </div>
            @elseif($tipo === 'retazos')
                <div>
                    <label for="longitud_max">Longitud máx. retazo (m):</label>
                    <input type="number" step="0.1" min="0.05" id="longitud_max" name="longitud_max" class="search-input" style="width: 140px;" value="{{ request('longitud_max', '1.00') }}">
                </div>
            @elseif($tipo === 'stock_critico')
                <div>
                    <label for="umbral_metros">Umbral stock bajo (m):</label>
                    <input type="number" step="0.5" min="0" id="umbral_metros" name="umbral_metros" class="search-input" style="width: 140px;" value="{{ request('umbral_metros', '3.00') }}">
                </div>
                <div>
                    <label for="dias_rotacion">Días de rotación:</label>
                    <input type="number" min="1" max="365" id="dias_rotacion" name="dias_rotacion" class="search-input" style="width: 120px;" value="{{ request('dias_rotacion', '60') }}">
                </div>
            @elseif($tipo === 'mermas')
                <div>
                    <label for="fecha_inicio">Fecha Inicio:</label>
                    <input type="date" id="fecha_inicio" name="fecha_inicio" class="search-input" value="{{ request('fecha_inicio', now()->startOfMonth()->format('Y-m-d')) }}">
                </div>
                <div>
                    <label for="fecha_fin">Fecha Fin:</label>
                    <input type="date" id="fecha_fin" name="fecha_fin" class="search-input" value="{{ request('fecha_fin', now()->format('Y-m-d')) }}">
                </div>
            @elseif($tipo === 'conteo_fisico')
                <div>
                    <label for="id_ubicacion">Ubicación:</label>
                    <select id="id_ubicacion" name="id_ubicacion" class="search-input" style="min-width: 170px;">
                        <option value="">-- Todas --</option>
                        @foreach($ubicaciones as $ub)
                            <option value="{{ $ub->id_ubicacion }}" {{ (string)request('id_ubicacion') === (string)$ub->id_ubicacion ? 'selected' : '' }}>
                                {{ $ub->nombre }}
                            </option>
                        @endforeach
                    </select>
                </div>
            @elseif($tipo === 'sin_movimiento')
                <div>
                    <label for="dias_sin_mov">Días sin salidas:</label>
                    <input type="number" min="1" max="730" id="dias_sin_mov" name="dias_sin_mov" class="search-input" style="width: 130px;" value="{{ request('dias_sin_mov', '60') }}">
                </div>
            @elseif($tipo === 'ajustes')
                <div>
                    <label for="fecha_inicio">Fecha Inicio:</label>
                    <input type="date" id="fecha_inicio" name="fecha_inicio" class="search-input" value="{{ request('fecha_inicio', now()->startOfMonth()->format('Y-m-d')) }}">
                </div>
                <div>
                    <label for="fecha_fin">Fecha Fin:</label>
                    <input type="date" id="fecha_fin" name="fecha_fin" class="search-input" value="{{ request('fecha_fin', now()->format('Y-m-d')) }}">
                </div>
                <div>
                    <label for="tipo_ajuste">Tipo de Ajuste:</label>
                    <select id="tipo_ajuste" name="tipo_ajuste" class="search-input" style="min-width: 160px;">
                        <option value="">-- Todos --</option>
                        <option value="ajuste_entrada" {{ request('tipo_ajuste') === 'ajuste_entrada' ? 'selected' : '' }}>Solo Entradas (+)</option>
                        <option value="ajuste_salida" {{ request('tipo_ajuste') === 'ajuste_salida' ? 'selected' : '' }}>Solo Salidas (-)</option>
                    </select>
                </div>
            @endif

            <button class="btn-primary" type="submit" style="display: inline-flex; align-items: center; gap: 6px;">
                <i class="fa-solid fa-magnifying-glass"></i> Consultar
            </button>

            <a class="btn-secondary" href="{{ route('inventario.reportes.index', ['tipo' => $tipo]) }}" style="display: inline-flex; align-items: center; gap: 6px;">
                Limpiar
            </a>
        </div>
    </form>

    {{-- TARJETAS KPI --}}
    <div class="rep-kpi-grid">
        @foreach($reporte['kpis'] as $kpi)
            <div class="rep-kpi-card">
                <div class="rep-kpi-label">{{ $kpi['label'] }}</div>
                <div class="rep-kpi-val" style="color: {{ $kpi['color'] }};">{{ $kpi['value'] }}</div>
            </div>
        @endforeach
    </div>

    {{-- RESUMEN POR CALIDAD (SOLO EN VALORIZADO) --}}
    @if($tipo === 'valorizado' && !empty($reporte['resumen_familias']))
        <div class="erp-table-container" style="margin-bottom: 20px;">
            <h4 style="margin: 0 0 8px 0; font-size: 14px; font-weight: 700; color: #1e293b;">
                <i class="fa-solid fa-layer-group"></i> Resumen Valorizado por Calidad
            </h4>
            <table class="erp-table">
                <thead>
                    <tr>
                        <th>Calidad</th>
                        <th style="text-align:right;">Productos</th>
                        <th style="text-align:right;">Piezas</th>
                        <th style="text-align:right;">Metros</th>
                        <th style="text-align:right;">Libras</th>
                        <th style="text-align:right;">Valor Total (USD)</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($reporte['resumen_familias'] as $rf)
                        <tr>
                            <td style="font-weight: 700;">{{ $rf['familia'] }}</td>
                            <td style="text-align:right;">{{ number_format($rf['productos']) }}</td>
                            <td style="text-align:right;">{{ number_format($rf['piezas']) }}</td>
                            <td style="text-align:right;">{{ number_format($rf['metros'], 2) }}</td>
                            <td style="text-align:right;">{{ number_format($rf['libras'], 2) }}</td>
                            <td style="text-align:right; font-weight: 700; color: #16a34a;">$ {{ number_format($rf['valor_total'], 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    {{-- TABLA PRINCIPAL --}}
    <div class="erp-table-container">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
            <strong style="font-size: 13.5px; color: #334155;">Detalle ({{ number_format(count($reporte['filas'])) }} registros)</strong>
        </div>
        <div style="max-height: 620px; overflow: auto;">
            <table class="erp-table">
                <thead>
                    <tr>
                        @foreach($reporte['columnas'] as $col)
                            @php
                                $align = in_array($col['format'] ?? 'text', ['currency', 'number', 'int'])
                                    ? 'right'
                                    : (($col['format'] ?? 'text') === 'center' ? 'center' : 'left');
                            @endphp
                            <th style="text-align: {{ $align }}; position: sticky; top: 0; z-index: 2;">
                                {{ $col['label'] }}
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse($reporte['filas'] as $fila)
                        <tr>
                            @foreach($reporte['columnas'] as $col)
                                @php
                                    $val = $fila[$col['key']] ?? '';
                                    $fmt = $col['format'] ?? 'text';
                                    $align = in_array($fmt, ['currency', 'number', 'int']) ? 'right' : ($fmt === 'center' ? 'center' : 'left');
                                @endphp
                                <td style="text-align: {{ $align }};">
                                    @if($col['key'] === 'estado')
                                        <span class="{{ $val === 'SIN STOCK' ? 'badge-sin-stock-rep' : 'badge-bajo-rep' }}">{{ $val }}</span>
                                    @elseif($col['key'] === 'tipo_label')
                                        <span style="background: {{ $val === 'ENTRADA' ? '#16a34a' : '#dc2626' }}; color:#fff; font-size:11px; font-weight:700; padding:2px 8px; border-radius:999px;">{{ $val }}</span>
                                    @elseif($fmt === 'currency')
                                        $ {{ number_format((float)$val, $col['key'] === 'costo' ? 4 : 2) }}
                                    @elseif($fmt === 'number')
                                        {{ number_format((float)$val, str_contains($col['key'], 'metro') ? 4 : 2) }}
                                    @elseif($fmt === 'int')
                                        {{ number_format((int)$val) }}
                                    @else
                                        {{ $val }}
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ count($reporte['columnas']) }}" style="text-align: center; padding: 24px; color: #64748b;">
                                No se encontraron registros con los filtros seleccionados.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                @if(!empty($reporte['fila_totales']) && count($reporte['filas']) > 0)
                    <tfoot>
                        <tr style="font-weight: 800; background: #1e293b; color: #ffffff;">
                            @foreach($reporte['columnas'] as $idx => $col)
                                @php
                                    $k = $col['key'];
                                    $fmt = $col['format'] ?? 'text';
                                    $align = in_array($fmt, ['currency', 'number', 'int']) ? 'right' : 'left';
                                @endphp
                                <td style="text-align: {{ $align }};">
                                    @if($idx === 0)
                                        TOTALES
                                    @elseif(array_key_exists($k, $reporte['fila_totales']))
                                        @if($fmt === 'currency')
                                            $ {{ number_format((float)$reporte['fila_totales'][$k], 2) }}
                                        @elseif($fmt === 'int')
                                            {{ number_format((int)$reporte['fila_totales'][$k]) }}
                                        @else
                                            {{ number_format((float)$reporte['fila_totales'][$k], 2) }}
                                        @endif
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>

</div>
@endsection
