@extends('layouts.app')

<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

@section('content')
@php
    $f = $reporte['filtros'];
    $tot = $reporte['totales'];
    $exportParams = array_filter([
        'fecha_corte'   => $f['fecha_corte'],
        'id_cliente'    => $f['id_cliente'],
        'id_vendedor'   => $f['id_vendedor'],
        'solo_vencidas' => $f['solo_vencidas'] ? 1 : null,
    ], fn($v) => $v !== null && $v !== '');
@endphp

<div class="erp-section" style="max-width: 1380px;">

    <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 12px; margin-bottom: 16px;">
        <div>
            <h2 class="erp-title" style="margin-bottom: 4px;">
                <i class="fa-solid fa-clock-rotate-left"></i> Reporte de Antigüedad de Saldos (Aging Report)
            </h2>
            <div style="font-size: 13px; color: #334155; font-weight: 600;">
                {{ $reporte['empresa']['nombre'] }} &nbsp;|&nbsp; Fecha de Corte: <strong>{{ $f['fecha_corte_fmt'] }}</strong>
                &nbsp;|&nbsp; {{ $tot['cantidad_clientes'] }} cliente(s) con {{ $tot['cantidad_docs'] }} documento(s)
            </div>
        </div>

        <div style="display: flex; gap: 8px; flex-wrap: wrap;">
            <a href="{{ route('cxc.reportes.antiguedad.pdf', $exportParams) }}" class="btn-primary" style="background: #dc2626;">
                <i class="fa-solid fa-file-pdf"></i> Descargar PDF
            </a>
            <a href="{{ route('cxc.reportes.antiguedad.excel', $exportParams) }}" class="btn-primary" style="background: #15803d;">
                <i class="fa-solid fa-file-excel"></i> Descargar Excel
            </a>
            <a href="{{ route('cxc.index') }}" class="btn-secondary">
                <i class="fa-solid fa-arrow-left"></i> Cartera
            </a>
        </div>
    </div>

    {{-- TARJETAS POR TRAMO DE MORA --}}
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(185px, 1fr)); gap: 12px; margin-bottom: 16px;">
        <div style="background: #fff; border: 1px solid #cbd5e1; border-top: 4px solid #16a34a; border-radius: 10px; padding: 12px 14px;">
            <div style="font-size: 11px; color: #475569; font-weight: 700; text-transform: uppercase;">Corriente (Al Día)</div>
            <div style="font-size: 19px; font-weight: 800; color: #15803d;">${{ number_format($tot['corriente'], 2) }}</div>
        </div>
        <div style="background: #fff; border: 1px solid #cbd5e1; border-top: 4px solid #eab308; border-radius: 10px; padding: 12px 14px;">
            <div style="font-size: 11px; color: #475569; font-weight: 700; text-transform: uppercase;">1 a 30 Días</div>
            <div style="font-size: 19px; font-weight: 800; color: #a16207;">${{ number_format($tot['d1_30'], 2) }}</div>
        </div>
        <div style="background: #fff; border: 1px solid #cbd5e1; border-top: 4px solid #f97316; border-radius: 10px; padding: 12px 14px;">
            <div style="font-size: 11px; color: #475569; font-weight: 700; text-transform: uppercase;">31 a 60 Días</div>
            <div style="font-size: 19px; font-weight: 800; color: #c2410c;">${{ number_format($tot['d31_60'], 2) }}</div>
        </div>
        <div style="background: #fff; border: 1px solid #cbd5e1; border-top: 4px solid #ef4444; border-radius: 10px; padding: 12px 14px;">
            <div style="font-size: 11px; color: #475569; font-weight: 700; text-transform: uppercase;">61 a 90 Días</div>
            <div style="font-size: 19px; font-weight: 800; color: #dc2626;">${{ number_format($tot['d61_90'], 2) }}</div>
        </div>
        <div style="background: #fff; border: 1px solid #cbd5e1; border-top: 4px solid #991b1b; border-radius: 10px; padding: 12px 14px;">
            <div style="font-size: 11px; color: #475569; font-weight: 700; text-transform: uppercase;">Más de 90 Días</div>
            <div style="font-size: 19px; font-weight: 800; color: #7f1d1d;">${{ number_format($tot['d90_mas'], 2) }}</div>
        </div>
        <div style="background: #0f172a; border-radius: 10px; padding: 12px 14px; color: #fff;">
            <div style="font-size: 11px; color: #93c5fd; font-weight: 700; text-transform: uppercase;">Total Cartera</div>
            <div style="font-size: 19px; font-weight: 800; color: #fff;">${{ number_format($tot['total_cartera'], 2) }}</div>
        </div>
    </div>

    {{-- FILTROS --}}
    <form method="GET" action="{{ route('cxc.reportes.antiguedad') }}" class="erp-search-form" style="background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 10px; padding: 14px 16px; margin-bottom: 16px;">
        <div class="search-row">
            <div>
                <label>Fecha de Corte:</label>
                <input type="date" name="fecha_corte" value="{{ $f['fecha_corte'] }}" class="search-input" required>
            </div>
            <div style="min-width: 260px;">
                <label>Cliente:</label>
                <select name="id_cliente" id="selCliAnt" class="search-input">
                    <option value="">-- Todos los Clientes --</option>
                    @foreach($clientes as $cli)
                        <option value="{{ $cli->id_cliente }}" {{ (int)$f['id_cliente'] === (int)$cli->id_cliente ? 'selected' : '' }}>
                            {{ $cli->nombre }}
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
            <div style="flex-direction: row !important; align-items: center; gap: 6px; padding-bottom: 6px;">
                <input type="checkbox" name="solo_vencidas" id="chkSoloVenc" value="1" {{ $f['solo_vencidas'] ? 'checked' : '' }}>
                <label for="chkSoloVenc" style="margin: 0 !important; cursor: pointer;">Solo facturas vencidas</label>
            </div>
            <div>
                <label>Mostrar:</label>
                <select name="per_page" class="search-input" style="min-width: 85px;" onchange="this.form.submit()">
                    @foreach([10, 15, 25, 50, 100] as $n)
                        <option value="{{ $n }}" {{ (int)($perPage ?? 15) === $n ? 'selected' : '' }}>{{ $n }} clientes</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="btn-primary"><i class="fa-solid fa-filter"></i> Calcular</button>
        </div>
    </form>

    {{-- TABLA CONSOLIDADA POR CLIENTE CON FILA EXPANDIBLE DE FACTURAS --}}
    <div class="erp-table-container">
        <table class="erp-table">
            <thead>
                <tr>
                    <th style="width: 42px;"></th>
                    <th>Cliente</th>
                    <th style="text-align: center;">Docs</th>
                    <th style="text-align: right;">Corriente</th>
                    <th style="text-align: right;">1–30 Días</th>
                    <th style="text-align: right;">31–60 Días</th>
                    <th style="text-align: right;">61–90 Días</th>
                    <th style="text-align: right;">+90 Días</th>
                    <th style="text-align: right;">Total Saldo</th>
                    <th style="text-align: center;">Acción</th>
                </tr>
            </thead>
            <tbody>
                @forelse($clientesPaginados as $idx => $cli)
                    <tr>
                        <td style="text-align: center;">
                            <button type="button" onclick="toggleDetalleAntiguedad({{ $idx }})"
                                    style="background: #3b82f6; border: none; border-radius: 5px; width: 26px; height: 26px; cursor: pointer; font-weight: 800; color: #ffffff;"
                                    title="Ver facturas de este cliente">+</button>
                        </td>
                        <td>
                            <strong style="color: #ffffff; font-size: 13.5px;">{{ $cli['nombre'] }}</strong>
                            <div style="font-size: 11.5px; color: #93c5fd;">
                                {{ $cli['codigo'] }} {!! $cli['max_mora'] > 0 ? "• <span style='color:#fca5a5; font-weight:700;'>Máx. mora: {$cli['max_mora']} días</span>" : "• <span style='color:#86efac;'>Al día</span>" !!}
                            </div>
                        </td>
                        <td style="text-align: center; font-weight: 700; color: #ffffff;">{{ $cli['cantidad_docs'] }}</td>
                        <td style="text-align: right; color: #4ade80; font-weight: 600;">${{ number_format($cli['corriente'], 2) }}</td>
                        <td style="text-align: right; color: {{ $cli['d1_30'] > 0 ? '#fde047' : '#94a3b8' }}; font-weight: {{ $cli['d1_30'] > 0 ? '700' : '400' }};">${{ number_format($cli['d1_30'], 2) }}</td>
                        <td style="text-align: right; color: {{ $cli['d31_60'] > 0 ? '#fb923c' : '#94a3b8' }}; font-weight: {{ $cli['d31_60'] > 0 ? '700' : '400' }};">${{ number_format($cli['d31_60'], 2) }}</td>
                        <td style="text-align: right; color: {{ $cli['d61_90'] > 0 ? '#f87171' : '#94a3b8' }}; font-weight: {{ $cli['d61_90'] > 0 ? '700' : '400' }};">${{ number_format($cli['d61_90'], 2) }}</td>
                        <td style="text-align: right; font-weight: 700; color: {{ $cli['d90_mas'] > 0 ? '#fca5a5' : '#94a3b8' }};">${{ number_format($cli['d90_mas'], 2) }}</td>
                        <td style="text-align: right; font-weight: 800; color: #ffffff; font-size: 14px;">${{ number_format($cli['total'], 2) }}</td>
                        <td style="text-align: center; white-space: nowrap;">
                            <a href="{{ route('cxc.reportes.estado_cuenta', $cli['id_cliente']) }}" class="btn-table" style="background: #2563eb; color: #fff; padding: 4px 8px; border-radius: 5px; text-decoration: none; font-size: 11.5px;">
                                Estado Cta.
                            </a>
                            <a href="{{ route('cxc.pagos.create', ['id_cliente' => $cli['id_cliente']]) }}" class="btn-table" style="background: #059669; color: #fff; padding: 4px 8px; border-radius: 5px; text-decoration: none; font-size: 11.5px;">
                                Cobrar
                            </a>
                        </td>
                    </tr>
                    <tr id="detAnt_{{ $idx }}" style="display: none;">
                        <td colspan="10" style="padding: 10px 18px; background: #0f172a;">
                            <table style="width: 100%; border-collapse: collapse; font-size: 12.5px; background: #0f172a; border: 1px solid #334155; color: #f1f5f9;">
                                <thead>
                                    <tr style="background: #1e3a8a; color: #ffffff;">
                                        <th style="padding: 7px 9px; text-align: left;">Documento</th>
                                        <th style="padding: 7px 9px; text-align: center;">Emisión</th>
                                        <th style="padding: 7px 9px; text-align: center;">Vencimiento</th>
                                        <th style="padding: 7px 9px; text-align: center;">Días Mora</th>
                                        <th style="padding: 7px 9px; text-align: left;">Vendedor</th>
                                        <th style="padding: 7px 9px; text-align: right;">Original</th>
                                        <th style="padding: 7px 9px; text-align: right;">Abonado</th>
                                        <th style="padding: 7px 9px; text-align: right;">Saldo Pendiente</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($cli['documentos'] as $dIdx => $doc)
                                        <tr style="border-bottom: 1px solid #334155; background-color: {{ $dIdx % 2 === 0 ? '#0f172a' : '#1e293b' }} !important;">
                                            <td style="padding: 6px 9px; font-weight: 700;">
                                                <a href="{{ route('cxc.cuentas.show', $doc['id_cxc']) }}" style="color: #38bdf8; text-decoration: none;">
                                                    {{ $doc['numero_documento'] }}
                                                </a>
                                            </td>
                                            <td style="padding: 6px 9px; text-align: center; color: #e2e8f0;">{{ $doc['fecha_emision'] }}</td>
                                            <td style="padding: 6px 9px; text-align: center; color: #ffffff;">{{ $doc['fecha_vencimiento'] }}</td>
                                            <td style="padding: 6px 9px; text-align: center; font-weight: 700; color: {{ $doc['dias_mora'] > 0 ? '#f87171' : '#4ade80' }};">
                                                {{ $doc['dias_mora'] > 0 ? $doc['dias_mora'] . ' días' : 'Al día' }}
                                            </td>
                                            <td style="padding: 6px 9px; color: #cbd5e1;">{{ $doc['vendedor'] }}</td>
                                            <td style="padding: 6px 9px; text-align: right; color: #f8fafc;">${{ number_format($doc['monto_original'], 2) }}</td>
                                            <td style="padding: 6px 9px; text-align: right; color: #4ade80;">${{ number_format($doc['monto_abonado'], 2) }}</td>
                                            <td style="padding: 6px 9px; text-align: right; font-weight: 800; color: #fbbf24;">${{ number_format($doc['saldo_pendiente'], 2) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" style="text-align: center; padding: 26px; color: #64748b;">
                            No existen saldos pendientes para la fecha de corte seleccionada.
                        </td>
                    </tr>
                @endforelse
            </tbody>
            @if(count($reporte['clientes']) > 0)
            <tfoot>
                <tr style="background: #0f172a; color: #fff; font-weight: 800;">
                    <td colspan="2" style="padding: 10px;">TOTAL GENERAL CARTERA</td>
                    <td style="text-align: center; padding: 10px;">{{ $tot['cantidad_docs'] }}</td>
                    <td style="text-align: right; padding: 10px;">${{ number_format($tot['corriente'], 2) }}</td>
                    <td style="text-align: right; padding: 10px;">${{ number_format($tot['d1_30'], 2) }}</td>
                    <td style="text-align: right; padding: 10px;">${{ number_format($tot['d31_60'], 2) }}</td>
                    <td style="text-align: right; padding: 10px;">${{ number_format($tot['d61_90'], 2) }}</td>
                    <td style="text-align: right; padding: 10px;">${{ number_format($tot['d90_mas'], 2) }}</td>
                    <td style="text-align: right; padding: 10px; color: #4ade80;">${{ number_format($tot['total_cartera'], 2) }}</td>
                    <td></td>
                </tr>
            </tfoot>
            @endif
        </table>
    </div>

    @include('cxc.partials.paginacion', ['paginator' => $clientesPaginados, 'etiqueta' => 'clientes con saldo'])
</div>

<script>
function toggleDetalleAntiguedad(idx) {
    const tr = document.getElementById('detAnt_' + idx);
    if (tr) {
        tr.style.display = tr.style.display === 'none' ? 'table-row' : 'none';
    }
}
$(document).ready(function() {
    $('#selCliAnt').select2({ placeholder: '-- Todos los Clientes --', allowClear: true, width: '100%' });
});
</script>
@endsection
