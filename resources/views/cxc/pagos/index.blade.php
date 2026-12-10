@extends('layouts.app')

<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

@section('content')
@php
    $f = $reporte['filtros'];
    $tot = $reporte['totales'];
    $exportParams = array_filter([
        'fecha_inicio'     => $f['fecha_inicio'],
        'fecha_fin'        => $f['fecha_fin'],
        'forma_pago'       => $f['forma_pago'],
        'id_cliente'       => $f['id_cliente'],
        'incluir_anulados' => $f['incluir_anulados'] ? 1 : null,
    ], fn($v) => $v !== null && $v !== '');
@endphp

<div class="erp-section" style="max-width: 1340px;">

    <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 12px; margin-bottom: 16px;">
        <div>
            <h2 class="erp-title" style="margin-bottom: 4px;">
                <i class="fa-solid fa-receipt"></i> Historial y Reporte de Recibos de Cobro
            </h2>
            <div style="font-size: 13px; color: #334155; font-weight: 600;">
                {{ $reporte['empresa']['nombre'] }} &nbsp;|&nbsp; Período: <strong>{{ $f['fecha_inicio_fmt'] }}</strong> al <strong>{{ $f['fecha_fin_fmt'] }}</strong>
            </div>
        </div>

        <div style="display: flex; gap: 8px; flex-wrap: wrap;">
            <a href="{{ route('cxc.pagos.create') }}" class="btn-primary" style="background: #059669;">
                <i class="fa-solid fa-cash-register"></i> Nuevo Cobro
            </a>
            <a href="{{ route('cxc.pagos.pdf', $exportParams) }}" class="btn-primary" style="background: #dc2626;">
                <i class="fa-solid fa-file-pdf"></i> Descargar PDF
            </a>
            <a href="{{ route('cxc.pagos.excel', $exportParams) }}" class="btn-primary" style="background: #15803d;">
                <i class="fa-solid fa-file-excel"></i> Descargar Excel
            </a>
        </div>
    </div>

    {{-- RESUMEN POR FORMA DE PAGO --}}
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 12px; margin-bottom: 16px;">
        <div style="background: #fff; border: 1px solid #cbd5e1; border-left: 4px solid #059669; border-radius: 10px; padding: 14px 16px;">
            <div style="font-size: 11.5px; color: #475569; font-weight: 700; text-transform: uppercase;">Total Cobrado en Período</div>
            <div style="font-size: 22px; font-weight: 800; color: #059669;">${{ number_format($tot['total_cobrado'], 2) }}</div>
            <div style="font-size: 12px; color: #64748b;">{{ $tot['cantidad_aplicados'] }} recibo(s) válido(s)</div>
        </div>

        @foreach($reporte['resumen_formas'] as $rf)
            <div style="background: #fff; border: 1px solid #cbd5e1; border-left: 4px solid #2563eb; border-radius: 10px; padding: 14px 16px;">
                <div style="font-size: 11.5px; color: #475569; font-weight: 700; text-transform: uppercase;">{{ $rf['etiqueta'] }}</div>
                <div style="font-size: 19px; font-weight: 800; color: #0f172a;">${{ number_format($rf['monto'], 2) }}</div>
                <div style="font-size: 12px; color: #64748b;">{{ $rf['cantidad'] }} recibo(s)</div>
            </div>
        @endforeach
    </div>

    {{-- FILTROS --}}
    <form method="GET" action="{{ route('cxc.pagos.index') }}" class="erp-search-form" style="background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 10px; padding: 14px 16px; margin-bottom: 16px;">
        <div class="search-row">
            <div>
                <label>Desde:</label>
                <input type="date" name="fecha_inicio" value="{{ $f['fecha_inicio'] }}" class="search-input" required>
            </div>
            <div>
                <label>Hasta:</label>
                <input type="date" name="fecha_fin" value="{{ $f['fecha_fin'] }}" class="search-input" required>
            </div>
            <div style="min-width: 240px;">
                <label>Cliente:</label>
                <select name="id_cliente" id="filtroCliPagos" class="search-input">
                    <option value="">-- Todos --</option>
                    @foreach($clientes as $cli)
                        <option value="{{ $cli->id_cliente }}" {{ (int)$f['id_cliente'] === (int)$cli->id_cliente ? 'selected' : '' }}>
                            {{ $cli->codigo }} — {{ $cli->nombre }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label>Forma de Pago:</label>
                <select name="forma_pago" class="search-input">
                    <option value="">-- Todas --</option>
                    @foreach($formasPago as $cod => $lbl)
                        <option value="{{ $cod }}" {{ $f['forma_pago'] === (string)$cod ? 'selected' : '' }}>{{ $cod }} - {{ $lbl }}</option>
                    @endforeach
                </select>
            </div>
            <div style="flex-direction: row !important; align-items: center; gap: 6px; padding-bottom: 6px;">
                <input type="checkbox" name="incluir_anulados" id="chkAnul" value="1" {{ $f['incluir_anulados'] ? 'checked' : '' }}>
                <label for="chkAnul" style="margin: 0 !important; cursor: pointer;">Incluir Anulados</label>
            </div>
            <div>
                <label>Mostrar:</label>
                <select name="per_page" class="search-input" style="min-width: 85px;" onchange="this.form.submit()">
                    @foreach([10, 15, 25, 50, 100] as $n)
                        <option value="{{ $n }}" {{ (int)($perPage ?? 15) === $n ? 'selected' : '' }}>{{ $n }} filas</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="btn-primary"><i class="fa-solid fa-magnifying-glass"></i> Consultar</button>
        </div>
    </form>

    {{-- TABLA DE RECIBOS --}}
    <div class="erp-table-container">
        <table class="erp-table">
            <thead>
                <tr>
                    <th>Recibo N°</th>
                    <th>Fecha</th>
                    <th>Cliente</th>
                    <th>Forma de Pago</th>
                    <th>Banco / Referencia</th>
                    <th>Facturas Abonadas</th>
                    <th style="text-align: right;">Monto ($)</th>
                    <th style="text-align: center;">Estado</th>
                    <th style="text-align: center;">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse($pagosPaginados as $p)
                    <tr style="{{ $p->estado === 'ANULADO' ? 'opacity: 0.55; text-decoration: line-through;' : '' }}">
                        <td style="font-weight: 800;">
                            <a href="{{ route('cxc.pagos.show', $p->id_pago) }}" style="color: #38bdf8; text-decoration: none;">
                                {{ $p->numero_recibo }}
                            </a>
                        </td>
                        <td style="color: #f8fafc;">{{ $p->fecha_pago?->format('d/m/Y') }}</td>
                        <td>
                            <strong style="color: #ffffff;">{{ $p->cliente?->nombre }}</strong>
                            <div style="font-size: 11.5px; color: #93c5fd;">{{ $p->cliente?->codigo }}</div>
                        </td>
                        <td style="color: #e2e8f0;">{{ $p->forma_pago_texto }}</td>
                        <td style="color: #cbd5e1;">{{ trim(($p->banco ? $p->banco . ' - ' : '') . ($p->referencia ?? '')) ?: '---' }}</td>
                        <td style="font-size: 12px; color: #e2e8f0;">
                            {{ $p->detalles->map(fn($d) => $d->cuenta?->numero_documento ?: '#'.$d->id_cxc)->implode(', ') }}
                        </td>
                        <td style="text-align: right; font-weight: 800; color: #4ade80; font-size: 14px;">
                            ${{ number_format($p->monto_total, 2) }}
                        </td>
                        <td style="text-align: center;">
                            @if($p->estado === 'APLICADO')
                                <span style="background: #dcfce7; color: #166534; padding: 3px 8px; border-radius: 6px; font-size: 11px; font-weight: 700;">APLICADO</span>
                            @else
                                <span style="background: #fee2e2; color: #991b1b; padding: 3px 8px; border-radius: 6px; font-size: 11px; font-weight: 700;">ANULADO</span>
                            @endif
                        </td>
                        <td style="text-align: center; white-space: nowrap;">
                            <a href="{{ route('cxc.pagos.show', $p->id_pago) }}" class="btn-table btn-edit" title="Ver Recibo">
                                <i class="fa-solid fa-eye"></i>
                            </a>
                            <a href="{{ route('cxc.pagos.recibo_pdf', $p->id_pago) }}" class="btn-table" style="background: #dc2626; color: #fff; padding: 5px 8px; border-radius: 6px; text-decoration: none;" title="Imprimir Recibo PDF">
                                <i class="fa-solid fa-file-pdf"></i>
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" style="text-align: center; padding: 24px; color: #64748b;">
                            No se encontraron recibos de cobro en el rango consultado.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @include('cxc.partials.paginacion', ['paginator' => $pagosPaginados, 'etiqueta' => 'recibos'])
</div>

<script>
$(document).ready(function() {
    $('#filtroCliPagos').select2({ placeholder: '-- Todos --', allowClear: true, width: '100%' });
});
</script>
@endsection
