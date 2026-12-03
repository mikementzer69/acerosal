<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>{{ $reporte['titulo'] }} — {{ $reporte['empresa'] }}</title>
    <style>
        @page { margin: 14mm 12mm; }
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 9px; color: #0f172a; margin: 0; }
        .header { border-bottom: 2px solid #1e3a8a; padding-bottom: 8px; margin-bottom: 10px; }
        .header-title { font-size: 14px; font-weight: bold; color: #1e3a8a; margin: 0; }
        .header-sub { font-size: 10px; color: #334155; margin-top: 3px; }
        .header-meta { font-size: 8.5px; color: #64748b; margin-top: 2px; }
        .kpi-table { width: 100%; border-collapse: separate; border-spacing: 6px 0; margin: 0 -6px 10px -6px; }
        .kpi-cell { background: #f1f5f9; border: 1px solid #cbd5e1; border-radius: 4px; padding: 6px 8px; text-align: center; }
        .kpi-lbl { font-size: 7.5px; text-transform: uppercase; color: #475569; font-weight: bold; }
        .kpi-val { font-size: 12px; font-weight: bold; color: #0f172a; margin-top: 2px; }
        table.data { width: 100%; border-collapse: collapse; margin-top: 6px; }
        table.data th { background: #1e293b; color: #ffffff; font-weight: bold; padding: 5px 6px; border: 1px solid #1e293b; font-size: 8.5px; }
        table.data td { padding: 4px 6px; border: 1px solid #cbd5e1; font-size: 8.2px; }
        table.data tbody tr:nth-child(even) { background: #f8fafc; }
        table.data tfoot td { background: #e2e8f0; font-weight: bold; border: 1px solid #94a3b8; padding: 5px 6px; }
        .section-title { font-size: 10.5px; font-weight: bold; color: #1e3a8a; margin: 12px 0 4px 0; }
        .badge-red { background: #dc2626; color: #fff; padding: 1px 5px; border-radius: 3px; font-size: 7.5px; font-weight: bold; }
        .badge-amber { background: #d97706; color: #fff; padding: 1px 5px; border-radius: 3px; font-size: 7.5px; font-weight: bold; }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-title">{{ $reporte['empresa'] }} — {{ $reporte['titulo'] }}</div>
        <div class="header-sub">{{ $reporte['subtitulo'] }}</div>
        <div class="header-meta">Generado el: {{ $reporte['generado_en'] }} &nbsp;|&nbsp; Total registros: {{ number_format(count($reporte['filas'])) }}</div>
    </div>

    @if(!empty($reporte['kpis']))
        <table class="kpi-table">
            <tr>
                @foreach($reporte['kpis'] as $kpi)
                    <td class="kpi-cell">
                        <div class="kpi-lbl">{{ $kpi['label'] }}</div>
                        <div class="kpi-val">{{ $kpi['value'] }}</div>
                    </td>
                @endforeach
            </tr>
        </table>
    @endif

    @if($tipo === 'valorizado' && !empty($reporte['resumen_familias']))
        <div class="section-title">Resumen por Calidad</div>
        <table class="data" style="margin-bottom: 12px;">
            <thead>
                <tr>
                    <th style="text-align:left;">Calidad</th>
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
                        <td><strong>{{ $rf['familia'] }}</strong></td>
                        <td style="text-align:right;">{{ number_format($rf['productos']) }}</td>
                        <td style="text-align:right;">{{ number_format($rf['piezas']) }}</td>
                        <td style="text-align:right;">{{ number_format($rf['metros'], 2) }}</td>
                        <td style="text-align:right;">{{ number_format($rf['libras'], 2) }}</td>
                        <td style="text-align:right;"><strong>$ {{ number_format($rf['valor_total'], 2) }}</strong></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <div class="section-title">Detalle</div>
    <table class="data">
        <thead>
            <tr>
                @foreach($reporte['columnas'] as $col)
                    @php
                        $align = in_array($col['format'] ?? 'text', ['currency', 'number', 'int'])
                            ? 'right'
                            : (($col['format'] ?? 'text') === 'center' ? 'center' : 'left');
                    @endphp
                    <th style="text-align: {{ $align }};">{{ $col['label'] }}</th>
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
                                <span class="{{ $val === 'SIN STOCK' ? 'badge-red' : 'badge-amber' }}">{{ $val }}</span>
                            @elseif($col['key'] === 'tipo_label')
                                <span style="background: {{ $val === 'ENTRADA' ? '#16a34a' : '#dc2626' }}; color:#fff; padding:1px 5px; border-radius:3px; font-size:7.5px; font-weight:bold;">{{ $val }}</span>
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
                    <td colspan="{{ count($reporte['columnas']) }}" style="text-align:center; padding: 12px;">Sin registros.</td>
                </tr>
            @endforelse
        </tbody>
        @if(!empty($reporte['fila_totales']) && count($reporte['filas']) > 0)
            <tfoot>
                <tr>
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

    <script type="text/php">
        if (isset($pdf)) {
            $pdf->page_text(700, 585, "Página {PAGE_NUM} de {PAGE_COUNT}", null, 8, array(0.4, 0.45, 0.52));
        }
    </script>
</body>
</html>
