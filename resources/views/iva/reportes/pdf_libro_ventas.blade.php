<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Libro de Ventas — Normativa Ministerio de Hacienda</title>
    <style>
        @page {
            margin: 1.2cm 0.9cm 1.3cm 0.9cm;
        }
        body {
            font-family: Helvetica, Arial, sans-serif;
            font-size: 7.5px;
            color: #111827;
            margin: 0;
            padding: 0;
        }
        .legal-header {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
            border-bottom: 1.5px solid #0f172a;
            padding-bottom: 5px;
        }
        .company-name {
            font-size: 11.5px;
            font-weight: bold;
            text-transform: uppercase;
            color: #000;
            margin: 0 0 2px 0;
        }
        .book-title {
            font-size: 9.5px;
            font-weight: bold;
            text-transform: uppercase;
            color: #1e3a8a;
            margin: 0 0 2px 0;
        }
        .legal-meta {
            font-size: 7.8px;
            color: #1f2937;
        }
        .book-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            margin-bottom: 10px;
        }
        .book-table thead th {
            background-color: #f1f5f9;
            border: 0.7px solid #334155;
            padding: 4px 2.5px;
            font-size: 7px;
            font-weight: bold;
            text-align: center;
            color: #0f172a;
            word-wrap: break-word;
        }
        .book-table tbody td {
            border: 0.4px solid #cbd5e1;
            padding: 3px 2.5px;
            font-size: 7px;
            vertical-align: top;
            word-wrap: break-word;
        }
        .book-table tbody tr.anulado td {
            color: #9ca3af;
            font-style: italic;
        }
        .book-table tbody tr.nc-row td {
            color: #991b1b;
        }
        .book-table tfoot td {
            background-color: #e2e8f0;
            border: 0.8px solid #0f172a;
            padding: 4px 2.5px;
            font-size: 7.4px;
            font-weight: bold;
            color: #000;
        }
        .num {
            text-align: right;
            font-variant-numeric: tabular-nums;
            white-space: nowrap;
        }
        .center {
            text-align: center;
        }
        .mono {
            font-family: Courier, monospace;
            font-size: 6.4px;
            word-break: break-all;
        }
        .summary-box {
            width: 56%;
            margin-top: 8px;
            border: 1px solid #0f172a;
            border-collapse: collapse;
            page-break-inside: avoid;
        }
        .summary-box th {
            background-color: #1e293b;
            color: #fff;
            font-size: 7.5px;
            padding: 4px 6px;
            text-align: left;
            text-transform: uppercase;
        }
        .summary-box td {
            border-bottom: 0.5px solid #cbd5e1;
            padding: 3.5px 6px;
            font-size: 7.5px;
        }
        .summary-box tr.total-row td {
            background-color: #f1f5f9;
            border-top: 1px solid #0f172a;
            font-weight: bold;
        }
        .signatures {
            width: 100%;
            margin-top: 26px;
            border-collapse: collapse;
            page-break-inside: avoid;
        }
        .signatures td {
            width: 50%;
            text-align: center;
            padding-top: 18px;
            font-size: 7.8px;
        }
        .sig-line {
            width: 210px;
            border-top: 0.8px solid #111827;
            margin: 0 auto 4px auto;
        }
        .page-break {
            page-break-before: always;
        }
        .empty-msg {
            text-align: center;
            padding: 14px;
            color: #64748b;
            font-style: italic;
        }
    </style>
