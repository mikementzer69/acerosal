@extends('layouts.app')

@section('content')

<style>
    .cuentas-import-panel,
    .cuentas-import-panel * {
        box-sizing: border-box !important;
    }
    .ci-header-bar {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        margin-bottom: 18px;
    }
    .ci-company-badge {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: #0f2942;
        color: #fff;
        padding: 8px 14px;
        border-radius: 6px;
        font-size: 0.92rem;
    }
    .ci-company-badge .ci-count {
        background: rgba(255,255,255,0.18);
        padding: 2px 8px;
        border-radius: 999px;
        font-size: 0.82rem;
    }
    .ci-card {
        background: #fff;
        border: 1px solid #d9e2ec;
        border-radius: 8px;
        padding: 18px 20px;
        margin-bottom: 18px;
    }
    .ci-kpi-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
        gap: 12px;
        margin-bottom: 16px;
    }
    .ci-kpi {
        border: 1px solid #d9e2ec;
        border-radius: 6px;
        padding: 12px 14px;
        background: #f8fafc;
    }
    .ci-kpi-label {
        font-size: 0.78rem;
        color: #486581;
        text-transform: uppercase;
        letter-spacing: 0.03em;
    }
    .ci-kpi-value {
        font-size: 1.45rem;
        font-weight: 700;
        color: #102a43;
        margin-top: 2px;
    }
    .ci-type-pills {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-top: 6px;
    }
    .ci-pill {
        background: #edf2f7;
        color: #1e293b;
        border-radius: 999px;
        padding: 4px 12px;
        font-size: 0.84rem;
        font-weight: 600;
    }
    .ci-warn-box {
        background: #fff8e1;
        border: 1px solid #ffe082;
        color: #7c5800;
        border-radius: 6px;
        padding: 12px 14px;
        margin-bottom: 12px;
        font-size: 0.9rem;
    }
    .ci-err-box {
        background: #ffebee;
        border: 1px solid #ef9a9a;
        color: #a20000;
        border-radius: 6px;
        padding: 12px 14px;
        margin-bottom: 12px;
        font-size: 0.9rem;
    }
    .ci-info-box {
        background: #e3f2fd;
        border: 1px solid #90caf9;
        color: #0d47a1;
        border-radius: 6px;
        padding: 10px 14px;
        margin-bottom: 14px;
        font-size: 0.88rem;
    }
</style>

