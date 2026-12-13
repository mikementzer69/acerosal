@extends('layouts.app')

@section('content')
<div class="erp-section" style="max-width: 1380px;">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; margin-bottom: 16px;">
        <h2 class="erp-title" style="margin: 0;">
            <i class="fa-solid fa-address-card" style="color: #d97706;"></i> Estado de Cuenta de Proveedor (CxP)
        </h2>
        <a href="{{ route('cxp.index') }}" class="btn-secondary" style="text-decoration: none;">Volver a CxP</a>
    </div>

    <form method="GET" action="{{ route('cxp.reportes.estado_cuenta') }}" class="erp-search-form" style="background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 10px; padding: 12px 16px; margin-bottom: 18px;">
        <div class="search-row">
            <div style="min-width: 280px; flex: 1;">
                <label>Proveedor:</label>
                <select name="id_proveedor" class="search-input" required onchange="this.form.submit()">
                    <option value="">-- Seleccione Proveedor --</option>
                    @foreach($proveedores as $p)
                        <option value="{{ $p->id_proveedor }}" {{ (int)$idProv === (int)$p->id_proveedor ? 'selected' : '' }}>{{ $p->nombre }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label>Desde:</label>
                <input type="date" name="fecha_inicio" value="{{ $datos['fecha_inicio'] ?? now()->subMonths(3)->toDateString() }}" class="search-input">
            </div>
            <div>
                <label>Hasta:</label>
                <input type="date" name="fecha_fin" value="{{ $datos['fecha_fin'] ?? now()->toDateString() }}" class="search-input">
            </div>
            <button type="submit" class="btn-primary">Consultar</button>
        </div>
    </form>

    @if($datos)
        <div style="background: #0f172a; color: #f8fafc; border-radius: 10px; padding: 14px 18px; margin-bottom: 16px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
            <div>
                <div style="font-size: 17px; font-weight: 800;">{{ $datos['proveedor']->nombre }}</div>
                <div style="font-size: 12px; color: #94a3b8;">Documentos pendientes: {{ $datos['abiertas']->count() }}</div>
            </div>
            <div style="text-align: right;">
                <div style="font-size: 11px; color: #94a3b8;">SALDO ACTUAL POR PAGAR</div>
                <div style="font-size: 24px; font-weight: 800; color: #fbbf24;">${{ number_format($datos['saldo_actual'], 2) }}</div>
            </div>
        </div>

        <h4 style="margin: 0 0 8px; color: #0f172a;">1. Facturas Pendientes de Pago</h4>
        <div class="erp-table-container" style="margin-bottom: 20px;">
            <table class="erp-table" style="width: 100%;">
                <thead>
                    <tr>
                        <th>Documento</th>
                        <th>Emisión</th>
                        <th>Vencimiento</th>
                        <th style="text-align: right;">Original</th>
                        <th style="text-align: right;">Pagado</th>
                        <th style="text-align: right;">Saldo Pendiente</th>
                        <th style="text-align: center;">Acción</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($datos['abiertas'] as $a)
                        <tr>
                            <td style="font-weight: 700; color: #38bdf8;">{{ $a->numero_documento }}</td>
                            <td>{{ $a->fecha_emision?->format('d/m/Y') }}</td>
                            <td style="color: #fbbf24;">{{ $a->fecha_vencimiento?->format('d/m/Y') }}</td>
                            <td style="text-align: right;">${{ number_format($a->monto_original, 2) }}</td>
                            <td style="text-align: right; color: #4ade80;">${{ number_format($a->monto_pagado, 2) }}</td>
                            <td style="text-align: right; font-weight: 800; color: #fbbf24;">${{ number_format($a->saldo_pendiente, 2) }}</td>
                            <td style="text-align: center;">
                                <a href="{{ route('cxp.pagos.create', ['id_cxp' => $a->id_cxp]) }}" style="background: #dc2626; color: #fff; text-decoration: none; padding: 4px 10px; border-radius: 4px; font-size: 11px; font-weight: 700;">Pagar</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" style="text-align: center; padding: 18px; color: #94a3b8;">Sin documentos abiertos.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <h4 style="margin: 0 0 8px; color: #0f172a;">2. Historial de Movimientos ({{ $datos['fecha_inicio'] }} al {{ $datos['fecha_fin'] }})</h4>
        <div class="erp-table-container">
            <table class="erp-table" style="width: 100%;">
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Referencia</th>
                        <th>Concepto</th>
                        <th style="text-align: right;">Cargo (+)</th>
                        <th style="text-align: right;">Abono (-)</th>
                        <th style="text-align: right;">Saldo Acumulado</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>{{ $datos['fecha_inicio'] }}</td>
                        <td style="color: #38bdf8; font-weight: 700;">SALDO ANT.</td>
                        <td style="color: #cbd5e1;">Saldo previo al período consultado</td>
                        <td style="text-align: right;">$0.00</td>
                        <td style="text-align: right;">$0.00</td>
                        <td style="text-align: right; font-weight: 800; color: #fbbf24;">${{ number_format($datos['saldo_anterior'], 2) }}</td>
                    </tr>
                    @foreach($datos['movimientos'] as $m)
                        <tr>
                            <td>{{ $m->fecha?->format('d/m/Y') }}</td>
                            <td style="color: #38bdf8; font-weight: 700;">{{ $m->referencia }}</td>
                            <td style="color: #e2e8f0;">{{ $m->concepto }}</td>
                            <td style="text-align: right; color: #fbbf24;">${{ number_format($m->cargo, 2) }}</td>
                            <td style="text-align: right; color: #4ade80;">${{ number_format($m->abono, 2) }}</td>
                            <td style="text-align: right; font-weight: 800; color: #ffffff;">${{ number_format($m->saldo_acumulado, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
