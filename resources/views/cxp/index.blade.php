@extends('layouts.app')

@section('content')
@php $baseQ = request()->except(['estado', 'page']); @endphp

<div class="erp-section" style="max-width: 1420px;">

    {{-- ENCABEZADO --}}
    <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 12px; margin-bottom: 16px;">
        <div>
            <h2 class="erp-title" style="margin-bottom: 4px;">
                <i class="fa-solid fa-file-invoice-dollar" style="color: #d97706;"></i> Cuentas por Pagar — Proveedores y Gastos
            </h2>
            <div style="font-size: 13px; color: #475569;">
                Control de compras a crédito, gastos operativos, vencimientos y egresos conectados a Bancos.
            </div>
        </div>

        <div style="display: flex; gap: 8px; flex-wrap: wrap;">
            <a href="{{ route('cxp.pagos.create') }}" class="btn-primary" style="background: #dc2626; text-decoration: none;">
                <i class="fa-solid fa-money-check-dollar"></i> Registrar Pago / Egreso
            </a>
            <a href="{{ route('cxp.cargos.create') }}" class="btn-primary" style="background: #2563eb; text-decoration: none;">
                <i class="fa-solid fa-file-circle-plus"></i> Nueva Factura / Gasto
            </a>
            <a href="{{ route('cxp.dte.importar') }}" class="btn-primary" style="background: #0d9488; text-decoration: none;">
                <i class="fa-solid fa-file-code"></i> Importar JSON DTE
            </a>
            <form method="POST" action="{{ route('cxp.sincronizar_compras') }}" style="display: inline;">
                @csrf
                <button type="submit" class="btn-primary" style="background: #0284c7; border: none; cursor: pointer;">
                    <i class="fa-solid fa-rotate"></i> Sincronizar Compras
                </button>
            </form>
            <a href="{{ route('cxp.reportes.antiguedad') }}" class="btn-secondary" style="text-decoration: none;">
                <i class="fa-solid fa-clock-rotate-left"></i> Antigüedad CxP
            </a>
        </div>
    </div>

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

    {{-- TARJETAS KPI CLICABLES --}}
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 14px; margin-bottom: 14px;">
        <a href="{{ route('cxp.index', array_merge($baseQ, ['estado' => 'ABIERTAS'])) }}"
           style="background: #fff; border: 1px solid #cbd5e1; border-left: 4px solid #d97706; border-radius: 10px; padding: 14px 16px; text-decoration: none; display: block;">
            <div style="font-size: 11px; font-weight: 800; color: #475569; text-transform: uppercase;">Total por Pagar</div>
            <div style="font-size: 24px; font-weight: 800; color: #0f172a; margin-top: 3px;">${{ number_format($kpis['total_pagar'], 2) }}</div>
            <div style="font-size: 12px; color: #64748b;">{{ $kpis['docs_abiertos'] }} documento(s) abiertos</div>
        </a>

        <a href="{{ route('cxp.index', array_merge($baseQ, ['estado' => 'VENCIDAS'])) }}"
           style="background: {{ $estadoFiltro === 'VENCIDAS' ? '#fef2f2' : '#fff' }}; border: 1px solid #cbd5e1; border-left: 4px solid #dc2626; border-radius: 10px; padding: 14px 16px; text-decoration: none; display: block;">
            <div style="font-size: 11px; font-weight: 800; color: #b91c1c; text-transform: uppercase;">Facturas Vencidas</div>
            <div style="font-size: 24px; font-weight: 800; color: #b91c1c; margin-top: 3px;">${{ number_format($kpis['total_vencido'], 2) }}</div>
            <div style="font-size: 12px; color: #991b1b; font-weight: 700;">{{ $kpis['docs_vencidos'] }} doc(s) · {{ $kpis['provs_mora'] }} prov. &rarr;</div>
        </a>

        <div style="background: #fff; border: 1px solid #cbd5e1; border-left: 4px solid #f59e0b; border-radius: 10px; padding: 14px 16px;">
            <div style="font-size: 11px; font-weight: 800; color: #475569; text-transform: uppercase;">Vence Próximos 7 Días</div>
            <div style="font-size: 24px; font-weight: 800; color: #b45309; margin-top: 3px;">${{ number_format($kpis['vence_7_dias'], 2) }}</div>
            <div style="font-size: 12px; color: #64748b;">Compromisos inmediatos</div>
        </div>

        <a href="{{ route('cxp.pagos.index') }}"
           style="background: #fff; border: 1px solid #cbd5e1; border-left: 4px solid #059669; border-radius: 10px; padding: 14px 16px; text-decoration: none; display: block;">
            <div style="font-size: 11px; font-weight: 800; color: #475569; text-transform: uppercase;">Pagado Este Mes</div>
            <div style="font-size: 24px; font-weight: 800; color: #047857; margin-top: 3px;">${{ number_format($kpis['pagado_mes'], 2) }}</div>
            <div style="font-size: 12px; color: #0284c7; font-weight: 700;">Ver historial de egresos &rarr;</div>
        </a>
    </div>

    {{-- BOTONES RÁPIDOS --}}
    <div style="display: flex; gap: 8px; flex-wrap: wrap; align-items: center; margin-bottom: 12px;">
        <span style="font-size: 12px; font-weight: 700; color: #475569;">Filtro rápido:</span>
        <a href="{{ route('cxp.index', array_merge($baseQ, ['estado' => 'ABIERTAS'])) }}"
           style="text-decoration: none; padding: 6px 14px; border-radius: 999px; font-size: 12px; font-weight: 700; border: 1px solid #2563eb; {{ $estadoFiltro === 'ABIERTAS' ? 'background: #2563eb; color: #fff;' : 'background: #fff; color: #1e40af;' }}">
            Abiertas ({{ $kpis['docs_abiertos'] }})
        </a>
        <a href="{{ route('cxp.index', array_merge($baseQ, ['estado' => 'VENCIDAS'])) }}"
           style="text-decoration: none; padding: 6px 14px; border-radius: 999px; font-size: 12px; font-weight: 800; border: 1px solid #dc2626; {{ $estadoFiltro === 'VENCIDAS' ? 'background: #dc2626; color: #fff;' : 'background: #fef2f2; color: #b91c1c;' }}">
            Solo Vencidas ({{ $kpis['docs_vencidos'] }})
        </a>
        <a href="{{ route('cxp.index', array_merge($baseQ, ['estado' => 'AL_DIA'])) }}"
           style="text-decoration: none; padding: 6px 14px; border-radius: 999px; font-size: 12px; font-weight: 700; border: 1px solid #16a34a; {{ $estadoFiltro === 'AL_DIA' ? 'background: #16a34a; color: #fff;' : 'background: #f0fdf4; color: #166534;' }}">
            Vigentes
        </a>
        <a href="{{ route('cxp.index', array_merge($baseQ, ['estado' => 'PAGADA'])) }}"
           style="text-decoration: none; padding: 6px 14px; border-radius: 999px; font-size: 12px; font-weight: 700; border: 1px solid #475569; {{ $estadoFiltro === 'PAGADA' ? 'background: #475569; color: #fff;' : 'background: #fff; color: #334155;' }}">
            Pagadas
        </a>
    </div>

    {{-- FILTROS --}}
    <form method="GET" action="{{ route('cxp.index') }}" class="erp-search-form" style="background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 10px; padding: 12px 16px; margin-bottom: 14px;">
        <input type="hidden" name="estado" value="{{ $estadoFiltro }}">
        <div class="search-row">
            <div style="min-width: 240px;">
                <label>Proveedor:</label>
                <select name="id_proveedor" class="search-input">
                    <option value="">-- Todos los Proveedores --</option>
                    @foreach($proveedores as $p)
                        <option value="{{ $p->id_proveedor }}" {{ (string)request('id_proveedor') === (string)$p->id_proveedor ? 'selected' : '' }}>
                            {{ $p->nombre }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label>Categoría Gasto:</label>
                <select name="categoria_gasto" class="search-input">
                    <option value="">-- Todas --</option>
                    @foreach($categorias as $cat)
                        <option value="{{ $cat }}" {{ request('categoria_gasto') === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label>N° Factura / Referencia:</label>
                <input type="text" name="busqueda" value="{{ request('busqueda') }}" class="search-input" placeholder="Buscar factura o proveedor...">
            </div>
            <div>
                <label>Filas:</label>
                <select name="per_page" class="search-input" style="min-width: 75px;" onchange="this.form.submit()">
                    @foreach([10, 15, 25, 50] as $n)
                        <option value="{{ $n }}" {{ (int)$perPage === $n ? 'selected' : '' }}>{{ $n }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="btn-primary"><i class="fa-solid fa-filter"></i> Filtrar</button>
            <a href="{{ route('cxp.index') }}" class="btn-secondary" style="text-decoration: none;">Limpiar</a>
        </div>
    </form>

    {{-- TABLA CARTERA CXP --}}
    <div class="erp-table-container" style="overflow-x: auto;">
        <table class="erp-table" style="width: 100%;">
            <thead>
                <tr>
                    <th>Documento</th>
                    <th>Proveedor</th>
                    <th>Categoría</th>
                    <th>Emisión</th>
                    <th>Vencimiento</th>
                    <th style="text-align: center;">Estado Plazo</th>
                    <th style="text-align: right;">Original</th>
                    <th style="text-align: right;">Pagado</th>
                    <th style="text-align: right;">Saldo Pendiente</th>
                    <th style="text-align: center;">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse($cuentas as $c)
                    @php $mora = $c->diasMora(); @endphp
                    <tr>
                        <td>
                            <div style="font-weight: 800; color: #38bdf8;">{{ $c->numero_documento }}</div>
                            <div style="font-size: 11px; color: #94a3b8;">{{ $c->tipo_documento }} · {{ $c->origen }}</div>
                        </td>
                        <td>
                            <div style="font-weight: 700; color: #ffffff;">{{ $c->proveedor?->nombre ?? '---' }}</div>
                            @if($c->observaciones)
                                <div style="font-size: 11px; color: #94a3b8;">{{ \Illuminate\Support\Str::limit($c->observaciones, 48) }}</div>
                            @endif
                        </td>
                        <td style="color: #cbd5e1; font-size: 12px;">{{ $c->categoria_gasto ?: '---' }}</td>
                        <td style="white-space: nowrap;">{{ $c->fecha_emision?->format('d/m/Y') }}</td>
                        <td style="white-space: nowrap; color: #fbbf24; font-weight: 700;">{{ $c->fecha_vencimiento?->format('d/m/Y') }}</td>
                        <td style="text-align: center;">
                            @if($c->estado === 'PAGADA')
                                <span style="background: #14532d; color: #4ade80; padding: 3px 8px; border-radius: 999px; font-size: 11px; font-weight: 700;">PAGADA</span>
                            @elseif($c->estado === 'ANULADA')
                                <span style="background: #475569; color: #e2e8f0; padding: 3px 8px; border-radius: 999px; font-size: 11px; font-weight: 700;">ANULADA</span>
                            @elseif($mora > 0)
                                <span style="background: #7f1d1d; color: #fecaca; padding: 3px 8px; border-radius: 999px; font-size: 11px; font-weight: 800;">{{ $mora }}d vencida</span>
                            @else
                                <span style="background: #1e3a8a; color: #93c5fd; padding: 3px 8px; border-radius: 999px; font-size: 11px; font-weight: 700;">Vigente</span>
                            @endif
                        </td>
                        <td style="text-align: right; color: #e2e8f0;">${{ number_format($c->monto_original, 2) }}</td>
                        <td style="text-align: right; color: #4ade80;">${{ number_format($c->monto_pagado, 2) }}</td>
                        <td style="text-align: right; font-weight: 800; color: {{ $mora > 0 ? '#f87171' : '#fbbf24' }}; font-size: 14px;">
                            ${{ number_format($c->saldo_pendiente, 2) }}
                        </td>
                        <td style="text-align: center; white-space: nowrap;">
                            @if(!in_array($c->estado, ['PAGADA', 'ANULADA'], true) && $c->saldo_pendiente > 0.004)
                                <a href="{{ route('cxp.pagos.create', ['id_cxp' => $c->id_cxp]) }}"
                                   style="background: #dc2626; color: #fff; text-decoration: none; padding: 5px 10px; border-radius: 5px; font-size: 11.5px; font-weight: 700;">
                                    $ Pagar
                                </a>
                            @endif
                            <a href="{{ route('cxp.reportes.estado_cuenta', $c->id_proveedor) }}"
                               title="Estado de Cuenta del Proveedor"
                               style="background: #334155; color: #fff; text-decoration: none; padding: 5px 8px; border-radius: 5px; font-size: 11.5px;">
                                <i class="fa-solid fa-address-card"></i>
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" style="text-align: center; padding: 28px; color: #94a3b8;">
                            No hay facturas por pagar con los filtros actuales. Puede <strong>Sincronizar Compras</strong> o registrar una <strong>Nueva Factura / Gasto</strong>.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('cxc.partials.paginacion', ['paginator' => $cuentas, 'etiqueta' => 'documentos por pagar'])
</div>
@endsection