<div class="erp-section cuentas-import-panel">

    <div class="ci-header-bar">
        <h2 class="erp-title" style="margin:0;">
            <i class="fa-solid fa-file-excel"></i> Importar Catálogo de Cuentas
        </h2>
        <div class="ci-company-badge">
            <i class="fa-solid fa-building"></i>
            <span>Empresa activa: <strong>{{ $nombreEmpresa }}</strong> (ID #{{ $idEmpresa }})</span>
            <span class="ci-count">{{ $totalActual }} cuentas actuales</span>
        </div>
    </div>

    @if(session('msg'))
        <div class="form-alert">{{ session('msg') }}</div>
    @endif

    @if(session('error'))
        <div class="ci-err-box">
            <strong><i class="fa-solid fa-circle-exclamation"></i> {{ session('error') }}</strong>
        </div>
    @endif

    @if ($errors->any())
        <div class="ci-err-box">
            <strong>Errores detectados:</strong>
            <ul style="margin:6px 0 0; padding-left:18px;">
                @foreach ($errors->all() as $e)
                    <li>{{ $e }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- FORMULARIO DE CARGA --}}
    <div class="ci-card">
        <p style="margin-top:0; color:#334e68; font-size:0.93rem;">
            Sube un archivo <strong>.xlsx</strong> (se leerá automáticamente la pestaña <em>Catálogo y Saldos</em>) o <strong>.csv</strong>.
            Las cuentas se importarán para la empresa activa (<strong>{{ $nombreEmpresa }}</strong>).
            Si necesitas cargar otra empresa, cambia de empresa antes de subir el archivo.
        </p>
        <p style="margin-top:0; color:#627d98; font-size:0.84rem;">
            Mapeo automático de tipo contable:
            <code>1*</code> Activo,
            <code>2*</code> Pasivo,
            <code>3*</code> Patrimonio,
            <code>41*</code> Costo,
            <code>4*</code> Gasto,
            <code>5*</code> Ingreso,
            <code>6*</code> Cierre.
            Las cuentas existentes con el mismo código se actualizarán sin duplicarse.
        </p>

        <form method="POST" action="{{ route('cuentas.importar.previsualizar') }}" enctype="multipart/form-data">
            @csrf
            <div style="display:flex; flex-wrap:wrap; gap:12px; align-items:center;">
                <input type="file" name="archivo" accept=".xlsx,.csv,.txt" required
                       style="padding:8px 10px; border:1px solid #bcccdc; border-radius:6px; background:#f8fafc; max-width:100%;">
                <button type="submit" class="btn-primary" style="padding:9px 16px;">
                    <i class="fa-solid fa-magnifying-glass"></i> Previsualizar Archivo
                </button>
                <a href="{{ route('cuentas.index') }}" class="btn-secondary" style="padding:9px 16px;">
                    Volver al Catálogo
                </a>
            </div>
        </form>
    </div>

    {{-- RESULTADO DE PREVISUALIZACIÓN --}}
    @if($preview)
        @php
            $resumen = $preview['resumen'];
            $cuentas = $preview['cuentas'];
            $duplicados = $preview['duplicados'] ?? [];
            $huerfanos = $preview['huerfanos'] ?? [];
            $erroresArchivo = $preview['errores'] ?? [];
            $previewSlice = array_slice($cuentas, 0, 200);
        @endphp

        <div class="ci-card">
            <div class="ci-header-bar" style="margin-bottom:14px;">
                <h3 style="margin:0; color:#102a43;">
                    <i class="fa-solid fa-list-check"></i> Previsualización: {{ $nombreArchivo ?? 'archivo' }}
                </h3>
                <form method="POST" action="{{ route('cuentas.importar.confirmar') }}"
                      onsubmit="return confirm('¿Confirmas importar {{ $resumen['total'] }} cuentas en {{ $nombreEmpresa }} (ID #{{ $idEmpresa }})?');">
                    @csrf
                    <button type="submit" class="btn-primary" style="padding:10px 20px; font-weight:600;"
                            {{ $resumen['total'] === 0 ? 'disabled' : '' }}>
                        <i class="fa-solid fa-cloud-arrow-up"></i> Confirmar Importación ({{ $resumen['total'] }})
                    </button>
                </form>
            </div>

            <div class="ci-kpi-grid">
                <div class="ci-kpi">
                    <div class="ci-kpi-label">Total cuentas válidas</div>
                    <div class="ci-kpi-value">{{ $resumen['total'] }}</div>
                </div>
                <div class="ci-kpi">
                    <div class="ci-kpi-label">Movimiento (SI)</div>
                    <div class="ci-kpi-value">{{ $resumen['movimiento_si'] }}</div>
                </div>
                <div class="ci-kpi">
                    <div class="ci-kpi-label">Agrupación (NO)</div>
                    <div class="ci-kpi-value">{{ $resumen['agrupacion_no'] }}</div>
                </div>
                <div class="ci-kpi">
                    <div class="ci-kpi-label">Duplicados</div>
                    <div class="ci-kpi-value" style="color:{{ count($duplicados) > 0 ? '#b45309' : '#15803d' }};">
                        {{ count($duplicados) }}
                    </div>
                </div>
                <div class="ci-kpi">
                    <div class="ci-kpi-label">Padres huérfanos</div>
                    <div class="ci-kpi-value" style="color:{{ count($huerfanos) > 0 ? '#b45309' : '#15803d' }};">
                        {{ count($huerfanos) }}
                    </div>
                </div>
            </div>

            <div style="margin-bottom:14px;">
                <strong style="font-size:0.86rem; color:#334e68;">Distribución por tipo:</strong>
                <div class="ci-type-pills">
                    @foreach($resumen['por_tipo'] as $tipoKey => $cantidad)
                        <span class="ci-pill">{{ ucfirst($tipoKey) }}: {{ $cantidad }}</span>
                    @endforeach
                </div>
            </div>

            @if(($resumen['con_saldo_ignorado'] ?? 0) > 0)
                <div class="ci-info-box">
                    <i class="fa-solid fa-circle-info"></i>
                    Se detectaron <strong>{{ $resumen['con_saldo_ignorado'] }}</strong> fila(s) con montos en columnas de saldo (Debe/Haber).
                    Estos valores se ignoran en la carga de catálogo; los saldos iniciales se cargan posteriormente mediante partida de apertura.
                </div>
            @endif

            @if(count($erroresArchivo) > 0)
                <div class="ci-err-box">
                    <strong><i class="fa-solid fa-triangle-exclamation"></i> Filas con error omitidas ({{ count($erroresArchivo) }}):</strong>
                    <ul style="margin:6px 0 0; padding-left:18px; max-height:140px; overflow:auto;">
                        @foreach($erroresArchivo as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if(count($duplicados) > 0)
                <div class="ci-warn-box">
                    <strong><i class="fa-solid fa-clone"></i> Códigos duplicados omitidos ({{ count($duplicados) }}):</strong>
                    <ul style="margin:6px 0 0; padding-left:18px; max-height:140px; overflow:auto;">
                        @foreach($duplicados as $dup)
                            <li>{{ $dup }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if(count($huerfanos) > 0)
                <div class="ci-warn-box">
                    <strong><i class="fa-solid fa-diagram-project"></i> Cuentas con padre no encontrado en el archivo ({{ count($huerfanos) }}):</strong>
                    <ul style="margin:6px 0 0; padding-left:18px; max-height:140px; overflow:auto;">
                        @foreach($huerfanos as $hue)
                            <li>{{ $hue }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <p style="font-size:0.84rem; color:#627d98; margin-bottom:8px;">
                Mostrando {{ count($previewSlice) }} de {{ count($cuentas) }} cuenta(s) detectadas.
            </p>

            <div class="erp-table-container" style="max-height:460px; overflow:auto;">
                <table class="erp-table">
                    <thead>
                        <tr>
                            <th>Código</th>
                            <th>Nombre</th>
                            <th>Tipo ERP</th>
                            <th>Tipo Excel</th>
                            <th>Código Padre</th>
                            <th>Movimiento</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($previewSlice as $c)
                            <tr>
                                <td><code>{{ $c['codigo'] }}</code></td>
                                <td>{{ $c['nombre'] }}</td>
                                <td><strong>{{ ucfirst($c['tipo']) }}</strong></td>
                                <td>{{ $c['tipo_excel'] ?: '—' }}</td>
                                <td>{{ $c['codigo_padre'] ?? '—' }}</td>
                                <td>{{ $c['es_movimiento'] ? 'Sí' : 'No' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="no-results">No se encontraron cuentas válidas en el archivo.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

</div>

@endsection
