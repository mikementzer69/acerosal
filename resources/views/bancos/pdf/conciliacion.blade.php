<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Acta de Conciliación Bancaria</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #0f172a; margin: 18px 22px; }
        .hdr { border-bottom: 2px solid #0f172a; padding-bottom: 8px; margin-bottom: 14px; }
        .hdr h1 { margin: 0; font-size: 15px; color: #0f172a; }
        .hdr h2 { margin: 3px 0 0; font-size: 11px; color: #059669; }
        .meta { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        .meta td { padding: 4px 6px; border: 1px solid #cbd5e1; font-size: 9.5px; }
        .lbl { background: #f1f5f9; font-weight: bold; width: 20%; }
        table.grid { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        table.grid th { background: #0f172a; color: #fff; padding: 6px; text-align: left; font-size: 9px; }
        table.grid td { padding: 5px 6px; border-bottom: 1px solid #e2e8f0; font-size: 9px; }
        .num { text-align: right !important; }
        .tot-row td { background: #f1f5f9; font-weight: bold; border-top: 1.5px solid #0f172a; }
        .sec-title { font-size: 11px; font-weight: bold; color: #1e3a8a; margin: 12px 0 6px; border-bottom: 1px solid #cbd5e1; padding-bottom: 3px; }
        .firmas { width: 100%; margin-top: 38px; border-collapse: collapse; }
        .firmas td { width: 33.3%; text-align: center; padding: 0 14px; }
        .linea { border-top: 1px solid #0f172a; padding-top: 4px; font-size: 9px; font-weight: bold; }
    </style>
</head>
<body>
@php
    $conc = $estado['conciliacion'];
    $cta = $estado['cuenta'];
@endphp

<div class="hdr">
    <h1>{{ $empresa['nombre'] ?? 'ACEROSAL' }}</h1>
    <h2>ACTA DE CONCILIACIÓN BANCARIA — {{ strtoupper($conc->periodo_texto) }}</h2>
</div>

<table class="meta">
    <tr>
        <td class="lbl">Banco / Cuenta:</td>
        <td>{{ $cta->nombre_banco }} — {{ $cta->numero_cuenta }} ({{ $cta->tipo_texto }})</td>
        <td class="lbl">Fecha de Corte:</td>
        <td>{{ $conc->fecha_corte->format('d/m/Y') }}</td>
    </tr>
    <tr>
        <td class="lbl">Moneda:</td>
        <td>{{ $cta->moneda }}</td>
        <td class="lbl">Estado Conciliación:</td>
        <td><strong>{{ $conc->estado }}</strong></td>
    </tr>
    @if($conc->observaciones)
    <tr>
        <td class="lbl">Observaciones:</td>
        <td colspan="3">{{ $conc->observaciones }}</td>
    </tr>
    @endif
</table>

<div class="sec-title">1. Resumen de Conciliación</div>
<table class="grid">
    <thead>
        <tr>
            <th>Concepto</th>
            <th class="num" style="width: 15%;">Partidas</th>
            <th class="num" style="width: 22%;">Monto (USD)</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td><strong>Saldo Final según Estado de Cuenta Bancario</strong></td>
            <td class="num">-</td>
            <td class="num"><strong>${{ number_format($conc->saldo_banco_extracto, 2) }}</strong></td>
        </tr>
        <tr>
            <td>(+) Más: Depósitos / Ingresos en Tránsito</td>
            <td class="num">{{ count($estado['depositos_transito']) }}</td>
            <td class="num">${{ number_format($conc->depositos_transito, 2) }}</td>
        </tr>
        <tr>
            <td>(-) Menos: Cheques / Egresos en Tránsito</td>
            <td class="num">{{ count($estado['cheques_transito']) }}</td>
            <td class="num">(${{ number_format($conc->cheques_transito, 2) }})</td>
        </tr>
        <tr class="tot-row">
            <td>SALDO CONCILIADO (SEGÚN BANCO AJUSTADO)</td>
            <td class="num"></td>
            <td class="num">${{ number_format($estado['saldo_banco_ajustado'], 2) }}</td>
        </tr>
        <tr class="tot-row">
            <td>SALDO SEGÚN LIBRO AUXILIAR DE BANCOS (ERP)</td>
            <td class="num"></td>
            <td class="num">${{ number_format($estado['saldo_libros_corte'], 2) }}</td>
        </tr>
        <tr class="tot-row">
            <td>DIFERENCIA</td>
            <td class="num"></td>
            <td class="num" style="color: {{ abs($estado['diferencia']) <= 0.01 ? '#15803d' : '#dc2626' }};">
                ${{ number_format($estado['diferencia'], 2) }}
            </td>
        </tr>
    </tbody>
</table>

@if(count($estado['cheques_transito']) > 0)
<div class="sec-title">2. Detalle de Cheques y Egresos en Tránsito ({{ count($estado['cheques_transito']) }})</div>
<table class="grid">
    <thead>
        <tr>
            <th style="width: 13%;">Fecha</th>
            <th style="width: 16%;">Documento</th>
            <th style="width: 26%;">Beneficiario</th>
            <th>Concepto</th>
            <th class="num" style="width: 15%;">Monto</th>
        </tr>
    </thead>
    <tbody>
        @foreach($estado['cheques_transito'] as $m)
        <tr>
            <td>{{ $m->fecha?->format('d/m/Y') }}</td>
            <td>{{ $m->numero_documento ?: ('MOV-' . $m->id_movimiento) }}</td>
            <td>{{ $m->beneficiario_origen ?: '-' }}</td>
            <td>{{ $m->concepto }}</td>
            <td class="num">${{ number_format($m->monto, 2) }}</td>
        </tr>
        @endforeach
    </tbody>
</table>
@endif

@if(count($estado['depositos_transito']) > 0)
<div class="sec-title">3. Detalle de Depósitos e Ingresos en Tránsito ({{ count($estado['depositos_transito']) }})</div>
<table class="grid">
    <thead>
        <tr>
            <th style="width: 13%;">Fecha</th>
            <th style="width: 16%;">Documento</th>
            <th style="width: 26%;">Origen</th>
            <th>Concepto</th>
            <th class="num" style="width: 15%;">Monto</th>
        </tr>
    </thead>
    <tbody>
        @foreach($estado['depositos_transito'] as $m)
        <tr>
            <td>{{ $m->fecha?->format('d/m/Y') }}</td>
            <td>{{ $m->numero_documento ?: ('MOV-' . $m->id_movimiento) }}</td>
            <td>{{ $m->beneficiario_origen ?: '-' }}</td>
            <td>{{ $m->concepto }}</td>
            <td class="num">${{ number_format($m->monto, 2) }}</td>
        </tr>
        @endforeach
    </tbody>
</table>
@endif

<table class="firmas">
    <tr>
        <td><div class="linea">Elaborado por (Contabilidad)</div></td>
        <td><div class="linea">Revisado por (Tesorería)</div></td>
        <td><div class="linea">Autorizado por (Gerencia)</div></td>
    </tr>
</table>
</body>
</html>
