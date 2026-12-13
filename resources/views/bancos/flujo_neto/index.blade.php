@extends('layouts.app')

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>

@section('content')
@php
    $k = $datos['kpis'];
    $f = $datos['filtros'];
    $t = $datos['totales'];
    $exportParams = request()->query();
    $opcionesHorizonte = $f['agrupacion'] === 'semanal'
        ? [1 => '1 semana', 2 => '2 semanas', 4 => '4 semanas (1 mes)', 8 => '8 semanas', 12 => '12 semanas']
        : [1 => '1 mes', 2 => '2 meses', 3 => '3 meses', 6 => '6 meses', 12 => '12 meses'];
@endphp

<div class="erp-section" style="max-width: 1440px;">

    {{-- ENCABEZADO --}}
    <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 12px; margin-bottom: 16px;">
        <div>
            <h2 class="erp-title" style="margin-bottom: 4px;">
                <i class="fa-solid fa-water" style="color: #059669;"></i> Flujo de Efectivo Neto Consolidado (Tesorería 360°)
            </h2>
            <div style="font-size: 13px; color: #475569;">
                Proyección unificada: <strong>Saldo Real Bancos/Caja</strong> + <strong>Entradas CxC</strong> (Vencimientos y Promesas) &minus; <strong>Salidas CxP</strong> (Proveedores y Gastos).
            </div>
        </div>
        <div style="display: flex; gap: 8px; flex-wrap: wrap;">
            <a href="{{ route('bancos.flujo_neto.pdf', $exportParams) }}" class="btn-primary" style="background: #dc2626; text-decoration: none;">
                <i class="fa-solid fa-file-pdf"></i> PDF
            </a>
            <a href="{{ route('bancos.flujo_neto.excel', $exportParams) }}" class="btn-primary" style="background: #15803d; text-decoration: none;">
                <i class="fa-solid fa-file-excel"></i> Excel
            </a>
            <a href="{{ route('cxc.cash_flow.index') }}" class="btn-secondary" style="text-decoration: none;">Cash Flow CxC</a>
            <a href="{{ route('bancos.index') }}" class="btn-secondary" style="text-decoration: none;">Bancos</a>
        </div>
    </div>

    {{-- ALERTA DE LIQUIDEZ SI ALGÚN PERÍODO CAE POR DEBAJO DEL UMBRAL --}}
    @if(!empty($k['periodos_en_alerta']))
        <div style="background: #fef2f2; border: 2px solid #dc2626; color: #7f1d1d; padding: 12px 16px; border-radius: 10px; margin-bottom: 16px; font-weight: 700;">
            <i class="fa-solid fa-triangle-exclamation"></i>
            <strong>ALERTA DE LIQUIDEZ:</strong> El saldo proyectado cae por debajo del mínimo de seguridad
            (${{ number_format($f['umbral_minimo'], 2) }}) en:
            <strong>{{ implode(', ', $k['periodos_en_alerta']) }}</strong>
            (Saldo mínimo proyectado: <span style="color: #b91c1c;">${{ number_format($k['saldo_minimo_proyectado'], 2) }}</span>).
        </div>
    @endif

    {{-- 5 TARJETAS KPI 360° --}}
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 13px; margin-bottom: 16px;">
        <div style="background: #fff; border: 1px solid #cbd5e1; border-left: 4px solid #059669; border-radius: 10px; padding: 14px 16px;">
            <div style="font-size: 11px; font-weight: 800; color: #475569; text-transform: uppercase;">Saldo Real Hoy (Bancos + Caja)</div>
            <div style="font-size: 23px; font-weight: 800; color: #047857; margin-top: 3px;">${{ number_format($k['saldo_disponible_hoy'], 2) }}</div>
            <div style="font-size: 11.5px; color: #64748b;">Bancos: ${{ number_format($k['saldo_bancos_hoy'], 2) }} | Caja: ${{ number_format($k['saldo_cajas_hoy'], 2) }}</div>
        </div>

        <div style="background: #fff; border: 1px solid #cbd5e1; border-left: 4px solid #16a34a; border-radius: 10px; padding: 14px 16px;">
            <div style="font-size: 11px; font-weight: 800; color: #475569; text-transform: uppercase;">(+) Entradas Proyectadas CxC</div>
            <div style="font-size: 23px; font-weight: 800; color: #15803d; margin-top: 3px;">+${{ number_format($k['entradas_cxc_horizonte'], 2) }}</div>
            <div style="font-size: 11.5px; color: #64748b;">Mora CxC sin promesa: ${{ number_format($k['cxc_mora_sin_promesa'], 2) }}</div>
        </div>

        <div style="background: #fff; border: 1px solid #cbd5e1; border-left: 4px solid #dc2626; border-radius: 10px; padding: 14px 16px;">
            <div style="font-size: 11px; font-weight: 800; color: #475569; text-transform: uppercase;">(-) Salidas Proyectadas CxP</div>
            <div style="font-size: 23px; font-weight: 800; color: #b91c1c; margin-top: 3px;">-${{ number_format($k['salidas_cxp_horizonte'], 2) }}</div>
            <div style="font-size: 11.5px; color: #64748b;">
                CxP vencida:
                <a href="{{ route('cxp.index', ['estado' => 'VENCIDAS']) }}" style="color: #dc2626; font-weight: 700; text-decoration: none;">
                    ${{ number_format($k['cxp_vencida_monto'], 2) }} ({{ $k['cxp_vencida_count'] }}) &rarr;
                </a>
            </div>
        </div>

        <div style="background: #fff; border: 1px solid #cbd5e1; border-left: 4px solid #2563eb; border-radius: 10px; padding: 14px 16px;">
            <div style="font-size: 11px; font-weight: 800; color: #475569; text-transform: uppercase;">Flujo Neto del Horizonte</div>
            <div style="font-size: 23px; font-weight: 800; color: {{ $k['flujo_neto_horizonte'] >= 0 ? '#1d4ed8' : '#b91c1c' }}; margin-top: 3px;">
                {{ $k['flujo_neto_horizonte'] >= 0 ? '+' : '' }}${{ number_format($k['flujo_neto_horizonte'], 2) }}
            </div>
            <div style="font-size: 11.5px; color: #64748b;">Entradas CxC menos Salidas CxP</div>
        </div>

        <div style="background: {{ $k['saldo_final_proyectado'] >= $f['umbral_minimo'] ? '#ecfdf5' : '#fef2f2' }}; border: 2px solid {{ $k['saldo_final_proyectado'] >= $f['umbral_minimo'] ? '#16a34a' : '#dc2626' }}; border-radius: 10px; padding: 14px 16px;">
            <div style="font-size: 11px; font-weight: 800; color: #0f172a; text-transform: uppercase;">Saldo Final Proyectado</div>
            <div style="font-size: 23px; font-weight: 800; color: {{ $k['saldo_final_proyectado'] >= $f['umbral_minimo'] ? '#15803d' : '#dc2626' }}; margin-top: 3px;">
                ${{ number_format($k['saldo_final_proyectado'], 2) }}
            </div>
            <div style="font-size: 11.5px; color: #475569;">Al cierre del horizonte proyectado</div>
        </div>
    </div>

    {{-- FILTROS DE ESCENARIO --}}
    <form method="GET" action="{{ route('bancos.flujo_neto.index') }}" class="erp-search-form" style="background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 10px; padding: 14px 16px; margin-bottom: 18px;">
        <div class="search-row" style="align-items: flex-end;">
            <div>
                <label>Vista:</label>
                <select name="agrupacion" class="search-input" onchange="this.form.submit()">
                    <option value="mensual" {{ $f['agrupacion'] === 'mensual' ? 'selected' : '' }}>Mensual</option>
                    <option value="semanal" {{ $f['agrupacion'] === 'semanal' ? 'selected' : '' }}>Semanal</option>
                </select>
            </div>
            <div>
                <label>Horizonte:</label>
                <select name="horizonte" class="search-input" onchange="this.form.submit()">
                    @foreach($opcionesHorizonte as $hVal => $hLbl)
                        <option value="{{ $hVal }}" {{ (int)$f['horizonte'] === (int)$hVal ? 'selected' : '' }}>{{ $hLbl }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label>Mínimo Seguridad ($):</label>
                <input type="number" step="0.01" min="0" name="umbral_minimo" value="{{ number_format($f['umbral_minimo'], 2, '.', '') }}" class="search-input" style="width: 135px;">
            </div>
            <div style="display: flex; align-items: center; gap: 6px; padding-bottom: 8px;">
                <input type="checkbox" name="incluir_cxp_vencida" id="chkIncCxpVenc" value="1" {{ $f['incluir_cxp_vencida'] ? 'checked' : '' }}>
                <label for="chkIncCxpVenc" style="margin: 0 !important; cursor: pointer; font-size: 12.5px;">Incluir CxP vencida en 1er período</label>
            </div>
            <button type="submit" class="btn-primary"><i class="fa-solid fa-filter"></i> Simular Escenario</button>
        </div>
    </form>

    {{-- GRÁFICO CONSOLIDADO CHART.JS --}}
    <div style="background: #0f172a; border: 1px solid #334155; border-radius: 12px; padding: 18px 20px; margin-bottom: 18px;">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px; margin-bottom: 12px;">
            <h3 style="margin: 0; font-size: 15px; color: #f8fafc;">
                <i class="fa-solid fa-chart-area" style="color: #38bdf8;"></i>
                Evolución de Liquidez: Entradas CxC vs. Salidas CxP y Saldo Acumulado
            </h3>
            <span style="font-size: 12px; color: #94a3b8;">Línea cian = Saldo proyectado al final de cada período</span>
        </div>
        <div style="position: relative; height: 290px; width: 100%;">
            <canvas id="chartFlujoNeto360"></canvas>
        </div>
    </div>

    {{-- TABLA DETALLADA PERÍODO POR PERÍODO --}}
    <div class="erp-table-container" style="overflow-x: auto; margin-bottom: 22px;">
        <table class="erp-table" style="width: 100%;">
            <thead>
                <tr>
                    <th>Período</th>
                    <th>Rango Fechas</th>
                    <th style="text-align: right;">Saldo Inicial</th>
                    <th style="text-align: right;">Entradas CxC (+)</th>
                    <th style="text-align: right;">Salidas CxP (-)</th>
                    <th style="text-align: right;">Flujo Neto</th>
                    <th style="text-align: right;">Saldo Final Proyectado</th>
                    <th style="text-align: center;">Liquidez</th>
                </tr>
            </thead>
            <tbody>
                @foreach($datos['periodos'] as $p)
                    <tr>
                        <td style="font-weight: 800; color: #38bdf8;">{{ $p['etiqueta'] }}</td>
                        <td style="color: #cbd5e1; font-size: 12px;">{{ $p['rango_fmt'] }}</td>
                        <td style="text-align: right; color: #e2e8f0;">${{ number_format($p['saldo_inicial'], 2) }}</td>
                        <td style="text-align: right; font-weight: 800; color: #4ade80;">+${{ number_format($p['entradas_cxc_total'], 2) }}</td>
                        <td style="text-align: right; font-weight: 800; color: #f87171;">-${{ number_format($p['salidas_cxp_total'], 2) }}</td>
                        <td style="text-align: right; font-weight: 800; color: {{ $p['flujo_neto'] >= 0 ? '#4ade80' : '#f87171' }};">
                            {{ $p['flujo_neto'] >= 0 ? '+' : '' }}${{ number_format($p['flujo_neto'], 2) }}
                        </td>
                        <td style="text-align: right; font-weight: 800; font-size: 14px; color: {{ $p['alerta_liquidez'] ? '#f87171' : '#ffffff' }};">
                            ${{ number_format($p['saldo_final_proyectado'], 2) }}
                        </td>
                        <td style="text-align: center;">
                            @if($p['alerta_liquidez'])
                                <span style="background: #7f1d1d; color: #fecaca; padding: 3px 9px; border-radius: 999px; font-size: 11px; font-weight: 800;">DÉFICIT</span>
                            @else
                                <span style="background: #14532d; color: #4ade80; padding: 3px 9px; border-radius: 999px; font-size: 11px; font-weight: 700;">OK</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr style="background: #0f172a; font-weight: 800; color: #ffffff;">
                    <td colspan="2">TOTALES DEL HORIZONTE</td>
                    <td style="text-align: right;">${{ number_format($k['saldo_disponible_hoy'], 2) }}</td>
                    <td style="text-align: right; color: #4ade80;">+${{ number_format($t['entradas_cxc'], 2) }}</td>
                    <td style="text-align: right; color: #f87171;">-${{ number_format($t['salidas_cxp'], 2) }}</td>
                    <td style="text-align: right; color: {{ $t['flujo_neto'] >= 0 ? '#4ade80' : '#f87171' }};">
                        {{ $t['flujo_neto'] >= 0 ? '+' : '' }}${{ number_format($t['flujo_neto'], 2) }}
                    </td>
                    <td style="text-align: right; font-size: 15px;">${{ number_format($k['saldo_final_proyectado'], 2) }}</td>
                    <td></td>
                </tr>
            </tfoot>
        </table>
    </div>

    {{-- PRÓXIMOS COMPROMISOS DE PAGO (CXP 15 DÍAS) --}}
    <h4 style="margin: 0 0 10px; color: #0f172a; font-weight: 800;">
        <i class="fa-solid fa-bell" style="color: #dc2626;"></i> Próximos Vencimientos de Proveedores (Próximos 15 Días)
    </h4>
    <div class="erp-table-container" style="overflow-x: auto;">
        <table class="erp-table" style="width: 100%;">
            <thead>
                <tr>
                    <th>Documento</th>
                    <th>Proveedor</th>
                    <th>Categoría</th>
                    <th>Vencimiento</th>
                    <th style="text-align: center;">Faltan</th>
                    <th style="text-align: right;">Saldo a Pagar</th>
                    <th style="text-align: center;">Acción</th>
                </tr>
            </thead>
            <tbody>
                @forelse($datos['cxp_proximos_15'] as $px)
                    <tr>
                        <td style="font-weight: 800; color: #38bdf8;">{{ $px['numero_documento'] }}</td>
                        <td style="font-weight: 700; color: #ffffff;">{{ $px['proveedor_nombre'] }}</td>
                        <td style="color: #cbd5e1; font-size: 12px;">{{ $px['categoria_gasto'] }}</td>
                        <td style="color: #fbbf24; font-weight: 700;">{{ $px['fecha_vencimiento'] }}</td>
                        <td style="text-align: center;">
                            <span style="background: {{ $px['dias_faltan'] <= 3 ? '#7f1d1d' : '#78350f' }}; color: #fef3c7; padding: 2px 8px; border-radius: 999px; font-size: 11px; font-weight: 700;">
                                {{ $px['dias_faltan'] === 0 ? 'Vence HOY' : ($px['dias_faltan'] . ' días') }}
                            </span>
                        </td>
                        <td style="text-align: right; font-weight: 800; color: #f87171;">${{ number_format($px['saldo_pendiente'], 2) }}</td>
                        <td style="text-align: center;">
                            <a href="{{ route('cxp.pagos.create', ['id_cxp' => $px['id_cxp']]) }}" style="background: #dc2626; color: #fff; text-decoration: none; padding: 4px 10px; border-radius: 4px; font-size: 11px; font-weight: 700;">Programar / Pagar</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" style="text-align: center; padding: 20px; color: #94a3b8;">Sin facturas de proveedores por vencer en los próximos 15 días.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const periodos = @json($datos['periodos']);
    const ctx = document.getElementById('chartFlujoNeto360');
    if (!ctx || typeof Chart === 'undefined') return;

    new Chart(ctx, {
        data: {
            labels: periodos.map(p => p.etiqueta),
            datasets: [
                {
                    type: 'bar',
                    label: 'Entradas CxC (+)',
                    data: periodos.map(p => p.entradas_cxc_total),
                    backgroundColor: 'rgba(34, 197, 94, 0.78)',
                    borderRadius: 5,
                    order: 2
                },
                {
                    type: 'bar',
                    label: 'Salidas CxP (-)',
                    data: periodos.map(p => p.salidas_cxp_total),
                    backgroundColor: 'rgba(239, 68, 68, 0.78)',
                    borderRadius: 5,
                    order: 2
                },
                {
                    type: 'line',
                    label: 'Saldo Proyectado Acumulado',
                    data: periodos.map(p => p.saldo_final_proyectado),
                    borderColor: '#38bdf8',
                    backgroundColor: 'rgba(56, 189, 248, 0.16)',
                    borderWidth: 3,
                    tension: 0.25,
                    pointRadius: 5,
                    pointBackgroundColor: '#38bdf8',
                    fill: false,
                    order: 1
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { labels: { color: '#e2e8f0', font: { weight: 'bold' } } },
                tooltip: {
                    callbacks: {
                        label: c => `${c.dataset.label}: $${Number(c.parsed.y || 0).toLocaleString('en-US', { minimumFractionDigits: 2 })}`
                    }
                }
            },
            scales: {
                x: { ticks: { color: '#cbd5e1' }, grid: { color: 'rgba(148,163,184,0.12)' } },
                y: {
                    ticks: { color: '#cbd5e1', callback: v => '$' + Number(v).toLocaleString('en-US') },
                    grid: { color: 'rgba(148,163,184,0.12)' }
                }
            }
        }
    });
});
</script>
@endsection
