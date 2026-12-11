@extends('layouts.app')

<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

@section('content')
<div class="erp-section" style="max-width: 1360px;">

    <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 12px; margin-bottom: 16px;">
        <div>
            <h2 class="erp-title" style="margin-bottom: 4px;">
                <i class="fa-solid fa-handshake"></i> Bitácora de Promesas de Pago
            </h2>
            <div style="font-size: 13px; color: #334155; font-weight: 600;">
                Historial y cumplimiento de compromisos de pago acordados con clientes
            </div>
        </div>

        <div style="display: flex; gap: 8px; flex-wrap: wrap;">
            <a href="{{ route('cxc.cash_flow.index') }}" class="btn-primary" style="background: #7c3aed;">
                <i class="fa-solid fa-chart-line"></i> Ver Cash Flow y Alertas
            </a>
            <a href="{{ route('cxc.index') }}" class="btn-secondary">
                <i class="fa-solid fa-arrow-left"></i> Cartera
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

    {{-- FILTROS --}}
    <form method="GET" action="{{ route('cxc.promesas.index') }}" class="erp-search-form" style="background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 10px; padding: 14px 16px; margin-bottom: 16px;">
        <div class="search-row">
            <div>
                <label>Estado Promesa:</label>
                <select name="estado" class="search-input">
                    <option value="TODAS" {{ $estadoFiltro === 'TODAS' ? 'selected' : '' }}>Todas</option>
                    <option value="ACTIVAS" {{ $estadoFiltro === 'ACTIVAS' ? 'selected' : '' }}>Activas (Pendientes / Parcial)</option>
                    <option value="INCUMPLIDA" {{ $estadoFiltro === 'INCUMPLIDA' ? 'selected' : '' }}>Incumplidas (Vencidas)</option>
                    <option value="CUMPLIDA" {{ $estadoFiltro === 'CUMPLIDA' ? 'selected' : '' }}>Cumplidas (Pagadas)</option>
                    <option value="CANCELADA" {{ $estadoFiltro === 'CANCELADA' ? 'selected' : '' }}>Canceladas / Reprogramadas</option>
                </select>
            </div>

            <div style="min-width: 250px;">
                <label>Cliente:</label>
                <select name="id_cliente" id="selCliProm" class="search-input">
                    <option value="">-- Todos --</option>
                    @foreach($clientes as $cli)
                        <option value="{{ $cli->id_cliente }}" {{ (string)request('id_cliente') === (string)$cli->id_cliente ? 'selected' : '' }}>
                            {{ $cli->codigo }} — {{ $cli->nombre }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label>Canal:</label>
                <select name="canal" class="search-input">
                    <option value="">-- Todos --</option>
                    @foreach($canales as $cod => $txt)
                        <option value="{{ $cod }}" {{ request('canal') === $cod ? 'selected' : '' }}>{{ $txt }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label>Desde Fecha:</label>
                <input type="date" name="fecha_inicio" value="{{ request('fecha_inicio') }}" class="search-input">
            </div>

            <div>
                <label>Hasta Fecha:</label>
                <input type="date" name="fecha_fin" value="{{ request('fecha_fin') }}" class="search-input">
            </div>

            <div>
                <label>Mostrar:</label>
                <select name="per_page" class="search-input" style="min-width: 85px;" onchange="this.form.submit()">
                    @foreach([10, 15, 25, 50, 100] as $n)
                        <option value="{{ $n }}" {{ (int)$perPage === $n ? 'selected' : '' }}>{{ $n }} filas</option>
                    @endforeach
                </select>
            </div>

            <button type="submit" class="btn-primary"><i class="fa-solid fa-filter"></i> Filtrar</button>
        </div>
    </form>

    {{-- TABLA --}}
    <div class="erp-table-container">
        <table class="erp-table">
            <thead>
                <tr>
                    <th>Fecha Promesa</th>
                    <th>Documento</th>
                    <th>Cliente</th>
                    <th>Canal / Contacto</th>
                    <th>Observaciones</th>
                    <th style="text-align: right;">Prometido</th>
                    <th style="text-align: right;">Cumplido</th>
                    <th style="text-align: center;">Estado</th>
                    <th style="text-align: center;">Acción</th>
                </tr>
            </thead>
            <tbody>
                @forelse($promesas as $pr)
                    @php $est = $pr->estado_efectivo; @endphp
                    <tr style="{{ $est === 'CANCELADA' ? 'opacity: 0.55;' : '' }}">
                        <td style="font-weight: 700; color: #ffffff;">{{ $pr->fecha_promesa?->format('d/m/Y') }}</td>
                        <td>
                            @if($pr->cuenta)
                                <a href="{{ route('cxc.cuentas.show', $pr->id_cxc) }}" style="color: #38bdf8; font-weight: 800; text-decoration: none;">
                                    {{ $pr->cuenta->numero_documento }}
                                </a>
                            @else
                                #{{ $pr->id_cxc }}
                            @endif
                        </td>
                        <td>
                            <strong style="color: #ffffff;">{{ $pr->cliente?->nombre }}</strong>
                            <div style="font-size: 11.5px; color: #93c5fd;">{{ $pr->cliente?->codigo }}</div>
                        </td>
                        <td style="color: #e2e8f0; font-size: 12.5px;">
                            {{ $pr->canal_texto }}
                            @if($pr->contacto_cliente)
                                <div style="font-size: 11px; color: #cbd5e1;">{{ $pr->contacto_cliente }}</div>
                            @endif
                        </td>
                        <td style="color: #cbd5e1; font-size: 12px;">
                            {{ $pr->observaciones ?: '---' }}
                            @if($pr->pagoCumplimiento)
                                <div style="margin-top: 2px;">
                                    <a href="{{ route('cxc.pagos.show', $pr->id_pago_cumplimiento) }}" style="color: #4ade80; font-weight: 700; text-decoration: none;">
                                        Recibo {{ $pr->pagoCumplimiento->numero_recibo }}
                                    </a>
                                </div>
                            @endif
                        </td>
                        <td style="text-align: right; color: #fbbf24; font-weight: 700;">${{ number_format($pr->monto_prometido, 2) }}</td>
                        <td style="text-align: right; color: #4ade80; font-weight: 700;">${{ number_format($pr->monto_cumplido, 2) }}</td>
                        <td style="text-align: center;">
                            @if($est === 'CUMPLIDA')
                                <span style="background: #dcfce7; color: #166534; padding: 3px 8px; border-radius: 6px; font-size: 11px; font-weight: 700;">CUMPLIDA</span>
                            @elseif($est === 'INCUMPLIDA')
                                <span style="background: #fee2e2; color: #991b1b; padding: 3px 8px; border-radius: 6px; font-size: 11px; font-weight: 700;">INCUMPLIDA</span>
                            @elseif($est === 'PARCIAL')
                                <span style="background: #dbeafe; color: #1e40af; padding: 3px 8px; border-radius: 6px; font-size: 11px; font-weight: 700;">PARCIAL</span>
                            @elseif($est === 'CANCELADA')
                                <span style="background: #e2e8f0; color: #475569; padding: 3px 8px; border-radius: 6px; font-size: 11px; font-weight: 700;">CANCELADA</span>
                            @else
                                <span style="background: #fef3c7; color: #92400e; padding: 3px 8px; border-radius: 6px; font-size: 11px; font-weight: 700;">PENDIENTE</span>
                            @endif
                        </td>
                        <td style="text-align: center; white-space: nowrap;">
                            @if(!in_array($est, ['CUMPLIDA', 'CANCELADA']))
                                <a href="{{ route('cxc.pagos.create', ['id_cxc' => $pr->id_cxc]) }}" class="btn-table" style="background: #059669; color: #fff; text-decoration: none; font-size: 11.5px;">
                                    Cobrar
                                </a>
                                <form method="POST" action="{{ route('cxc.promesas.cancelar', $pr->id_promesa) }}" style="display: inline;"
                                      onsubmit="return confirm('¿Cancelar esta promesa?');">
                                    @csrf
                                    <button type="submit" class="btn-table btn-delete" style="font-size: 11.5px;">
                                        <i class="fa-solid fa-xmark"></i>
                                    </button>
                                </form>
                            @else
                                <span style="color: #94a3b8; font-size: 12px;">---</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" style="text-align: center; padding: 24px; color: #94a3b8;">
                            No se encontraron promesas de pago con los filtros seleccionados.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @include('cxc.partials.paginacion', ['paginator' => $promesas, 'etiqueta' => 'promesas de pago'])
</div>

<script>
$(document).ready(function() {
    $('#selCliProm').select2({ placeholder: '-- Todos --', allowClear: true, width: '100%' });
});
</script>
@endsection
