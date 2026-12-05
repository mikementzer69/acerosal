<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Informe de Ventas Diarias (DTE)</title>
    <style>
        @page {
            margin: 1.4cm 1.1cm 1.3cm 1.1cm;
        }
        body {
            font-family: Helvetica, Arial, sans-serif;
            font-size: 8.5px;
            color: #111827;
            margin: 0;
            padding: 0;
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        .company-name {
            font-size: 12px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            color: #000;
            margin: 0 0 3px 0;
        }
        .report-subtitle {
            font-size: 9.5px;
            font-weight: bold;
            color: #111827;
            margin: 0;
        }
        .header-meta {
            text-align: right;
            vertical-align: top;
            font-size: 8px;
            color: #1f2937;
            white-space: nowrap;
        }
        .sales-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }
        .sales-table thead th {
            border-top: 1px solid #111827;
            border-bottom: 1.2px solid #111827;
            padding: 4px 3px;
            font-size: 8.5px;
            font-weight: bold;
            text-align: left;
            color: #000;
        }
        .sales-table thead th.num {
            text-align: right;
        }
        .sales-table tbody td {
            padding: 2.8px 3px;
            font-size: 8px;
            vertical-align: top;
            border-bottom: 0.4px solid #e5e7eb;
        }
        .sales-table tbody tr.anulado td {
            color: #9ca3af;
            text-decoration: line-through;
        }
        .sales-table tfoot td {
            border-top: 1.2px solid #111827;
            padding: 5px 3px;
            font-size: 8.5px;
            font-weight: bold;
            color: #000;
        }
        .num {
            text-align: right;
            font-variant-numeric: tabular-nums;
        }
        .center {
            text-align: center;
        }
        .cliente-code {
            display: inline-block;
            min-width: 44px;
            font-family: Courier, monospace;
            font-size: 7.8px;
            color: #1f2937;
        }
        .doc-cell {
            font-family: Courier, monospace;
            font-size: 8px;
            white-space: nowrap;
        }
        .vendedor-box {
            margin-top: 18px;
            border: 1px solid #111827;
            page-break-inside: avoid;
        }
        .vendedor-box-title {
            background-color: #1e293b;
            color: #ffffff;
            font-size: 8.5px;
            font-weight: bold;
            text-transform: uppercase;
            padding: 5px 8px;
            letter-spacing: 0.4px;
        }
        .vendedor-table {
            width: 100%;
            border-collapse: collapse;
        }
        .vendedor-table th {
            background-color: #f1f5f9;
            border-bottom: 1px solid #94a3b8;
            padding: 4px 6px;
            font-size: 8px;
            font-weight: bold;
            text-align: left;
            color: #0f172a;
        }
        .vendedor-table th.num,
        .vendedor-table td.num {
            text-align: right;
        }
        .vendedor-table th.center,
        .vendedor-table td.center {
            text-align: center;
        }
        .vendedor-table td {
            padding: 4px 6px;
            font-size: 8px;
            border-bottom: 0.5px solid #cbd5e1;
        }
        .vendedor-table tfoot td {
            background-color: #f1f5f9;
            border-top: 1px solid #111827;
            border-bottom: none;
            font-weight: bold;
            font-size: 8.2px;
        }
        .empty-msg {
            text-align: center;
            padding: 18px;
            color: #6b7280;
            font-style: italic;
        }
        .footer-note {
            margin-top: 12px;
            font-size: 7px;
            color: #6b7280;
        }
    </style>
