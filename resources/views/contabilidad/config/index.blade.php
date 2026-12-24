@extends('layouts.app')

@section('content')

<style>
    .matriz-contab-panel,
    .matriz-contab-panel * {
        box-sizing: border-box !important;
    }
    .mc-header {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        margin-bottom: 16px;
    }
    .mc-badge-emp {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: #0f2942;
        color: #fff;
        padding: 8px 14px;
        border-radius: 6px;
        font-size: 0.9rem;
    }
    .mc-kpi-row {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));
        gap: 12px;
        margin-bottom: 18px;
    }
    .mc-kpi {
        background: #f8fafc;
        border: 1px solid #d9e2ec;
        border-radius: 8px;
        padding: 12px 14px;
    }
    .mc-kpi-label {
        font-size: 0.78rem;
        color: #486581;
        text-transform: uppercase;
    }
    .mc-kpi-value {
        font-size: 1.5rem;
        font-weight: 700;
        color: #102a43;
        margin-top: 2px;
    }
    .mc-module-card {
        background: #fff;
        border: 1px solid #d9e2ec;
        border-radius: 8px;
        margin-bottom: 18px;
        overflow: hidden;
    }
    .mc-module-title {
        background: #f0f4f8;
        color: #102a43;
        padding: 10px 16px;
        font-weight: 700;
        border-bottom: 1px solid #d9e2ec;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .mc-select {
        width: 100%;
        min-width: 260px;
        padding: 6px 8px;
        border: 1px solid #bcccdc;
        border-radius: 5px;
        background: #fff;
        color: #102a43;
        font-size: 0.88rem;
    }
    .mc-status-ok {
        color: #15803d;
        font-weight: 600;
        font-size: 0.82rem;
    }
    .mc-status-pend {
        color: #b45309;
        font-weight: 600;
        font-size: 0.82rem;
    }
    .mc-note {
        font-size: 0.79rem;
        color: #627d98;
        margin-top: 2px;
    }
    .mc-note-warn {
        color: #9a3412;
        font-weight: 600;
    }
    .mc-toolbar {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        align-items: center;
        margin-bottom: 16px;
    }
</style>

<div class="erp-section matriz-contab-panel">

    <div class="mc-header">
        <h2 class="erp-title" style="margin:0;">
            <i class="fa-solid fa-sliders"></i> Matriz Contable para Partidas Automáticas
        </h2>
        <div class="mc-badge-emp">
            <i class="fa-solid fa-building"></i>
            <span>Empresa activa: <strong>{{ $nombreEmpresa }}</strong> (ID #{{ $idEmpresa }})</span>
        </div>
    </div>

    @if(session('msg'))
        <div class="form-alert">{{ session('msg') }}</div>
    @endif
    @if(session('error'))
        <div class="form-alert" style="background:#ffdddd; color:#a20000;">{{ session('error') }}</div>
    @endif

    <div class="mc-kpi-row">
        <div class="mc-kpi">
            <div class="mc-kpi-label">Conceptos en matriz</div>
            <div class="mc-kpi-value">{{ $totalClaves }}</div>
        </div>
        <div class="mc-kpi">
            <div class="mc-kpi-label">Cuentas asignadas</div>
            <div class="mc-kpi-value" style="color:#15803d;">{{ $asignadas }}</div>
        </div>
        <div class="mc-kpi">
            <div class="mc-kpi-label">Pendientes por definir</div>
            <div class="mc-kpi-value" style="color:{{ $pendientes > 0 ? '#b45309' : '#15803d' }};">{{ $pendientes }}</div>
        </div>
        <div class="mc-kpi">
            <div class="mc-kpi-label">Cuentas activas catálogo</div>
            <div class="mc-kpi-value">{{ $cuentas->count() }}</div>
        </div>
    </div>

    <div class="mc-toolbar">
        <form method="POST" action="{{ route('contabilidad.config.autovincular') }}" style="display:inline;">
            @csrf
            <button type="submit" class="btn-secondary" style="padding:8px 14px;">
                <i class="fa-solid fa-wand-magic-sparkles"></i> Autovincular por Código Sugerido
            </button>
        </form>
        <a href="{{ route('cuentas.index') }}" class="btn-secondary" style="padding:8px 14px;">
            <i class="fa-solid fa-book"></i> Ver Catálogo de Cuentas
        </a>
        <a href="{{ route('cuentas.importar') }}" class="btn-secondary" style="padding:8px 14px;">
            <i class="fa-solid fa-file-excel"></i> Importar Catálogo
        </a>
    </div>

    @if($cuentas->isEmpty())
        <div class="form-alert" style="background:#fff8e1; color:#7c5800; border:1px solid #ffe082;">
            Aún no hay cuentas cargadas para <strong>{{ $nombreEmpresa }}</strong>.
            Primero importa el catálogo en <a href="{{ route('cuentas.importar') }}">Importar Excel (.xlsx / .csv)</a> y luego pulsa <strong>Autovincular por Código Sugerido</strong>.
        </div>
    @endif

    <form method="POST" action="{{ route('contabilidad.config.update') }}">
        @csrf

        @foreach($grupos as $modulo => $filas)
            <div class="mc-module-card">
                <div class="mc-module-title">
                    <span>{{ $modulo }}</span>
                    <span style="font-size:0.82rem; font-weight:600; color:#486581;">
                        {{ $filas->whereNotNull('cuenta_id')->count() }} / {{ $filas->count() }} asignadas
                    </span>
                </div>

                <div class="erp-table-container" style="margin:0; border:none;">
                    <table class="erp-table">
                        <thead>
                            <tr>
                                <th style="width:32%;">Concepto / Operación</th>
                                <th style="width:15%;">Naturaleza</th>
                                <th style="width:11%;">Sugerido</th>
                                <th style="width:32%;">Cuenta Contable Asignada</th>
                                <th style="width:10%; text-align:center;">Estado</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($filas as $item)
                                <tr>
                                    <td>
                                        <strong>{{ $item->descripcion }}</strong>
                                        @if($item->notas)
                                            <div class="mc-note {{ str_contains($item->notas, 'REVISAR') ? 'mc-note-warn' : '' }}">
                                                {{ $item->notas }}
                                            </div>
                                        @endif
                                    </td>
                                    <td>{{ $item->naturaleza ?: '—' }}</td>
                                    <td>
                                        @if($item->cuenta_codigo_sugerido)
                                            <code>{{ $item->cuenta_codigo_sugerido }}</code>
                                        @else
                                            <span style="color:#829ab1;">—</span>
                                        @endif
                                    </td>
                                    <td>
                                        <select name="cuentas[{{ $item->id }}]" class="mc-select">
                                            <option value="">-- Sin asignar --</option>
                                            @foreach($cuentas as $cta)
                                                <option value="{{ $cta->id }}" {{ (int)$item->cuenta_id === (int)$cta->id ? 'selected' : '' }}>
                                                    {{ $cta->codigo }} — {{ $cta->nombre }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td style="text-align:center;">
                                        @if($item->cuenta_id)
                                            <span class="mc-status-ok"><i class="fa-solid fa-check"></i> OK</span>
                                        @else
                                            <span class="mc-status-pend"><i class="fa-solid fa-clock"></i> Pend.</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endforeach

        <div class="erp-actions" style="text-align:right; margin-top:14px;">
            <button type="submit" class="btn-primary" style="padding:10px 22px; font-weight:600;">
                <i class="fa-solid fa-floppy-disk"></i> Guardar Matriz Contable
            </button>
        </div>
    </form>

</div>

@endsection
