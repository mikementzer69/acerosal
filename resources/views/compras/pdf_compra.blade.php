<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <style>
        @page { margin: 14mm 12mm 14mm 12mm; }
        body { font-family: DejaVu Sans, sans-serif; color: #1e293b; font-size: 8.4pt; line-height: 1.35; }
        .header {
            background: #0f172a; color: #ffffff; padding: 14px 18px; border-radius: 6px;
            border-left: 6px solid {{ $datos['es_borrador'] ? '#f59e0b' : '#2563eb' }};
            margin-bottom: 12px;
        }
        .header h1 { margin: 0 0 3px 0; font-size: 14pt; }
        .header .sub { margin: 0; font-size: 8.5pt; color: #cbd5e1; }
        .badge {
            display: inline-block; padding: 3px 9px; border-radius: 10px;
            font-size: 7.5pt; font-weight: bold; margin-top: 6px;
            background: {{ $datos['es_borrador'] ? '#f59e0b' : '#10b981' }};
            color: {{ $datos['es_borrador'] ? '#0f172a' : '#ffffff' }};
        }
        table.meta { width: 100%; border-collapse: collapse; margin-bottom: 12px; font-size: 8.2pt; }
        table.meta td { padding: 5px 8px; border: 1px solid #cbd5e1; background: #f8fafc; }
        table.meta td.lbl { width: 18%; font-weight: bold; background: #e2e8f0; color: #334155; }

        h3 {
            font-size: 9.8pt; color: #0f172a; border-bottom: 2px solid #0ea5e9;
            padding-bottom: 3px; margin: 12px 0 6px 0; text-transform: uppercase;
        }
        table.grid { width: 100%; border-collapse: collapse; margin-bottom: 10px; font-size: 7.6pt; }
        table.grid th {
            background: #1e293b; color: #ffffff; padding: 5px 6px; border: 1px solid #1e293b;
            text-align: left; font-weight: bold;
        }
        table.grid td { padding: 4.5px 6px; border: 1px solid #cbd5e1; vertical-align: middle; }
        table.grid tr:nth-child(even) td { background: #f8fafc; }
        table.grid tfoot td {
            background: #e2e8f0; font-weight: bold; color: #0f172a; border: 1px solid #94a3b8;
        }
        .num { text-align: right; }
        .center { text-align: center; }

        .totales-box {
            border: 1.5px solid #0f172a; border-radius: 6px; padding: 10px 14px;
            background: #f8fafc; margin-top: 10px;
        }
        .totales-grid { width: 100%; border-collapse: collapse; font-size: 8.5pt; }
        .totales-grid td { padding: 3px 6px; }
        .totales-grid tr.grand td {
            border-top: 1.5px solid #0f172a; padding-top: 6px; font-size: 10pt; font-weight: bold; color: #0f172a;
        }
        .footer {
            position: fixed; bottom: -8mm; left: 0; right: 0; text-align: center;
            font-size: 7pt; color: #64748b; border-top: 1px solid #cbd5e1; padding-top: 3px;
        }
    </style>
</head>
<body>

<div class="footer">
    {{ $datos['empresa_nombre'] }} &bull; {{ $datos['es_borrador'] ? 'BORRADOR DE COMPRA (EN REVISIÓN)' : 'COMPRA REGISTRADA' }} &bull; Generado el {{ $datos['generado_en'] }}
</div>

<div class="header">
    <h1>{{ $datos['empresa_nombre'] }}</h1>
    <p class="sub">
        {{ $datos['es_borrador'] ? 'Reporte Previo de Borrador de Compra' : 'Comprobante de Detalle de Compra' }}
        &bull; Factura: <strong>{{ $datos['numero_factura'] }}</strong>
    </p>
    <span class="badge">
        {{ $datos['es_borrador'] ? 'BORRADOR / EN REVISIÓN' : 'COMPRA REGISTRADA #' . ($datos['id_compra'] ?? '') }}
    </span>
</div>

<table class="meta">
    <tr>
        <td class="lbl">Proveedor:</td>
        <td><strong>{{ $datos['proveedor_nombre'] }}</strong></td>
        <td class="lbl">N° Factura:</td>
        <td>{{ $datos['numero_factura'] }}</td>
    </tr>
    <tr>
        <td class="lbl">Fecha Ingreso:</td>
        <td>{{ $datos['fecha_ingreso'] }}</td>
        <td class="lbl">Fecha Emisión:</td>
        <td>{{ $datos['fecha_emision'] }}</td>
    </tr>
    <tr>
        <td class="lbl">Moneda / Tasa:</td>
        <td>{{ $datos['moneda'] }} (Tasa: {{ number_format($datos['tasa_cambio'], 4) }})</td>
        <td class="lbl">Tipo Facturación:</td>
        <td>{{ strtoupper($datos['tipo_facturacion']) }}</td>
    </tr>
</table>

<h3>1. Resumen por Calidad / Familia</h3>
<table class="grid">
    <thead>
        <tr>
            <th>Calidad / Familia</th>
            <th>N° Factura</th>
            <th class="num">Peso (KG)</th>
            <th class="num">Peso (LB)</th>
            <th class="num">Importe (EUR)</th>
            <th class="num">Importe (USD)</th>
            <th class="num">CIF / lb</th>
            <th class="num">Bodega / lb</th>
            <th class="num">Total Familia (USD)</th>
        </tr>
    </thead>
    <tbody>
        @forelse($datos['familias'] as $f)
            <tr>
                <td><strong>{{ $f['nombre'] }}</strong></td>
                <td>{{ $f['numero_factura'] }}</td>
                <td class="num">{{ number_format($f['peso_kg'], 4) }}</td>
                <td class="num">{{ number_format($f['peso_lb'], 4) }}</td>
                <td class="num">€ {{ number_format($f['importe_eur'], 2) }}</td>
                <td class="num">$ {{ number_format($f['importe_usd'], 2) }}</td>
                <td class="num">$ {{ number_format($f['precio_cif'], 4) }}</td>
                <td class="num"><strong>$ {{ number_format($f['costo_bodega_lb'], 4) }}</strong></td>
                <td class="num"><strong>$ {{ number_format($f['total_familia'], 2) }}</strong></td>
            </tr>
        @empty
            <tr><td colspan="9" class="center">Sin familias registradas.</td></tr>
        @endforelse
    </tbody>
    @if(!empty($datos['familias']))
        <tfoot>
            <tr>
                <td colspan="2">TOTALES</td>
                <td class="num">{{ number_format($datos['totales']['peso_kg'], 4) }}</td>
                <td class="num">{{ number_format($datos['totales']['peso_lb'], 4) }}</td>
                <td class="num">€ {{ number_format($datos['totales']['importe_eur'], 2) }}</td>
                <td class="num">$ {{ number_format($datos['totales']['importe_usd'], 2) }}</td>
                <td class="num">-</td>
                <td class="num">-</td>
                <td class="num">$ {{ number_format($datos['totales']['total_factura_usd'], 2) }}</td>
            </tr>
        </tfoot>
    @endif
</table>

<h3>2. Detalle de Productos Comprados</h3>
<table class="grid">
    <thead>
        <tr>
            <th>Calidad</th>
            <th>Código</th>
            <th>Producto</th>
            <th class="num">Cant.</th>
            <th class="num">Peso KG</th>
            <th class="num">Peso LB</th>
            <th class="num">P. KG (USD)</th>
            <th class="num">Importe (EUR)</th>
            <th class="num">Importe (USD)</th>
        </tr>
    </thead>
    <tbody>
        @forelse($datos['productos'] as $p)
            <tr>
                <td>{{ $p['familia'] }}</td>
                <td>{{ $p['codigo'] }}</td>
                <td>{{ $p['descripcion'] }}</td>
                <td class="num">{{ number_format($p['cantidad'], 2) }}</td>
                <td class="num">{{ number_format($p['peso_kg'], 4) }}</td>
                <td class="num">{{ number_format($p['peso_lb'], 4) }}</td>
                <td class="num">$ {{ number_format($p['precio_kg_usd'], 4) }}</td>
                <td class="num">€ {{ number_format($p['importe_eur'], 2) }}</td>
                <td class="num"><strong>$ {{ number_format($p['importe_usd'], 2) }}</strong></td>
            </tr>
        @empty
            <tr><td colspan="9" class="center">Sin productos registrados.</td></tr>
        @endforelse
    </tbody>
</table>

<h3>3. Costos Adicionales (Flete, Aduana, Otros)</h3>
<table class="grid">
    <thead>
        <tr>
            <th>Concepto de Costo</th>
            <th class="num" style="width: 20%;">Valor (EUR)</th>
            <th class="num" style="width: 20%;">Valor (USD)</th>
        </tr>
    </thead>
    <tbody>
        @forelse($datos['costos'] as $c)
            <tr>
                <td>{{ $c['nombre'] }}</td>
                <td class="num">€ {{ number_format($c['valor_eur'], 2) }}</td>
                <td class="num">$ {{ number_format($c['valor_usd'], 2) }}</td>
            </tr>
        @empty
            <tr><td colspan="3" class="center">Sin costos adicionales registrados.</td></tr>
        @endforelse
    </tbody>
    @if(!empty($datos['costos']))
        <tfoot>
            <tr>
                <td>TOTAL COSTOS ADICIONALES</td>
                <td class="num">-</td>
                <td class="num">$ {{ number_format($datos['totales']['total_costos_usd'], 2) }}</td>
            </tr>
        </tfoot>
    @endif
</table>

<div class="totales-box">
    <table class="totales-grid">
        <tr>
            <td><strong>Peso Total:</strong> {{ number_format($datos['totales']['peso_kg'], 4) }} KG / {{ number_format($datos['totales']['peso_lb'], 4) }} LB</td>
            <td class="num"><strong>Subtotal Mercadería (USD):</strong> $ {{ number_format($datos['totales']['importe_usd'], 2) }}</td>
        </tr>
        <tr>
            <td><strong>Gasto Adicional por Libra:</strong> $ {{ number_format($datos['totales']['costo_por_lb'], 4) }} / lb</td>
            <td class="num"><strong>Total Costos Adicionales (USD):</strong> $ {{ number_format($datos['totales']['total_costos_usd'], 2) }}</td>
        </tr>
        <tr class="grand">
            <td>Total Mercadería (EUR): € {{ number_format($datos['totales']['importe_eur'], 2) }}</td>
            <td class="num">TOTAL GENERAL FACTURA (USD): $ {{ number_format($datos['totales']['total_factura_usd'], 2) }}</td>
        </tr>
    </table>
</div>

</body>
</html>