</head>
<body>
    @php
        $empresa = $reporte['empresa'];
        $filtros = $reporte['filtros'];
        $totales = $reporte['totales'];
        $registros = $reporte['registros'];
        $vendedores = $reporte['resumen_vendedores'];
        $resumenPagos = $reporte['resumen_pagos'] ?? [];
    @endphp

    <table class="header-table">
        <tr>
            <td style="width: 78%; vertical-align: top;">
                <div class="company-name">{{ $empresa['nombre'] }}</div>
                <div class="report-subtitle">
                    Informe de Ventas desde {{ $filtros['fecha_inicio_fmt'] }} hasta {{ $filtros['fecha_fin_fmt'] }} &nbsp;&nbsp; {{ $filtros['condicion_print'] }}
                </div>
            </td>
            <td class="header-meta" style="width: 22%;">
                <div>{{ $reporte['generado_en'] }}</div>
                <div style="margin-top: 3px;">&nbsp;</div>
            </td>
        </tr>
    </table>

    <table class="sales-table">
        <thead>
            <tr>
                <th style="width: 9%;">Fecha</th>
                <th style="width: 37%;">Cliente</th>
                <th style="width: 11%;">Documento</th>
                <th class="num" style="width: 9.5%;">Gravada</th>
                <th class="num" style="width: 8%;">I.V.A.</th>
                <th class="num" style="width: 8%;">Perc/Ret</th>
                <th class="num" style="width: 9.5%;">Total</th>
                <th class="num" style="width: 8%;">Saldo</th>
            </tr>
        </thead>
        <tbody>
            @forelse($registros as $r)
                <tr class="{{ $r['invalidado'] ? 'anulado' : '' }}">
                    <td>{{ $r['fecha_corta'] }}</td>
                    <td>
                        @if($r['cliente_codigo'] !== '')
                            <span class="cliente-code">{{ $r['cliente_codigo'] }}</span>
                        @endif
                        {{ \Illuminate\Support\Str::limit($r['cliente_nombre'], 34, '') }}
                    </td>
                    <td class="doc-cell">
                        {{ $r['documento_corto'] }}
                        @if($r['invalidado'])
                            <span style="font-size: 6.5px;">(ANUL)</span>
                        @endif
                    </td>
                    <td class="num">{{ number_format($r['gravada'], 2) }}</td>
                    <td class="num">{{ abs($r['iva']) > 0.0001 ? number_format($r['iva'], 2) : '' }}</td>
                    <td class="num">{{ abs($r['perc_ret']) > 0.0001 ? number_format($r['perc_ret'], 2) : '' }}</td>
                    <td class="num">{{ number_format($r['total'], 2) }}</td>
                    <td class="num">{{ abs($r['saldo']) > 0.0001 ? number_format($r['saldo'], 2) : '' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="empty-msg">
                        No se encontraron documentos de venta electrónica (DTE) para el período seleccionado.
                    </td>
                </tr>
            @endforelse
        </tbody>
        @if(!empty($registros))
            <tfoot>
                <tr>
                    <td colspan="3" class="num" style="padding-right: 12px;">Totales</td>
                    <td class="num">{{ number_format($totales['gravada'], 2) }}</td>
                    <td class="num">{{ number_format($totales['iva'], 2) }}</td>
                    <td class="num">{{ abs($totales['perc_ret']) > 0.0001 ? number_format($totales['perc_ret'], 2) : '' }}</td>
                    <td class="num">{{ number_format($totales['total'], 2) }}</td>
                    <td class="num">{{ abs($totales['saldo']) > 0.0001 ? number_format($totales['saldo'], 2) : '' }}</td>
                </tr>
            </tfoot>
        @endif
    </table>

    {{-- CUADRO RESUMEN POR CONDICIÓN Y FORMA DE PAGO --}}
    <div class="vendedor-box" style="margin-bottom: 12px;">
        <div class="vendedor-box-title">
            Resumen de Ventas por Condición y Forma de Pago
        </div>
        <table class="vendedor-table">
            <thead>
                <tr>
                    <th style="width: 14%;">Condición</th>
                    <th style="width: 26%;">Forma de Pago</th>
                    <th class="center" style="width: 8%;">Docs</th>
                    <th class="num" style="width: 11%;">Gravada</th>
                    <th class="num" style="width: 9%;">I.V.A.</th>
                    <th class="num" style="width: 11%;">Total</th>
                    <th class="num" style="width: 11%;">Saldo</th>
                    <th class="num" style="width: 10%;">% Part.</th>
                </tr>
            </thead>
            <tbody>
                @forelse($resumenPagos as $rp)
                    <tr>
                        <td>{{ $rp['condicion_texto'] }}</td>
                        <td>{{ $rp['forma_pago_texto'] }}</td>
                        <td class="center">{{ $rp['cantidad_docs'] }}</td>
                        <td class="num">${{ number_format($rp['gravada'], 2) }}</td>
                        <td class="num">${{ number_format($rp['iva'], 2) }}</td>
                        <td class="num" style="font-weight: bold;">${{ number_format($rp['total'], 2) }}</td>
                        <td class="num">{{ abs($rp['saldo']) > 0.0001 ? '$' . number_format($rp['saldo'], 2) : '-' }}</td>
                        <td class="num" style="font-weight: bold;">{{ number_format($rp['porcentaje'], 2) }}%</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="empty-msg">Sin datos de forma de pago para resumir.</td>
                    </tr>
                @endforelse
            </tbody>
            @if(!empty($resumenPagos))
                <tfoot>
                    <tr>
                        <td colspan="2">TOTAL POR FORMA DE PAGO</td>
                        <td class="center">{{ $totales['cantidad_docs'] }}</td>
                        <td class="num">${{ number_format($totales['gravada'], 2) }}</td>
                        <td class="num">${{ number_format($totales['iva'], 2) }}</td>
                        <td class="num">${{ number_format($totales['total'], 2) }}</td>
                        <td class="num">{{ abs($totales['saldo']) > 0.0001 ? '$' . number_format($totales['saldo'], 2) : '-' }}</td>
                        <td class="num">{{ $totales['total'] != 0 ? '100.00%' : '0.00%' }}</td>
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>

    {{-- CUADRO RESUMEN POR VENDEDOR --}}
    <div class="vendedor-box">
        <div class="vendedor-box-title">
            Resumen de Ventas por Vendedor (Origen: Orden de Despacho)
        </div>
        <table class="vendedor-table">
            <thead>
                <tr>
                    <th style="width: 34%;">Vendedor</th>
                    <th class="center" style="width: 10%;">Docs</th>
                    <th class="num" style="width: 12%;">Gravada</th>
                    <th class="num" style="width: 10%;">I.V.A.</th>
                    <th class="num" style="width: 10%;">Perc/Ret</th>
                    <th class="num" style="width: 13%;">Total Venta</th>
                    <th class="num" style="width: 11%;">% Partic.</th>
                </tr>
            </thead>
            <tbody>
                @forelse($vendedores as $v)
                    <tr>
                        <td>{{ $v['vendedor_nombre'] }}</td>
                        <td class="center">{{ $v['cantidad_docs'] }}</td>
                        <td class="num">${{ number_format($v['gravada'], 2) }}</td>
                        <td class="num">${{ number_format($v['iva'], 2) }}</td>
                        <td class="num">{{ abs($v['perc_ret']) > 0.0001 ? '$' . number_format($v['perc_ret'], 2) : '-' }}</td>
                        <td class="num" style="font-weight: bold;">${{ number_format($v['total'], 2) }}</td>
                        <td class="num" style="font-weight: bold;">{{ number_format($v['porcentaje'], 2) }}%</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="empty-msg">Sin ventas registradas para resumir por vendedor.</td>
                    </tr>
                @endforelse
            </tbody>
            @if(!empty($vendedores))
                <tfoot>
                    <tr>
                        <td>TOTAL VENDEDORES</td>
                        <td class="center">{{ $totales['cantidad_docs'] }}</td>
                        <td class="num">${{ number_format($totales['gravada'], 2) }}</td>
                        <td class="num">${{ number_format($totales['iva'], 2) }}</td>
                        <td class="num">{{ abs($totales['perc_ret']) > 0.0001 ? '$' . number_format($totales['perc_ret'], 2) : '-' }}</td>
                        <td class="num">${{ number_format($totales['total'], 2) }}</td>
                        <td class="num">{{ $totales['total'] != 0 ? '100.00%' : '0.00%' }}</td>
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>

    <div class="footer-note">
        Fuente: {{ $reporte['fuente'] === 'DTE_API' ? 'Facturación Electrónica (DTE) — Ministerio de Hacienda' : 'Respaldo Local ERP' }} |
        Documentos listados: {{ $totales['cantidad_docs'] }} |
        Emitido: {{ $reporte['generado_hora'] }}
    </div>

    <script type="text/php">
        if (isset($pdf)) {
            $font = $fontMetrics->getFont("Helvetica", "normal");
            $size = 8;
            $pageText = "Pag.: {PAGE_NUM} / {PAGE_COUNT}";
            $x = $pdf->get_width() - 88;
            $y = 50;
            $pdf->page_text($x, $y, $pageText, $font, $size, array(0.12, 0.16, 0.22));
        }
    </script>
</body>
</html>