</head>
<body>
    @php
        $empresa = $reporte['empresa'];
        $f = $reporte['filtros'];
        $contrib = $reporte['contribuyentes'];
        $cf = $reporte['consumidor_final'];
        $mostrarContrib = in_array($alcance, ['contribuyentes', 'ambos'], true);
        $mostrarCf = in_array($alcance, ['consumidor_final', 'ambos'], true);
    @endphp

    {{-- ================================================================
         SECCIÓN 1: LIBRO DE VENTAS A CONTRIBUYENTES (ANEXO 1 - CCF/NC/ND)
         ================================================================ --}}
    @if($mostrarContrib)
        <table class="legal-header">
            <tr>
                <td style="width: 72%; vertical-align: top; padding-bottom: 4px;">
                    <div class="company-name">{{ $empresa['nombre'] }}</div>
                    <div class="book-title">LIBRO DE VENTAS A CONTRIBUYENTES (ANEXO 1 — F07 DTE)</div>
                    <div class="legal-meta">
                        <strong>NIT:</strong> {{ $empresa['nit'] ?: 'N/D' }} &nbsp;&nbsp;|&nbsp;&nbsp;
                        <strong>NRC:</strong> {{ $empresa['nrc'] ?: 'N/D' }} &nbsp;&nbsp;|&nbsp;&nbsp;
                        <strong>MES Y AÑO:</strong> {{ $f['periodo_texto'] }}
                    </div>
                </td>
                <td style="width: 28%; text-align: right; vertical-align: top; font-size: 7.4px; color: #334155;">
                    <div><strong>VALORES EXPRESADOS EN DÓLARES (USD)</strong></div>
                    <div>Emitido: {{ $reporte['generado_hora'] }}</div>
                    <div>Docs válidos: {{ $contrib['totales']['cantidad_validos'] }} | Anulados: {{ $contrib['totales']['cantidad_anulados'] }}</div>
                </td>
            </tr>
        </table>

        <table class="book-table">
            <thead>
                <tr>
                    <th style="width: 3%;">N°</th>
                    <th style="width: 6%;">Fecha</th>
                    <th style="width: 4%;">Tipo</th>
                    <th style="width: 14%;">N° Control DTE</th>
                    <th style="width: 13%;">Código Generación</th>
                    <th style="width: 7%;">NRC</th>
                    <th style="width: 17%;">Nombre / Razón Social del Cliente</th>
                    <th style="width: 6%;">Exentas</th>
                    <th style="width: 5.5%;">No Sujetas</th>
                    <th style="width: 6.5%;">Gravadas Locales</th>
                    <th style="width: 6%;">Débito Fiscal 13%</th>
                    <th style="width: 5.5%;">IVA Perc/Ret</th>
                    <th style="width: 6.5%;">Total Ventas</th>
                </tr>
            </thead>
            <tbody>
                @forelse($contrib['registros'] as $r)
                    @php
                        $rowClass = $r['invalidado'] ? 'anulado' : ($r['tipo_dte'] === '05' ? 'nc-row' : '');
                        $percRet = round($r['iva_percibido'] - $r['iva_retenido'], 2);
                    @endphp
                    <tr class="{{ $rowClass }}">
                        <td class="center">{{ $r['correlativo'] }}</td>
                        <td class="center">{{ $r['fecha_larga'] }}</td>
                        <td class="center">{{ $r['tipo_dte_corto'] }}</td>
                        <td class="mono">{{ $r['numero_control'] }}</td>
                        <td class="mono">{{ $r['codigo_generacion'] }}</td>
                        <td class="center">{{ $r['cliente_nrc'] ?: ($r['cliente_nit'] ?: '—') }}</td>
                        <td>{{ $r['cliente_nombre'] }}</td>
                        <td class="num">{{ number_format($r['exentas'], 2) }}</td>
                        <td class="num">{{ number_format($r['no_sujetas'], 2) }}</td>
                        <td class="num">{{ number_format($r['gravadas'], 2) }}</td>
                        <td class="num">{{ number_format($r['debito_fiscal'], 2) }}</td>
                        <td class="num">{{ number_format($percRet, 2) }}</td>
                        <td class="num"><strong>{{ number_format($r['total_ventas'], 2) }}</strong></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="13" class="empty-msg">No se registran documentos de Ventas a Contribuyentes en {{ $f['periodo_texto'] }}.</td>
                    </tr>
                @endforelse
            </tbody>
            <tfoot>
                @php
                    $tc = $contrib['totales'];
                    $totPercRet = round($tc['iva_percibido'] - $tc['iva_retenido'], 2);
                @endphp
                <tr>
                    <td colspan="7" style="text-align: right;">TOTALES LIBRO DE VENTAS A CONTRIBUYENTES:</td>
                    <td class="num">${{ number_format($tc['exentas'], 2) }}</td>
                    <td class="num">${{ number_format($tc['no_sujetas'], 2) }}</td>
                    <td class="num">${{ number_format($tc['gravadas'], 2) }}</td>
                    <td class="num">${{ number_format($tc['debito_fiscal'], 2) }}</td>
                    <td class="num">${{ number_format($totPercRet, 2) }}</td>
                    <td class="num">${{ number_format($tc['total_ventas'], 2) }}</td>
                </tr>
            </tfoot>
        </table>

        <table class="signatures">
            <tr>
                <td>
                    <div class="sig-line"></div>
                    <strong>Elaborado por / Contador</strong>
                </td>
                <td>
                    <div class="sig-line"></div>
                    <strong>Representante Legal / Auditor</strong>
                </td>
            </tr>
        </table>
    @endif

    {{-- ================================================================
         SECCIÓN 2: LIBRO DE VENTAS A CONSUMIDOR FINAL Y EXPORTACIONES (ANEXO 2)
         ================================================================ --}}
    @if($mostrarCf)
        @if($mostrarContrib)
            <div class="page-break"></div>
        @endif

        <table class="legal-header">
            <tr>
                <td style="width: 72%; vertical-align: top; padding-bottom: 4px;">
                    <div class="company-name">{{ $empresa['nombre'] }}</div>
                    <div class="book-title">LIBRO DE VENTAS A CONSUMIDOR FINAL Y EXPORTACIONES (ANEXO 2 — F07 DTE)</div>
                    <div class="legal-meta">
                        <strong>NIT:</strong> {{ $empresa['nit'] ?: 'N/D' }} &nbsp;&nbsp;|&nbsp;&nbsp;
                        <strong>NRC:</strong> {{ $empresa['nrc'] ?: 'N/D' }} &nbsp;&nbsp;|&nbsp;&nbsp;
                        <strong>MES Y AÑO:</strong> {{ $f['periodo_texto'] }}
                    </div>
                </td>
                <td style="width: 28%; text-align: right; vertical-align: top; font-size: 7.4px; color: #334155;">
                    <div><strong>VALORES EXPRESADOS EN DÓLARES (USD)</strong></div>
                    <div>Emitido: {{ $reporte['generado_hora'] }}</div>
                    <div>FE (01): {{ $cf['totales']['cantidad_fe'] }} | FEX (11): {{ $cf['totales']['cantidad_fex'] }} | Anulados: {{ $cf['totales']['cantidad_anulados'] }}</div>
                </td>
            </tr>
        </table>

        <table class="book-table">
            <thead>
                <tr>
                    <th style="width: 7%;">Fecha</th>
                    <th style="width: 5%;">Tipo</th>
                    <th style="width: 19%;">Del N° Control DTE</th>
                    <th style="width: 19%;">Al N° Control DTE</th>
                    <th style="width: 4.5%;">Docs</th>
                    <th style="width: 4.5%;">Anul.</th>
                    <th style="width: 7%;">Ventas Exentas</th>
                    <th style="width: 6.5%;">No Sujetas</th>
                    <th style="width: 9.5%;">Gravadas Locales (c/IVA)</th>
                    <th style="width: 9%;">Exportaciones (FEX 11)</th>
                    <th style="width: 9%;">Total Ventas Diarias</th>
                </tr>
            </thead>
            <tbody>
                @forelse($cf['agrupado_dia'] as $g)
                    <tr>
                        <td class="center">{{ $g['fecha_larga'] }}</td>
                        <td class="center">{{ $g['tipo_dte'] }} ({{ $g['tipo_dte_corto'] }})</td>
                        <td class="mono">{{ $g['del_numero_control'] }}</td>
                        <td class="mono">{{ $g['al_numero_control'] }}</td>
                        <td class="center">{{ $g['cantidad_docs'] }}</td>
                        <td class="center">{{ $g['cantidad_anulados'] }}</td>
                        <td class="num">{{ number_format($g['exentas'], 2) }}</td>
                        <td class="num">{{ number_format($g['no_sujetas'], 2) }}</td>
                        <td class="num">{{ number_format($g['gravadas_locales'], 2) }}</td>
                        <td class="num">{{ number_format($g['exportaciones_total'], 2) }}</td>
                        <td class="num"><strong>{{ number_format($g['total_ventas'], 2) }}</strong></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="11" class="empty-msg">No se registran documentos de Consumidor Final ni Exportaciones en {{ $f['periodo_texto'] }}.</td>
                    </tr>
                @endforelse
            </tbody>
            <tfoot>
                @php $tcf = $cf['totales']; @endphp
                <tr>
                    <td colspan="4" style="text-align: right;">TOTALES CONSUMIDOR FINAL Y EXPORTACIONES:</td>
                    <td class="center">{{ $tcf['cantidad_docs'] }}</td>
                    <td class="center">{{ $tcf['cantidad_anulados'] }}</td>
                    <td class="num">${{ number_format($tcf['exentas'], 2) }}</td>
                    <td class="num">${{ number_format($tcf['no_sujetas'], 2) }}</td>
                    <td class="num">${{ number_format($tcf['gravadas_locales'], 2) }}</td>
                    <td class="num">${{ number_format($tcf['exportaciones_total'], 2) }}</td>
                    <td class="num">${{ number_format($tcf['total_ventas'], 2) }}</td>
                </tr>
            </tfoot>
        </table>

        {{-- CUADRO LEGAL DE DETERMINACIÓN DE DÉBITO FISCAL (ART. 83 RACT) --}}
        @php $rl = $cf['resumen_legal']; @endphp
        <table class="summary-box">
            <thead>
                <tr>
                    <th colspan="2">Cuadro Resumen Legal — Determinación de Débito Fiscal (Art. 83 RACT / Anexo 2 F07)</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>Ventas Gravadas Locales (con IVA incluido)</td>
                    <td class="num">${{ number_format($rl['gravadas_con_iva'], 2) }}</td>
                </tr>
                <tr>
                    <td>Ventas Gravadas Netas (Gravadas ÷ 1.13)</td>
                    <td class="num">${{ number_format($rl['gravadas_netas'], 2) }}</td>
                </tr>
                <tr class="total-row">
                    <td>Débito Fiscal 13% (Consumidor Final)</td>
                    <td class="num">${{ number_format($rl['debito_fiscal'], 2) }}</td>
                </tr>
                <tr>
                    <td>Exportaciones Dentro de Centroamérica (Tasa 0%)</td>
                    <td class="num">${{ number_format($rl['exportaciones_ca'], 2) }}</td>
                </tr>
                <tr>
                    <td>Exportaciones Fuera de Centroamérica (Tasa 0%)</td>
                    <td class="num">${{ number_format($rl['exportaciones_fuera_ca'], 2) }}</td>
                </tr>
                <tr>
                    <td>Ventas Exentas / No Sujetas</td>
                    <td class="num">${{ number_format($rl['exentas'] + $rl['no_sujetas'], 2) }}</td>
                </tr>
                <tr class="total-row">
                    <td>TOTAL VENTAS CONSUMIDOR FINAL Y EXPORTACIONES</td>
                    <td class="num">${{ number_format($rl['total_general'], 2) }}</td>
                </tr>
            </tbody>
        </table>

        <table class="signatures">
            <tr>
                <td>
                    <div class="sig-line"></div>
                    <strong>Elaborado por / Contador</strong>
                </td>
                <td>
                    <div class="sig-line"></div>
                    <strong>Representante Legal / Auditor</strong>
                </td>
            </tr>
        </table>
    @endif

    <script type="text/php">
        if (isset($pdf)) {
            $font = $fontMetrics->get_font("helvetica", "normal");
            $pdf->page_text(690, 585, "Página {PAGE_NUM} de {PAGE_COUNT}", $font, 7.5, array(0.3, 0.3, 0.3));
        }
    </script>
</body>
</html>
