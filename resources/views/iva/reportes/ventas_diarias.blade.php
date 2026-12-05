@extends('layouts.app')

@section('content')
@php
    $empresa    = $reporte['empresa'];
    $filtros    = $reporte['filtros'];
    $totales    = $reporte['totales'];
    $registros  = $reporte['registros'];
    $vendedores = $reporte['resumen_vendedores'];
    $resumenPagos = $reporte['resumen_pagos'] ?? [];
    $resumenClientes = $reporte['resumen_clientes'] ?? [];
    $resumenProductos = $reporte['resumen_productos'] ?? [];
    $dashKpis = $reporte['dashboard_kpis'] ?? [];

    $exportParams = array_filter([
        'fecha_inicio'        => $filtros['fecha_inicio'],
        'fecha_fin'           => $filtros['fecha_fin'],
        'tipo_dte'            => $filtros['tipo_dte'],
        'condicion_operacion' => $filtros['condicion_operacion'],
        'forma_pago'          => $filtros['forma_pago'] ?? null,
        'id_vendedor'         => $filtros['id_vendedor'],
        'incluir_anulados'    => $filtros['incluir_anulados'] ? 1 : null,
    ], fn($v) => $v !== null && $v !== '');
@endphp

<div class="erp-section" style="max-width: 1360px;">

    {{-- ENCABEZADO --}}
    <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 12px; margin-bottom: 16px;">
        <div>
            <h2 class="erp-title" style="margin-bottom: 4px;">
                <i class="fa-solid fa-chart-line"></i> Informe de Ventas Diarias — Facturación Electrónica (DTE)
            </h2>
            <div style="font-size: 13px; color: #334155; font-weight: 600;">
                {{ $empresa['nombre'] }} &nbsp;|&nbsp;
                Informe de Ventas desde <strong>{{ $filtros['fecha_inicio_fmt'] }}</strong> hasta <strong>{{ $filtros['fecha_fin_fmt'] }}</strong>
                &nbsp;({{ $filtros['condicion_label'] }})
            </div>
        </div>

        {{-- BOTONES DE DESCARGA --}}
        <div style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
            <a href="{{ route('iva.reportes.ventas_diarias.pdf', $exportParams) }}"
               class="btn-primary"
               style="background: #dc2626; display: inline-flex; align-items: center; gap: 7px;">
                <i class="fa-solid fa-file-pdf"></i> Descargar PDF
            </a>

            <a href="{{ route('iva.reportes.ventas_diarias.excel', $exportParams) }}"
               class="btn-primary"
               style="background: #15803d; display: inline-flex; align-items: center; gap: 7px;">
                <i class="fa-solid fa-file-excel"></i> Descargar Excel
            </a>
        </div>
    </div>

    {{-- ERRORES DE VALIDACIÓN --}}
    @if($errors->any())
        <div style="background: #fee2e2; border: 1px solid #ef4444; color: #991b1b; padding: 12px 16px; border-radius: 8px; margin-bottom: 15px; font-size: 13px;">
            <strong><i class="fa-solid fa-triangle-exclamation"></i> Verifique los filtros:</strong>
            <ul style="margin: 6px 0 0 18px; padding: 0;">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- ADVERTENCIA DE RESPALDO LOCAL SI LA API DTE NO RESPONDIÓ --}}
    @if(!empty($reporte['advertencia']))
        <div style="background: #fef3c7; border: 1px solid #f59e0b; color: #92400e; padding: 12px 16px; border-radius: 8px; margin-bottom: 15px; font-size: 13px;">
            <i class="fa-solid fa-circle-exclamation"></i>
            <strong>Aviso de conexión DTE:</strong> {{ $reporte['advertencia'] }}
        </div>
    @endif

    {{-- FILTROS --}}
    <form method="GET" action="{{ route('iva.reportes.ventas_diarias') }}" class="erp-search-form" style="background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 10px; padding: 16px;">
        <div class="search-row">
            <div>
                <label for="fecha_inicio">Fecha Inicio:</label>
                <input type="date"
                       id="fecha_inicio"
                       name="fecha_inicio"
                       value="{{ $filtros['fecha_inicio'] }}"
                       class="search-input"
                       required>
            </div>

            <div>
                <label for="fecha_fin">Fecha Fin:</label>
                <input type="date"
                       id="fecha_fin"
                       name="fecha_fin"
                       value="{{ $filtros['fecha_fin'] }}"
                       class="search-input"
                       required>
            </div>

            <div>
                <label for="tipo_dte">Tipo Documento:</label>
                <select id="tipo_dte" name="tipo_dte" class="search-input" style="min-width: 175px;">
                    <option value="">-- Todos (Ventas DTE) --</option>
                    <option value="01" {{ $filtros['tipo_dte'] === '01' ? 'selected' : '' }}>01 - Factura (FE)</option>
                    <option value="03" {{ $filtros['tipo_dte'] === '03' ? 'selected' : '' }}>03 - Crédito Fiscal (CCF)</option>
                    <option value="05" {{ $filtros['tipo_dte'] === '05' ? 'selected' : '' }}>05 - Nota de Crédito (NC)</option>
                    <option value="06" {{ $filtros['tipo_dte'] === '06' ? 'selected' : '' }}>06 - Nota de Débito (ND)</option>
                    <option value="11" {{ $filtros['tipo_dte'] === '11' ? 'selected' : '' }}>11 - Exportación (FEX)</option>
                </select>
            </div>

            <div>
                <label for="condicion_operacion">Condición:</label>
                <select id="condicion_operacion" name="condicion_operacion" class="search-input" style="min-width: 145px;">
                    <option value="">-- Todas --</option>
                    <option value="1" {{ (string)$filtros['condicion_operacion'] === '1' ? 'selected' : '' }}>1 - Contado</option>
                    <option value="2" {{ (string)$filtros['condicion_operacion'] === '2' ? 'selected' : '' }}>2 - A Crédito</option>
                </select>
            </div>

            <div>
                <label for="forma_pago">Forma de Pago:</label>
                <select id="forma_pago" name="forma_pago" class="search-input" style="min-width: 215px;">
                    <option value="">-- Todas --</option>
                    <option value="01" {{ (string)($filtros['forma_pago'] ?? '') === '01' ? 'selected' : '' }}>01 - Efectivo (Billetes y monedas)</option>
                    <option value="05" {{ (string)($filtros['forma_pago'] ?? '') === '05' ? 'selected' : '' }}>05 - Transferencia / Depósito Bancario</option>
                    <option value="03" {{ (string)($filtros['forma_pago'] ?? '') === '03' ? 'selected' : '' }}>03 - Tarjeta Crédito</option>
                    <option value="02" {{ (string)($filtros['forma_pago'] ?? '') === '02' ? 'selected' : '' }}>02 - Tarjeta Débito</option>
                    <option value="04" {{ (string)($filtros['forma_pago'] ?? '') === '04' ? 'selected' : '' }}>04 - Cheque</option>
                </select>
            </div>

            <div>
                <label for="id_vendedor">Vendedor:</label>
                @if(!empty($esVendedor))
                    <input type="hidden" name="id_vendedor" value="{{ $filtros['id_vendedor'] }}">
                    <input type="text"
                           id="id_vendedor"
                           class="search-input"
                           style="min-width: 185px; opacity: 0.85; cursor: not-allowed;"
                           value="{{ $nombreVendedorLogueado ?: session('nombreUsuario') }}"
                           readonly>
                @else
                    <select id="id_vendedor" name="id_vendedor" class="search-input" style="min-width: 185px;">
                        <option value="">-- Todos los vendedores --</option>
                        @foreach($reporte['vendedores_disponibles'] as $vend)
                            <option value="{{ $vend['id'] }}" {{ (string)$filtros['id_vendedor'] === (string)$vend['id'] ? 'selected' : '' }}>
                                {{ $vend['nombre'] }}
                            </option>
                        @endforeach
                        <option value="SIN_VENDEDOR" {{ $filtros['id_vendedor'] === 'SIN_VENDEDOR' ? 'selected' : '' }}>
                            Sin Vendedor Asignado
                        </option>
                    </select>
                @endif
            </div>

            <div style="justify-content: flex-end; padding-bottom: 8px;">
                <label style="display: flex !important; align-items: center; gap: 6px; cursor: pointer; margin-bottom: 0 !important;">
                    <input type="checkbox" name="incluir_anulados" value="1" {{ $filtros['incluir_anulados'] ? 'checked' : '' }}>
                    <span>Incluir anulados</span>
                </label>
            </div>

            <button class="btn-primary" type="submit" style="display: inline-flex; align-items: center; gap: 6px;">
                <i class="fa-solid fa-magnifying-glass"></i> Consultar
            </button>

            <a class="btn-secondary" href="{{ route('iva.reportes.ventas_diarias') }}" style="display: inline-flex; align-items: center; gap: 6px;">
                <i class="fa-solid fa-calendar-day"></i> Hoy
            </a>
        </div>
    </form>

    {{-- TARJETAS RESUMEN --}}
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 14px; margin-bottom: 18px;">
        <div style="background: #0f172a; border: 1px solid #334155; border-left: 4px solid #38bdf8; border-radius: 10px; padding: 14px 16px; color: #f8fafc;">
            <div style="font-size: 11px; text-transform: uppercase; color: #94a3b8; font-weight: 700;">Documentos DTE</div>
            <div style="font-size: 24px; font-weight: 700; margin-top: 4px; color: #38bdf8;">{{ number_format($totales['cantidad_docs']) }}</div>
            <div style="font-size: 11px; color: #94a3b8; margin-top: 2px;">
                Fuente: {{ $reporte['fuente'] === 'DTE_API' ? 'Facturación Electrónica' : 'Respaldo ERP' }}
            </div>
        </div>

        <div style="background: #0f172a; border: 1px solid #334155; border-left: 4px solid #60a5fa; border-radius: 10px; padding: 14px 16px; color: #f8fafc;">
            <div style="font-size: 11px; text-transform: uppercase; color: #94a3b8; font-weight: 700;">Total Gravada</div>
            <div style="font-size: 24px; font-weight: 700; margin-top: 4px;">${{ number_format($totales['gravada'], 2) }}</div>
            <div style="font-size: 11px; color: #94a3b8; margin-top: 2px;">FE (c/IVA) + CCF (neto)</div>
        </div>

        <div style="background: #0f172a; border: 1px solid #334155; border-left: 4px solid #fbbf24; border-radius: 10px; padding: 14px 16px; color: #f8fafc;">
            <div style="font-size: 11px; text-transform: uppercase; color: #94a3b8; font-weight: 700;">Total I.V.A. (CCF/NC/ND)</div>
            <div style="font-size: 24px; font-weight: 700; margin-top: 4px; color: #fbbf24;">${{ number_format($totales['iva'], 2) }}</div>
            <div style="font-size: 11px; color: #94a3b8; margin-top: 2px;">Perc/Ret: ${{ number_format($totales['perc_ret'], 2) }}</div>
        </div>

        <div style="background: #0f172a; border: 1px solid #334155; border-left: 4px solid #22c55e; border-radius: 10px; padding: 14px 16px; color: #f8fafc;">
            <div style="font-size: 11px; text-transform: uppercase; color: #94a3b8; font-weight: 700;">Total Ventas</div>
            <div style="font-size: 24px; font-weight: 700; margin-top: 4px; color: #4ade80;">${{ number_format($totales['total'], 2) }}</div>
            <div style="font-size: 11px; color: #94a3b8; margin-top: 2px;">Saldo Crédito: ${{ number_format($totales['saldo'], 2) }}</div>
        </div>
    </div>

    {{-- TABLA PRINCIPAL DE VENTAS DIARIAS --}}
    <div class="erp-table-container" style="margin-bottom: 16px;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; padding: 0 4px;">
            <h3 style="margin: 0; font-size: 15px; color: #f8fafc;">
                <i class="fa-solid fa-file-invoice" style="color: #38bdf8;"></i> Detalle de Ventas Electrónicas
            </h3>
            <span style="font-size: 12px; color: #94a3b8;">
                Mostrando {{ $registrosPaginados->firstItem() ?? 0 }} - {{ $registrosPaginados->lastItem() ?? 0 }} de {{ $registrosPaginados->total() }} documento(s)
            </span>
        </div>

        <table class="erp-table">
            <thead>
                <tr>
                    <th style="width: 85px;">Fecha</th>
                    <th>Cliente</th>
                    <th style="width: 155px;">Documento</th>
                    <th style="width: 165px;">Vendedor</th>
                    <th style="text-align: right; width: 100px;">Gravada</th>
                    <th style="text-align: right; width: 88px;">I.V.A.</th>
                    <th style="text-align: right; width: 88px;">Perc/Ret</th>
                    <th style="text-align: right; width: 105px;">Total</th>
                    <th style="text-align: right; width: 92px;">Saldo</th>
                </tr>
            </thead>
            <tbody>
                @forelse($registrosPaginados as $r)
                    <tr style="{{ $r['invalidado'] ? 'opacity: 0.55; text-decoration: line-through;' : '' }}">
                        <td style="white-space: nowrap;">{{ $r['fecha_corta'] }}</td>
                        <td>
                            <div style="font-weight: 600; color: #f8fafc;">
                                @if($r['cliente_codigo'] !== '')
                                    <span style="color: #38bdf8; font-family: monospace; margin-right: 6px;">{{ $r['cliente_codigo'] }}</span>
                                @endif
                                {{ $r['cliente_nombre'] }}
                            </div>
                            @if(!empty($r['numero_orden']))
                                <div style="font-size: 11px; color: #94a3b8; margin-top: 2px;">
                                    Orden: {{ $r['numero_orden'] }}
                                </div>
                            @endif
                        </td>
                        <td>
                            <span style="display: inline-block; padding: 2px 7px; border-radius: 4px; font-size: 11px; font-weight: 700; font-family: monospace;
                                {{ $r['tipo_dte'] === '03' ? 'background: #1e3a8a; color: #93c5fd;' : ($r['tipo_dte'] === '05' ? 'background: #7f1d1d; color: #fca5a5;' : 'background: #334155; color: #e2e8f0;') }}">
                                {{ $r['documento_corto'] }}
                            </span>
                            @if($r['invalidado'])
                                <span style="background: #991b1b; color: #fecaca; padding: 1px 5px; border-radius: 3px; font-size: 10px; margin-left: 4px;">ANULADO</span>
                            @elseif($r['estado_mh'] === 'CONTINGENCIA')
                                <span style="background: #92400e; color: #fde68a; padding: 1px 5px; border-radius: 3px; font-size: 10px; margin-left: 4px;">CONT.</span>
                            @endif
                            @if($r['numero_control'])
                                <div style="font-size: 10px; color: #94a3b8; font-family: monospace; margin-top: 2px;" title="{{ $r['numero_control'] }}">
                                    {{ $r['numero_control'] }}
                                </div>
                            @endif
                        </td>
                        <td>
                            <span style="color: {{ $r['vendedor_key'] === 'SIN_VENDEDOR' ? '#94a3b8' : '#e2e8f0' }}; font-size: 13px;">
                                {{ $r['vendedor_nombre'] }}
                            </span>
                            <div style="font-size: 11px; color: #94a3b8; margin-top: 2px;">
                                {{ $r['condicion_texto'] ?? 'Contado' }} &bull; {{ $r['forma_pago_texto'] ?? 'Efectivo' }}
                            </div>
                        </td>
                        <td style="text-align: right; font-variant-numeric: tabular-nums;">
                            {{ number_format($r['gravada'], 2) }}
                        </td>
                        <td style="text-align: right; font-variant-numeric: tabular-nums;">
                            {{ abs($r['iva']) > 0.0001 ? number_format($r['iva'], 2) : '' }}
                        </td>
                        <td style="text-align: right; font-variant-numeric: tabular-nums; color: {{ $r['perc_ret'] < 0 ? '#f87171' : '#e2e8f0' }};">
                            {{ abs($r['perc_ret']) > 0.0001 ? number_format($r['perc_ret'], 2) : '' }}
                        </td>
                        <td style="text-align: right; font-weight: 700; color: #f8fafc; font-variant-numeric: tabular-nums;">
                            {{ number_format($r['total'], 2) }}
                        </td>
                        <td style="text-align: right; font-variant-numeric: tabular-nums;">
                            {{ abs($r['saldo']) > 0.0001 ? number_format($r['saldo'], 2) : '' }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="no-results" style="padding: 30px;">
                            <i class="fa-solid fa-folder-open" style="font-size: 2em; color: #64748b; display: block; margin-bottom: 8px;"></i>
                            No se encontraron documentos de venta electrónica (DTE) en el rango seleccionado.
                        </td>
                    </tr>
                @endforelse
            </tbody>
            @if(!empty($registros))
                <tfoot>
                    <tr class="total-row-edit">
                        <td colspan="4" style="text-align: right; font-size: 14px; letter-spacing: 0.4px;">TOTALES DEL PERÍODO ({{ $totales['cantidad_docs'] }} DOCS)</td>
                        <td style="text-align: right;">${{ number_format($totales['gravada'], 2) }}</td>
                        <td style="text-align: right;">${{ number_format($totales['iva'], 2) }}</td>
                        <td style="text-align: right;">{{ abs($totales['perc_ret']) > 0.0001 ? '$' . number_format($totales['perc_ret'], 2) : '-' }}</td>
                        <td style="text-align: right; color: #4ade80; font-size: 15px;">${{ number_format($totales['total'], 2) }}</td>
                        <td style="text-align: right;">{{ abs($totales['saldo']) > 0.0001 ? '$' . number_format($totales['saldo'], 2) : '-' }}</td>
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>

    {{-- PAGINACIÓN (10 REGISTROS POR PÁGINA) --}}
    @if($registrosPaginados->hasPages())
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; flex-wrap: wrap; gap: 15px; padding: 12px 18px; background: #0f172a; border: 1px solid #334155; border-radius: 8px;">
            <div style="color: #94a3b8; font-size: 13px;">
                Mostrando del <strong style="color: #ffffff;">{{ $registrosPaginados->firstItem() ?? 0 }}</strong>
                al <strong style="color: #ffffff;">{{ $registrosPaginados->lastItem() ?? 0 }}</strong>
                de un total de <strong style="color: #38bdf8;">{{ $registrosPaginados->total() }}</strong> documentos
                (Página <strong style="color: #ffffff;">{{ $registrosPaginados->currentPage() }}</strong> de {{ $registrosPaginados->lastPage() }})
            </div>
            <div class="erp-pagination" style="margin: 0;">
                {{ $registrosPaginados->onEachSide(1)->links('pagination::bootstrap-5') }}
            </div>
        </div>
    @endif

    {{-- CUADRO RESUMEN POR CONDICIÓN Y FORMA DE PAGO --}}
    <div class="erp-table-container" style="border: 1px solid #10b981; margin-bottom: 18px;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; padding: 0 4px; flex-wrap: wrap; gap: 8px;">
            <h3 style="margin: 0; font-size: 15px; color: #34d399;">
                <i class="fa-solid fa-money-check-dollar"></i> Cuadro Resumen por Condición y Forma de Pago
            </h3>
            <span style="font-size: 12px; color: #94a3b8;">
                Montos agrupados por condición (Contado / Crédito) y forma de pago homologada
            </span>
        </div>

        <table class="erp-table">
            <thead>
                <tr>
                    <th style="width: 130px;">Condición</th>
                    <th>Forma de Pago</th>
                    <th style="text-align: center; width: 100px;">Cant. Docs</th>
                    <th style="text-align: right; width: 115px;">Gravada</th>
                    <th style="text-align: right; width: 105px;">I.V.A.</th>
                    <th style="text-align: right; width: 105px;">Perc/Ret</th>
                    <th style="text-align: right; width: 125px;">Total</th>
                    <th style="text-align: right; width: 115px;">Saldo</th>
                    <th style="text-align: right; width: 140px;">% Partic.</th>
                </tr>
            </thead>
            <tbody>
                @forelse($resumenPagos as $rp)
                    <tr>
                        <td style="font-weight: 600; color: {{ $rp['condicion_operacion'] === 2 ? '#fbbf24' : '#34d399' }};">
                            {{ $rp['condicion_texto'] }}
                        </td>
                        <td style="color: #f8fafc;">{{ $rp['forma_pago_texto'] }}</td>
                        <td style="text-align: center;">{{ $rp['cantidad_docs'] }}</td>
                        <td style="text-align: right;">${{ number_format($rp['gravada'], 2) }}</td>
                        <td style="text-align: right;">${{ number_format($rp['iva'], 2) }}</td>
                        <td style="text-align: right;">{{ abs($rp['perc_ret']) > 0.0001 ? '$' . number_format($rp['perc_ret'], 2) : '-' }}</td>
                        <td style="text-align: right; font-weight: 700; color: #4ade80;">${{ number_format($rp['total'], 2) }}</td>
                        <td style="text-align: right; color: {{ abs($rp['saldo']) > 0.0001 ? '#fbbf24' : '#94a3b8' }};">{{ abs($rp['saldo']) > 0.0001 ? '$' . number_format($rp['saldo'], 2) : '-' }}</td>
                        <td style="text-align: right; font-weight: 700; color: #38bdf8;">{{ number_format($rp['porcentaje'], 2) }}%</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="no-results" style="padding: 18px;">
                            Sin datos de forma de pago para el rango seleccionado.
                        </td>
                    </tr>
                @endforelse
            </tbody>
            @if(!empty($resumenPagos))
                <tfoot>
                    <tr class="total-row-edit">
                        <td colspan="2">TOTAL POR FORMA DE PAGO</td>
                        <td style="text-align: center;">{{ $totales['cantidad_docs'] }}</td>
                        <td style="text-align: right;">${{ number_format($totales['gravada'], 2) }}</td>
                        <td style="text-align: right;">${{ number_format($totales['iva'], 2) }}</td>
                        <td style="text-align: right;">{{ abs($totales['perc_ret']) > 0.0001 ? '$' . number_format($totales['perc_ret'], 2) : '-' }}</td>
                        <td style="text-align: right; color: #4ade80;">${{ number_format($totales['total'], 2) }}</td>
                        <td style="text-align: right; color: #fbbf24;">{{ abs($totales['saldo']) > 0.0001 ? '$' . number_format($totales['saldo'], 2) : '-' }}</td>
                        <td style="text-align: right; color: #38bdf8;">{{ $totales['total'] != 0 ? '100.00%' : '0.00%' }}</td>
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>

    {{-- CUADRO RESUMEN DE VENTAS POR VENDEDOR --}}
    <div class="erp-table-container" style="border: 1px solid #3b82f6;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; padding: 0 4px; flex-wrap: wrap; gap: 8px;">
            <h3 style="margin: 0; font-size: 15px; color: #38bdf8;">
                <i class="fa-solid fa-users-line"></i> Cuadro Resumen de Ventas por Vendedor
            </h3>
            <span style="font-size: 12px; color: #94a3b8;">
                Vendedor obtenido desde la Orden de Despacho vinculada al DTE
            </span>
        </div>

        <table class="erp-table">
            <thead>
                <tr>
                    <th>Vendedor</th>
                    <th style="text-align: center; width: 110px;">Cant. Docs</th>
                    <th style="text-align: right; width: 120px;">Gravada</th>
                    <th style="text-align: right; width: 110px;">I.V.A.</th>
                    <th style="text-align: right; width: 110px;">Perc/Ret</th>
                    <th style="text-align: right; width: 130px;">Total Venta</th>
                    <th style="text-align: right; width: 190px;">% Participación</th>
                </tr>
            </thead>
            <tbody>
                @forelse($vendedores as $v)
                    <tr>
                        <td style="font-weight: 600; color: #f8fafc;">
                            <i class="fa-solid fa-user-tie" style="color: #60a5fa; margin-right: 6px;"></i>
                            {{ $v['vendedor_nombre'] }}
                        </td>
                        <td style="text-align: center;">{{ $v['cantidad_docs'] }}</td>
                        <td style="text-align: right;">${{ number_format($v['gravada'], 2) }}</td>
                        <td style="text-align: right;">${{ number_format($v['iva'], 2) }}</td>
                        <td style="text-align: right;">{{ abs($v['perc_ret']) > 0.0001 ? '$' . number_format($v['perc_ret'], 2) : '-' }}</td>
                        <td style="text-align: right; font-weight: 700; color: #4ade80;">${{ number_format($v['total'], 2) }}</td>
                        <td style="text-align: right;">
                            <div style="display: flex; align-items: center; justify-content: flex-end; gap: 8px;">
                                <div style="width: 90px; height: 8px; background: #334155; border-radius: 999px; overflow: hidden;">
                                    <div style="width: {{ max(0, min(100, $v['porcentaje'])) }}%; height: 100%; background: #38bdf8;"></div>
                                </div>
                                <strong style="min-width: 55px; color: #38bdf8;">{{ number_format($v['porcentaje'], 2) }}%</strong>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="no-results" style="padding: 20px;">
                            Sin datos de vendedores para el rango seleccionado.
                        </td>
                    </tr>
                @endforelse
            </tbody>
            @if(!empty($vendedores))
                <tfoot>
                    <tr class="total-row-edit">
                        <td>TOTAL VENDEDORES</td>
                        <td style="text-align: center;">{{ $totales['cantidad_docs'] }}</td>
                        <td style="text-align: right;">${{ number_format($totales['gravada'], 2) }}</td>
                        <td style="text-align: right;">${{ number_format($totales['iva'], 2) }}</td>
                        <td style="text-align: right;">{{ abs($totales['perc_ret']) > 0.0001 ? '$' . number_format($totales['perc_ret'], 2) : '-' }}</td>
                        <td style="text-align: right; color: #4ade80;">${{ number_format($totales['total'], 2) }}</td>
                        <td style="text-align: right; color: #38bdf8;">{{ $totales['total'] != 0 ? '100.00%' : '0.00%' }}</td>
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>

    {{-- ============================================================
         DASHBOARD EJECUTIVO VISUAL (VENDEDOR, PRODUCTO, CLIENTE, 80/20)
    ============================================================= --}}
    @if(!empty($vendedores) || !empty($resumenClientes) || !empty($resumenProductos))
        <div style="margin-top: 22px;">
            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px; flex-wrap: wrap; gap: 8px;">
                <h3 style="margin: 0; font-size: 16px; color: #f8fafc;">
                    <i class="fa-solid fa-chart-pie" style="color: #38bdf8;"></i>
                    Dashboard Ejecutivo de Facturación y Análisis 80/20 (Pareto)
                </h3>
                <span style="font-size: 12px; color: #94a3b8;">
                    Período: {{ $filtros['fecha_inicio_fmt'] }} al {{ $filtros['fecha_fin_fmt'] }}
                </span>
            </div>

            {{-- 4 TARJETAS KPI PRINCIPALES --}}
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(230px, 1fr)); gap: 14px; margin-bottom: 18px;">
                <div style="background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%); border: 1px solid #38bdf8; border-left: 4px solid #38bdf8; border-radius: 10px; padding: 14px 16px;">
                    <div style="font-size: 11px; text-transform: uppercase; color: #38bdf8; font-weight: 700; letter-spacing: 0.5px;">
                        <i class="fa-solid fa-trophy"></i> Vendedor con Más Ventas
                    </div>
                    <div style="font-size: 15px; font-weight: 800; color: #f8fafc; margin-top: 6px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                        {{ $dashKpis['top_vendedor']['vendedor_nombre'] ?? 'Sin datos' }}
                    </div>
                    <div style="font-size: 13px; color: #4ade80; font-weight: 700; margin-top: 4px;">
                        ${{ number_format($dashKpis['top_vendedor']['total'] ?? 0, 2) }}
                        <span style="color: #94a3b8; font-weight: 500; font-size: 11.5px;">
                            ({{ number_format($dashKpis['top_vendedor']['porcentaje'] ?? 0, 1) }}% &bull; {{ $dashKpis['top_vendedor']['cantidad_docs'] ?? 0 }} docs)
                        </span>
                    </div>
                </div>

                <div style="background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%); border: 1px solid #10b981; border-left: 4px solid #10b981; border-radius: 10px; padding: 14px 16px;">
                    <div style="font-size: 11px; text-transform: uppercase; color: #34d399; font-weight: 700; letter-spacing: 0.5px;">
                        <i class="fa-solid fa-building-user"></i> Cliente que Más Compra
                    </div>
                    <div style="font-size: 15px; font-weight: 800; color: #f8fafc; margin-top: 6px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="{{ $dashKpis['top_cliente']['cliente_nombre'] ?? '' }}">
                        {{ $dashKpis['top_cliente']['cliente_nombre'] ?? 'Sin datos' }}
                    </div>
                    <div style="font-size: 13px; color: #4ade80; font-weight: 700; margin-top: 4px;">
                        ${{ number_format($dashKpis['top_cliente']['total'] ?? 0, 2) }}
                        <span style="color: #94a3b8; font-weight: 500; font-size: 11.5px;">
                            ({{ number_format($dashKpis['top_cliente']['porcentaje'] ?? 0, 1) }}% &bull; {{ $dashKpis['top_cliente']['cantidad_docs'] ?? 0 }} docs)
                        </span>
                    </div>
                </div>

                <div style="background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%); border: 1px solid #f59e0b; border-left: 4px solid #f59e0b; border-radius: 10px; padding: 14px 16px;">
                    <div style="font-size: 11px; text-transform: uppercase; color: #fbbf24; font-weight: 700; letter-spacing: 0.5px;">
                        <i class="fa-solid fa-box-open"></i> Producto Más Vendido
                    </div>
                    <div style="font-size: 14px; font-weight: 800; color: #f8fafc; margin-top: 6px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="{{ $dashKpis['top_producto']['descripcion'] ?? '' }}">
                        {{ $dashKpis['top_producto']['descripcion'] ?? 'Sin detalle vinculado' }}
                    </div>
                    <div style="font-size: 13px; color: #fbbf24; font-weight: 700; margin-top: 4px;">
                        ${{ number_format($dashKpis['top_producto']['venta_neta'] ?? 0, 2) }}
                        <span style="color: #94a3b8; font-weight: 500; font-size: 11.5px;">
                            ({{ number_format($dashKpis['top_producto']['total_libras'] ?? 0, 1) }} lb &bull; {{ $dashKpis['top_producto']['cortes'] ?? 0 }} cortes)
                        </span>
                    </div>
                </div>

                <div style="background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%); border: 1px solid #a855f7; border-left: 4px solid #a855f7; border-radius: 10px; padding: 14px 16px;">
                    <div style="font-size: 11px; text-transform: uppercase; color: #c084fc; font-weight: 700; letter-spacing: 0.5px;">
                        <i class="fa-solid fa-chart-line"></i> Concentración Pareto 80/20
                    </div>
                    <div style="font-size: 14px; font-weight: 800; color: #f8fafc; margin-top: 6px;">
                        {{ $dashKpis['pareto_clientes_a_count'] ?? 0 }} de {{ $dashKpis['pareto_clientes_total'] ?? 0 }} clientes (Clase A)
                    </div>
                    <div style="font-size: 12px; color: #c084fc; font-weight: 600; margin-top: 4px;">
                        {{ $dashKpis['pareto_productos_a_count'] ?? 0 }} de {{ $dashKpis['pareto_productos_total'] ?? 0 }} productos generan el 80%
                    </div>
                </div>
            </div>

            {{-- GRÁFICOS VISUALES (CHART.JS) --}}
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(360px, 1fr)); gap: 16px; margin-bottom: 18px;">
                <div class="erp-table-container" style="border: 1px solid #334155; padding: 16px;">
                    <h4 style="margin: 0 0 10px 0; font-size: 13.5px; color: #38bdf8;">
                        <i class="fa-solid fa-chart-bar"></i> Ventas por Vendedor ($)
                    </h4>
                    <div style="height: 240px; position: relative;">
                        <canvas id="chartVendedoresDash"></canvas>
                    </div>
                </div>

                <div class="erp-table-container" style="border: 1px solid #334155; padding: 16px;">
                    <h4 style="margin: 0 0 10px 0; font-size: 13.5px; color: #fbbf24;">
                        <i class="fa-solid fa-chart-area"></i> Curva Pareto 80/20 — Top Productos
                    </h4>
                    <div style="height: 240px; position: relative;">
                        <canvas id="chartParetoProductos"></canvas>
                    </div>
                </div>
            </div>

            {{-- TABLAS PARETO 80/20: TOP PRODUCTOS Y TOP CLIENTES --}}
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(420px, 1fr)); gap: 16px;">
                <div class="erp-table-container" style="border: 1px solid #f59e0b;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; padding: 0 4px;">
                        <h4 style="margin: 0; font-size: 14px; color: #fbbf24;">
                            <i class="fa-solid fa-cubes"></i> Top 10 Productos Más Vendidos (80/20)
                        </h4>
                        <span style="font-size: 11px; color: #94a3b8;">A = 80% | B = 15% | C = 5%</span>
                    </div>
                    <table class="erp-table">
                        <thead>
                            <tr>
                                <th>Producto</th>
                                <th style="text-align: right; width: 75px;">Libras</th>
                                <th style="text-align: right; width: 95px;">Venta Neta</th>
                                <th style="text-align: right; width: 72px;">% Acum.</th>
                                <th style="text-align: center; width: 55px;">ABC</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse(array_slice($resumenProductos, 0, 10) as $pr)
                                <tr>
                                    <td style="font-size: 12px;">
                                        <strong style="color: #fbbf24;">{{ $pr['codigo'] }}</strong>
                                        <span style="color: #f8fafc;">{{ \Illuminate\Support\Str::limit($pr['descripcion'], 38) }}</span>
                                    </td>
                                    <td style="text-align: right; font-size: 12px;">{{ number_format($pr['total_libras'], 1) }}</td>
                                    <td style="text-align: right; font-weight: 700; color: #4ade80; font-size: 12px;">${{ number_format($pr['venta_neta'], 2) }}</td>
                                    <td style="text-align: right; color: #38bdf8; font-size: 12px;">{{ number_format($pr['acumulado_pct'], 1) }}%</td>
                                    <td style="text-align: center;">
                                        <span style="display:inline-block; padding:2px 7px; border-radius:999px; font-size:11px; font-weight:800; background:{{ $pr['clase_abc']==='A' ? '#065f46' : ($pr['clase_abc']==='B' ? '#92400e' : '#334155') }}; color:{{ $pr['clase_abc']==='A' ? '#6ee7b7' : ($pr['clase_abc']==='B' ? '#fde68a' : '#cbd5e1') }};">
                                            {{ $pr['clase_abc'] }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="no-results" style="padding:16px;">Sin detalle de productos en este rango.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="erp-table-container" style="border: 1px solid #10b981;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; padding: 0 4px;">
                        <h4 style="margin: 0; font-size: 14px; color: #34d399;">
                            <i class="fa-solid fa-crown"></i> Top 10 Clientes que Más Compran (80/20)
                        </h4>
                        <span style="font-size: 11px; color: #94a3b8;">A = 80% | B = 15% | C = 5%</span>
                    </div>
                    <table class="erp-table">
                        <thead>
                            <tr>
                                <th>Cliente</th>
                                <th style="text-align: center; width: 55px;">Docs</th>
                                <th style="text-align: right; width: 95px;">Total ($)</th>
                                <th style="text-align: right; width: 72px;">% Acum.</th>
                                <th style="text-align: center; width: 55px;">ABC</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse(array_slice($resumenClientes, 0, 10) as $cl)
                                <tr>
                                    <td style="font-size: 12px; color: #f8fafc;">
                                        {{ \Illuminate\Support\Str::limit($cl['cliente_nombre'], 40) }}
                                    </td>
                                    <td style="text-align: center; font-size: 12px;">{{ $cl['cantidad_docs'] }}</td>
                                    <td style="text-align: right; font-weight: 700; color: #4ade80; font-size: 12px;">${{ number_format($cl['total'], 2) }}</td>
                                    <td style="text-align: right; color: #38bdf8; font-size: 12px;">{{ number_format($cl['acumulado_pct'], 1) }}%</td>
                                    <td style="text-align: center;">
                                        <span style="display:inline-block; padding:2px 7px; border-radius:999px; font-size:11px; font-weight:800; background:{{ $cl['clase_abc']==='A' ? '#065f46' : ($cl['clase_abc']==='B' ? '#92400e' : '#334155') }}; color:{{ $cl['clase_abc']==='A' ? '#6ee7b7' : ($cl['clase_abc']==='B' ? '#fde68a' : '#cbd5e1') }};">
                                            {{ $cl['clase_abc'] }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="no-results" style="padding:16px;">Sin clientes en este rango.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                if (typeof Chart === 'undefined') return;

                const vendedoresData = @json(array_slice($vendedores, 0, 8));
                const ctxV = document.getElementById('chartVendedoresDash');
                if (ctxV && vendedoresData.length > 0) {
                    new Chart(ctxV, {
                        type: 'bar',
                        data: {
                            labels: vendedoresData.map(v => v.vendedor_nombre),
                            datasets: [{
                                label: 'Total Venta ($)',
                                data: vendedoresData.map(v => v.total),
                                backgroundColor: '#38bdf8',
                                borderRadius: 6
                            }]
                        },
                        options: {
                            indexAxis: 'y',
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: { legend: { display: false } },
                            scales: {
                                x: { ticks: { color: '#94a3b8' }, grid: { color: '#1e293b' } },
                                y: { ticks: { color: '#e2e8f0', font: { size: 11 } }, grid: { display: false } }
                            }
                        }
                    });
                }

                const prodData = @json(array_slice($resumenProductos, 0, 10));
                const ctxP = document.getElementById('chartParetoProductos');
                if (ctxP && prodData.length > 0) {
                    new Chart(ctxP, {
                        data: {
                            labels: prodData.map(p => p.codigo !== '-' ? p.codigo : p.descripcion.substring(0, 14)),
                            datasets: [
                                {
                                    type: 'bar',
                                    label: 'Venta Neta ($)',
                                    data: prodData.map(p => p.venta_neta),
                                    backgroundColor: prodData.map(p => p.clase_abc === 'A' ? '#10b981' : (p.clase_abc === 'B' ? '#f59e0b' : '#64748b')),
                                    borderRadius: 5,
                                    yAxisID: 'y'
                                },
                                {
                                    type: 'line',
                                    label: '% Acumulado (80/20)',
                                    data: prodData.map(p => p.acumulado_pct),
                                    borderColor: '#f97316',
                                    backgroundColor: '#f97316',
                                    tension: 0.25,
                                    yAxisID: 'y1'
                                }
                            ]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: { legend: { labels: { color: '#cbd5e1', font: { size: 11 } } } },
                            scales: {
                                x: { ticks: { color: '#cbd5e1', font: { size: 10 } }, grid: { display: false } },
                                y: { position: 'left', ticks: { color: '#94a3b8' }, grid: { color: '#1e293b' } },
                                y1: { position: 'right', min: 0, max: 100, ticks: { color: '#f97316', callback: v => v + '%' }, grid: { drawOnChartArea: false } }
                            }
                        }
                    });
                }
            });
        </script>
    @endif

</div>

<style>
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
}
.erp-pagination .page-link {
    background-color: #1e293b !important;
    border: 1px solid #334155 !important;
    color: #e2e8f0 !important;
    padding: 7px 13px;
    border-radius: 6px;
    text-decoration: none;
    font-size: 0.88rem;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    transition: all 0.2s ease;
}
.erp-pagination .page-item.active .page-link {
    background-color: #3b82f6 !important;
    border-color: #3b82f6 !important;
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
@endsection
