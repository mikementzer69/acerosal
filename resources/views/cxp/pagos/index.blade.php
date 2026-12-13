@extends('layouts.app')

@section('content')
<div class="erp-section" style="max-width: 1400px;">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; margin-bottom: 16px;">
        <div>
            <h2 class="erp-title" style="margin-bottom: 4px;">
                <i class="fa-solid fa-receipt" style="color: #dc2626;"></i> Historial de Comprobantes de Egreso (CxP)
            </h2>
            <div style="font-size: 13px; color: #475569;">
                Total Aplicado: <strong>${{ number_format($totalAplicado, 2) }}</strong> · Desembolsado en Bancos/Caja: <strong style="color: #dc2626;">${{ number_format($totalBanco, 2) }}</strong>
            </div>
        </div>
        <div style="display: flex; gap: 8px;">
            <a href="{{ route('cxp.pagos.create') }}" class="btn-primary" style="background: #dc2626; text-decoration: none;">+ Nuevo Pago</a>
            <a href="{{ route('cxp.index') }}" class="btn-secondary" style="text-decoration: none;">Volver a CxP</a>
        </div>
    </div>

    <form method="GET" action="{{ route('cxp.pagos.index') }}" class="erp-search-form" style="background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 10px; padding: 12px 16px; margin-bottom: 14px;">
        <div class="search-row">
            <div style="min-width: 220px;">
                <label>Proveedor:</label>
                <select name="id_proveedor" class="search-input">
                    <option value="">-- Todos --</option>
                    @foreach($proveedores as $p)
                        <option value="{{ $p->id_proveedor }}" {{ (string)request('id_proveedor') === (string)$p->id_proveedor ? 'selected' : '' }}>{{ $p->nombre }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label>Forma Pago:</label>
                <select name="forma_pago" class="search-input">
                    <option value="">-- Todas --</option>
                    @foreach($formasPago as $k => $lbl)
                        <option value="{{ $k }}" {{ request('forma_pago') === $k ? 'selected' : '' }}>{{ $lbl }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label>Desde:</label>
                <input type="date" name="fecha_inicio" value="{{ request('fecha_inicio') }}" class="search-input">
            </div>
            <div>
                <label>Hasta:</label>
                <input type="date" name="fecha_fin" value="{{ request('fecha_fin') }}" class="search-input">
            </div>
            <button type="submit" class="btn-primary">Filtrar</button>
            <a href="{{ route('cxp.pagos.index') }}" class="btn-secondary" style="text-decoration: none;">Limpiar</a>
        </div>
    </form>

    <div class="erp-table-container" style="overflow-x: auto;">
        <table class="erp-table" style="width: 100%;">
            <thead>
                <tr>
                    <th>N° Egreso</th>
                    <th>Fecha</th>
                    <th>Proveedor</th>
                    <th>Forma / Cuenta Bancaria</th>
                    <th>Cheque / Ref</th>
                    <th style="text-align: right;">Total CxP</th>
                    <th style="text-align: right;">Salida Banco</th>
                    <th style="text-align: center;">Estado</th>
                    <th style="text-align: center;">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse($pagos as $p)
                    <tr>
                        <td style="font-weight: 800; color: #38bdf8;">
                            <a href="{{ route('cxp.pagos.show', $p->id_pago_cxp) }}" style="color: #38bdf8; text-decoration: none;">{{ $p->numero_egreso }}</a>
                        </td>
                        <td>{{ $p->fecha_pago?->format('d/m/Y') }}</td>
                        <td style="font-weight: 700; color: #ffffff;">{{ $p->proveedor?->nombre ?? '---' }}</td>
                        <td style="color: #cbd5e1; font-size: 12px;">
                            {{ $p->forma_pago }}
                            @if($p->cuentaBancaria)
                                <div style="color: #4ade80;">{{ $p->cuentaBancaria->nombre_banco }} ({{ $p->cuentaBancaria->numero_cuenta }})</div>
                            @endif
                        </td>
                        <td style="color: #fbbf24; font-weight: 700;">{{ $p->numero_cheque_ref ?: '---' }}</td>
                        <td style="text-align: right; font-weight: 800; color: #ffffff;">${{ number_format($p->monto_total, 2) }}</td>
                        <td style="text-align: right; font-weight: 800; color: #f87171;">${{ number_format($p->monto_banco, 2) }}</td>
                        <td style="text-align: center;">
                            @if($p->estado === 'APLICADO')
                                <span style="background: #14532d; color: #4ade80; padding: 3px 8px; border-radius: 999px; font-size: 11px; font-weight: 700;">APLICADO</span>
                            @else
                                <span style="background: #7f1d1d; color: #fecaca; padding: 3px 8px; border-radius: 999px; font-size: 11px; font-weight: 700;">ANULADO</span>
                            @endif
                        </td>
                        <td style="text-align: center; white-space: nowrap;">
                            <a href="{{ route('cxp.pagos.show', $p->id_pago_cxp) }}" style="color: #38bdf8; font-weight: 700; text-decoration: none; margin-right: 8px;">Ver</a>
                            <a href="{{ route('cxp.pagos.pdf', $p->id_pago_cxp) }}" style="color: #f87171; font-weight: 700; text-decoration: none;">PDF</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" style="text-align: center; padding: 24px; color: #94a3b8;">No se han registrado comprobantes de egreso todavía.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('cxc.partials.paginacion', ['paginator' => $pagos, 'etiqueta' => 'egresos'])
</div>
@endsection
