@extends('layouts.app')

@section('content')
<div class="erp-section" style="max-width: 1380px;">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; margin-bottom: 16px;">
        <div>
            <h2 class="erp-title" style="margin-bottom: 4px;">
                <i class="fa-solid fa-clock-rotate-left" style="color: #d97706;"></i> Antigüedad de Saldos por Pagar (Proveedores)
            </h2>
            <div style="font-size: 13px; color: #475569;">Corte al: <strong>{{ $reporte['fecha_corte'] }}</strong></div>
        </div>
        <div style="display: flex; gap: 8px;">
            <a href="{{ route('cxp.reportes.antiguedad.excel', request()->query()) }}" class="btn-primary" style="background: #15803d; text-decoration: none;">
                <i class="fa-solid fa-file-excel"></i> Exportar Excel
            </a>
            <a href="{{ route('cxp.index') }}" class="btn-secondary" style="text-decoration: none;">Volver a CxP</a>
        </div>
    </div>

    <form method="GET" action="{{ route('cxp.reportes.antiguedad') }}" class="erp-search-form" style="background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 10px; padding: 12px 16px; margin-bottom: 16px;">
        <div class="search-row">
            <div>
                <label>Fecha Corte:</label>
                <input type="date" name="fecha_corte" value="{{ $reporte['fecha_corte'] }}" class="search-input">
            </div>
            <div style="min-width: 240px;">
                <label>Proveedor:</label>
                <select name="id_proveedor" class="search-input">
                    <option value="">-- Todos --</option>
                    @foreach($proveedores as $p)
                        <option value="{{ $p->id_proveedor }}" {{ (string)request('id_proveedor') === (string)$p->id_proveedor ? 'selected' : '' }}>{{ $p->nombre }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label>Categoría:</label>
                <select name="categoria_gasto" class="search-input">
                    <option value="">-- Todas --</option>
                    @foreach($categorias as $cat)
                        <option value="{{ $cat }}" {{ request('categoria_gasto') === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="btn-primary">Generar</button>
        </div>
    </form>

    <div class="erp-table-container" style="overflow-x: auto;">
        <table class="erp-table" style="width: 100%;">
            <thead>
                <tr>
                    <th>Proveedor</th>
                    <th style="text-align: center;">Docs</th>
                    <th style="text-align: right;">Vigente</th>
                    <th style="text-align: right;">1-30 días</th>
                    <th style="text-align: right;">31-60 días</th>
                    <th style="text-align: right;">61-90 días</th>
                    <th style="text-align: right;">+90 días</th>
                    <th style="text-align: right;">Total por Pagar</th>
                </tr>
            </thead>
            <tbody>
                @forelse($reporte['filas'] as $f)
                    <tr>
                        <td>
                            <a href="{{ route('cxp.reportes.estado_cuenta', $f['id_proveedor']) }}" style="color: #38bdf8; font-weight: 700; text-decoration: none;">
                                {{ $f['nombre'] }}
                            </a>
                        </td>
                        <td style="text-align: center;">{{ $f['docs'] }}</td>
                        <td style="text-align: right; color: #4ade80;">${{ number_format($f['vigente'], 2) }}</td>
                        <td style="text-align: right; color: #fbbf24;">${{ number_format($f['d1_30'], 2) }}</td>
                        <td style="text-align: right; color: #fb923c;">${{ number_format($f['d31_60'], 2) }}</td>
                        <td style="text-align: right; color: #f87171;">${{ number_format($f['d61_90'], 2) }}</td>
                        <td style="text-align: right; color: #ef4444; font-weight: 800;">${{ number_format($f['d91_mas'], 2) }}</td>
                        <td style="text-align: right; color: #ffffff; font-weight: 800;">${{ number_format($f['total'], 2) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" style="text-align: center; padding: 24px; color: #94a3b8;">Sin saldos pendientes por pagar.</td>
                    </tr>
                @endforelse
            </tbody>
            <tfoot>
                @php $t = $reporte['totales']; @endphp
                <tr style="background: #0f172a; font-weight: 800; color: #ffffff;">
                    <td>TOTALES</td>
                    <td style="text-align: center;">{{ $t['docs'] }}</td>
                    <td style="text-align: right; color: #4ade80;">${{ number_format($t['vigente'], 2) }}</td>
                    <td style="text-align: right; color: #fbbf24;">${{ number_format($t['d1_30'], 2) }}</td>
                    <td style="text-align: right; color: #fb923c;">${{ number_format($t['d31_60'], 2) }}</td>
                    <td style="text-align: right; color: #f87171;">${{ number_format($t['d61_90'], 2) }}</td>
                    <td style="text-align: right; color: #ef4444;">${{ number_format($t['d91_mas'], 2) }}</td>
                    <td style="text-align: right; font-size: 15px;">${{ number_format($t['total'], 2) }}</td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>
@endsection
