@extends('layouts.app')

<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

@section('content')
<div class="erp-section" style="max-width: 1340px;">

    <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 12px; margin-bottom: 16px;">
        <div>
            <h2 class="erp-title" style="margin-bottom: 4px;">
                <i class="fa-solid fa-address-card"></i> Estado de Cuenta por Cliente
            </h2>
            <div style="font-size: 13px; color: #334155; font-weight: 600;">
                Consulta de límite de crédito, facturas abiertas y auxiliar cronológico de cargos y abonos
            </div>
        </div>

        @if($estado)
            @php
                $queryExp = [
                    'fecha_inicio' => $estado['filtros']['fecha_inicio'],
                    'fecha_fin'    => $estado['filtros']['fecha_fin'],
                ];
            @endphp
            <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                <a href="{{ route('cxc.pagos.create', ['id_cliente' => $estado['cliente']->id_cliente]) }}" class="btn-primary" style="background: #059669;">
                    <i class="fa-solid fa-cash-register"></i> Registrar Cobro
                </a>
                <a href="{{ route('cxc.reportes.estado_cuenta.pdf', array_merge(['id_cliente' => $estado['cliente']->id_cliente], $queryExp)) }}" class="btn-primary" style="background: #dc2626;">
                    <i class="fa-solid fa-file-pdf"></i> Descargar PDF
                </a>
                <a href="{{ route('cxc.reportes.estado_cuenta.excel', array_merge(['id_cliente' => $estado['cliente']->id_cliente], $queryExp)) }}" class="btn-primary" style="background: #15803d;">
                    <i class="fa-solid fa-file-excel"></i> Descargar Excel
                </a>
            </div>
        @endif
    </div>

    {{-- SELECTOR DE CLIENTE Y RANGO DE AUXILIAR --}}
    <form method="GET" action="{{ route('cxc.reportes.estado_cuenta') }}" class="erp-search-form" style="background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 10px; padding: 14px 16px; margin-bottom: 18px;">
        <div class="search-row">
            <div style="min-width: 320px; flex: 1;">
                <label>Seleccionar Cliente:</label>
                <select name="id_cliente" id="selClienteEstado" class="search-input" required>
                    <option value="">-- Busque cliente por código, nombre o NIT --</option>
                    @foreach($clientes as $c)
                        <option value="{{ $c->id_cliente }}" {{ (int)$idCli === (int)$c->id_cliente ? 'selected' : '' }}>
                            {{ $c->codigo }} — {{ $c->nombre }} {{ $c->nit ? '(NIT: '.$c->nit.')' : '' }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label>Movimientos Desde:</label>
                <input type="date" name="fecha_inicio" value="{{ $estado['filtros']['fecha_inicio'] ?? now()->subMonths(3)->startOfMonth()->toDateString() }}" class="search-input">
            </div>
            <div>
                <label>Movimientos Hasta:</label>
                <input type="date" name="fecha_fin" value="{{ $estado['filtros']['fecha_fin'] ?? now()->toDateString() }}" class="search-input">
            </div>
            <div>
                <label>Mostrar:</label>
                <select name="per_page" class="search-input" style="min-width: 85px;" onchange="this.form.submit()">
                    @foreach([10, 15, 25, 50, 100] as $n)
                        <option value="{{ $n }}" {{ (int)($perPage ?? 15) === $n ? 'selected' : '' }}>{{ $n }} filas</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="btn-primary">
                <i class="fa-solid fa-magnifying-glass"></i> Ver Estado de Cuenta
            </button>
        </div>
    </form>

    @if(!$estado)
        <div style="background: #fff; border: 1px dashed #94a3b8; border-radius: 12px; padding: 40px 20px; text-align: center; color: #475569;">
            <i class="fa-solid fa-user-check" style="font-size: 36px; color: #2563eb; margin-bottom: 10px; display: block;"></i>
            Seleccione un cliente en el buscador superior para visualizar su Estado de Cuenta completo.
        </div>
    @else
        @php
            $cli = $estado['cliente'];
            $cred = $estado['credito'];
            $semBg = $cred['nivel_alerta'] === 'CRITICO' ? '#fee2e2' : ($cred['nivel_alerta'] === 'ADVERTENCIA' ? '#fef3c7' : '#dcfce7');
            $semBd = $cred['nivel_alerta'] === 'CRITICO' ? '#ef4444' : ($cred['nivel_alerta'] === 'ADVERTENCIA' ? '#f59e0b' : '#22c55e');
            $semTx = $cred['nivel_alerta'] === 'CRITICO' ? '#991b1b' : ($cred['nivel_alerta'] === 'ADVERTENCIA' ? '#92400e' : '#166534');
        @endphp

        {{-- FICHA CREDITICIA Y SEMÁFORO --}}
        <div style="background: {{ $semBg }}; border: 1px solid {{ $semBd }}; color: {{ $semTx }}; padding: 12px 16px; border-radius: 10px; margin-bottom: 16px; font-weight: 700; font-size: 13.5px;">
            <i class="fa-solid fa-shield-halved"></i> Diagnóstico Crediticio ({{ $cli->codigo }} — {{ $cli->nombre }}):
            {{ $cred['mensaje_resumen'] }}
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 12px; margin-bottom: 22px;">
            <div style="background: #fff; border: 1px solid #cbd5e1; border-left: 4px solid #334155; border-radius: 10px; padding: 14px 16px;">
                <div style="font-size: 11px; color: #64748b; font-weight: 700; text-transform: uppercase;">Límite Autorizado</div>
                <div style="font-size: 20px; font-weight: 800; color: #0f172a;">${{ number_format($cred['limite_credito'], 2) }}</div>
                <div style="font-size: 12px; color: #64748b;">Plazo: {{ $cred['dias_credito'] }} días</div>
            </div>
            <div style="background: #fff; border: 1px solid #cbd5e1; border-left: 4px solid #2563eb; border-radius: 10px; padding: 14px 16px;">
                <div style="font-size: 11px; color: #64748b; font-weight: 700; text-transform: uppercase;">Saldo Total Actual</div>
                <div style="font-size: 20px; font-weight: 800; color: #1e3a8a;">${{ number_format($cred['saldo_total'], 2) }}</div>
                <div style="font-size: 12px; color: #64748b;">{{ $cred['facturas_abiertas'] }} documento(s) abierto(s)</div>
            </div>
            <div style="background: #fff; border: 1px solid #cbd5e1; border-left: 4px solid #dc2626; border-radius: 10px; padding: 14px 16px;">
                <div style="font-size: 11px; color: #64748b; font-weight: 700; text-transform: uppercase;">Saldo en Mora (Vencido)</div>
                <div style="font-size: 20px; font-weight: 800; color: #b91c1c;">${{ number_format($cred['saldo_vencido'], 2) }}</div>
                <div style="font-size: 12px; color: #64748b;">{{ $cred['facturas_vencidas'] }} vencida(s) (máx {{ $cred['max_dias_mora'] }}d)</div>
            </div>
            <div style="background: #fff; border: 1px solid #cbd5e1; border-left: 4px solid #16a34a; border-radius: 10px; padding: 14px 16px;">
                <div style="font-size: 11px; color: #64748b; font-weight: 700; text-transform: uppercase;">Crédito Disponible</div>
                <div style="font-size: 20px; font-weight: 800; color: {{ $cred['credito_disponible'] < 0 ? '#b91c1c' : '#15803d' }};">
                    ${{ number_format($cred['credito_disponible'], 2) }}
                </div>
                <div style="font-size: 12px; color: #64748b;">Estado ficha: {{ $cred['estado_cliente'] }}</div>
            </div>
        </div>

        {{-- SECCIÓN 1: FACTURAS ABIERTAS / PENDIENTES --}}
        <h3 style="font-size: 15.5px; color: #0f172a; margin-bottom: 8px;">
            <i class="fa-solid fa-file-invoice-dollar"></i> 1. Documentos Pendientes de Pago
        </h3>
        <div class="erp-table-container" style="margin-bottom: 10px;">
            <table class="erp-table">
                <thead>
                    <tr>
                        <th>Documento</th>
                        <th>Emisión</th>
                        <th>Vencimiento</th>
                        <th style="text-align: center;">Mora</th>
                        <th style="text-align: right;">Monto Original</th>
                        <th style="text-align: right;">Abonado / NC</th>
                        <th style="text-align: right;">Saldo Pendiente</th>
                        <th style="text-align: center;">Acción</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($facturasPaginadas as $fp)
                        <tr>
                            <td style="font-weight: 700;">
                                <a href="{{ route('cxc.cuentas.show', $fp->id_cxc) }}" style="color: #38bdf8; text-decoration: none;">
                                    {{ $fp->numero_documento }}
                                </a>
                            </td>
                            <td style="color: #f8fafc;">{{ $fp->fecha_emision?->format('d/m/Y') }}</td>
                            <td style="color: #ffffff; font-weight: 600;">{{ $fp->fecha_vencimiento?->format('d/m/Y') }}</td>
                            <td style="text-align: center; font-weight: 700; color: {{ $fp->dias_mora > 0 ? '#f87171' : '#4ade80' }};">
                                {{ $fp->dias_mora > 0 ? $fp->dias_mora . ' días' : 'Al día' }}
                            </td>
                            <td style="text-align: right; color: #f8fafc;">${{ number_format($fp->monto_original, 2) }}</td>
                            <td style="text-align: right; color: #4ade80; font-weight: 600;">${{ number_format($fp->monto_abonado + $fp->monto_notas_credito, 2) }}</td>
                            <td style="text-align: right; font-weight: 800; color: #fbbf24; font-size: 14px;">${{ number_format($fp->saldo_pendiente, 2) }}</td>
                            <td style="text-align: center;">
                                <a href="{{ route('cxc.pagos.create', ['id_cxc' => $fp->id_cxc]) }}" class="btn-table" style="background: #059669; color: #fff; padding: 4px 9px; border-radius: 5px; text-decoration: none; font-size: 12px;">
                                    Abonar
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" style="text-align: center; padding: 18px; color: #4ade80; font-weight: 700;">
                                <i class="fa-solid fa-circle-check"></i> El cliente se encuentra solvente (sin facturas pendientes).
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @include('cxc.partials.paginacion', ['paginator' => $facturasPaginadas, 'etiqueta' => 'facturas pendientes'])

        {{-- SECCIÓN 2: AUXILIAR HISTÓRICO DE MOVIMIENTOS --}}
        <h3 style="font-size: 15.5px; color: #0f172a; margin-bottom: 8px;">
            <i class="fa-solid fa-list-ol"></i> 2. Historial de Movimientos ({{ $estado['filtros']['fecha_inicio_fmt'] }} al {{ $estado['filtros']['fecha_fin_fmt'] }})
        </h3>
        <div class="erp-table-container">
            <table class="erp-table">
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Referencia</th>
                        <th>Concepto</th>
                        <th>Usuario</th>
                        <th style="text-align: right;">Cargo (+)</th>
                        <th style="text-align: right;">Abono (-)</th>
                        <th style="text-align: right;">Saldo Acumulado</th>
                    </tr>
                </thead>
                <tbody>
                    @if(($movimientosPaginados->currentPage() ?? 1) === 1)
                    <tr style="font-weight: 700;">
                        <td style="color: #93c5fd;">{{ $estado['filtros']['fecha_inicio_fmt'] }}</td>
                        <td style="color: #38bdf8;">SALDO ANT.</td>
                        <td style="color: #cbd5e1;">Saldo acumulado previo al período consultado</td>
                        <td style="color: #94a3b8;">---</td>
                        <td style="text-align: right; color: #94a3b8;">$0.00</td>
                        <td style="text-align: right; color: #94a3b8;">$0.00</td>
                        <td style="text-align: right; color: #fbbf24; font-weight: 800;">${{ number_format($estado['saldo_inicial'], 2) }}</td>
                    </tr>
                    @endif
                    @foreach($movimientosPaginados as $mov)
                        <tr>
                            <td style="color: #f8fafc;">{{ $mov['fecha'] }}</td>
                            <td style="font-weight: 700;">
                                @if($mov['id_pago'])
                                    <a href="{{ route('cxc.pagos.show', $mov['id_pago']) }}" style="color: #4ade80; text-decoration: none;">{{ $mov['referencia'] }}</a>
                                @elseif($mov['id_cxc'])
                                    <a href="{{ route('cxc.cuentas.show', $mov['id_cxc']) }}" style="color: #38bdf8; text-decoration: none;">{{ $mov['referencia'] }}</a>
                                @else
                                    <span style="color: #ffffff;">{{ $mov['referencia'] }}</span>
                                @endif
                            </td>
                            <td style="color: #e2e8f0;">{{ $mov['concepto'] }}</td>
                            <td style="font-size: 12px; color: #cbd5e1;">{{ $mov['usuario'] }}</td>
                            <td style="text-align: right; color: {{ $mov['cargo'] > 0 ? '#fbbf24' : '#94a3b8' }}; font-weight: {{ $mov['cargo'] > 0 ? '700' : '400' }};">
                                ${{ number_format($mov['cargo'], 2) }}
                            </td>
                            <td style="text-align: right; color: {{ $mov['abono'] > 0 ? '#4ade80' : '#94a3b8' }}; font-weight: {{ $mov['abono'] > 0 ? '700' : '400' }};">
                                ${{ number_format($mov['abono'], 2) }}
                            </td>
                            <td style="text-align: right; font-weight: 800; color: #ffffff;">${{ number_format($mov['saldo'], 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr style="background: #0f172a; color: #fff; font-weight: 800;">
                        <td colspan="4" style="padding: 10px;">TOTALES DEL PERÍODO CONSULTADO</td>
                        <td style="text-align: right; padding: 10px;">${{ number_format($estado['total_cargos_periodo'], 2) }}</td>
                        <td style="text-align: right; padding: 10px; color: #4ade80;">${{ number_format($estado['total_abonos_periodo'], 2) }}</td>
                        <td style="text-align: right; padding: 10px;">${{ number_format($estado['saldo_final_periodo'], 2) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
        @include('cxc.partials.paginacion', ['paginator' => $movimientosPaginados, 'etiqueta' => 'movimientos del período'])
    @endif
</div>

<script>
$(document).ready(function() {
    $('#selClienteEstado').select2({
        placeholder: '-- Busque cliente por código, nombre o NIT --',
        width: '100%'
    });
});
</script>
@endsection
