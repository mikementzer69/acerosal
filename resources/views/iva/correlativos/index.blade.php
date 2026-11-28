@extends('layouts.app')

@section('content')
<div class="erp-section" style="max-width: 1320px;">

    {{-- ENCABEZADO --}}
    <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 12px; margin-bottom: 16px;">
        <div>
            <h2 class="erp-title" style="margin-bottom: 4px;">
                <i class="fa-solid fa-list-ol"></i> Mantenimiento de Correlativos DTE
            </h2>
            <div style="font-size: 13px; color: #334155; font-weight: 600;">
                Empresa: <strong>{{ $empresa->razon_social ?? $empresa->nombre ?? ($emisor['nombre_razon_social'] ?? 'Empresa Activa') }}</strong>
                @if(!empty($emisor['nit']))
                    &nbsp;|&nbsp; NIT Emisor DTE: <span style="font-family: monospace;">{{ $emisor['nit'] }}</span>
                @endif
                @if(!empty($emisor['ambiente']))
                    &nbsp;|&nbsp; Ambiente:
                    <span style="padding: 2px 7px; border-radius: 4px; font-size: 11px; color: #fff; background: {{ $emisor['ambiente'] === '01' ? '#15803d' : '#b45309' }};">
                        {{ $emisor['ambiente'] === '01' ? '01 - PRODUCCIÓN' : '00 - PRUEBAS' }}
                    </span>
                @endif
            </div>
        </div>

        {{-- SELECTOR DE AÑO + REINICIO ANUAL --}}
        <div style="display: flex; gap: 10px; align-items: flex-end; flex-wrap: wrap;">
            <form method="GET" action="{{ route('iva.correlativos.index') }}" style="display: flex; gap: 8px; align-items: flex-end; margin: 0;">
                <div>
                    <label for="anio" style="margin-bottom: 4px;">Año Fiscal:</label>
                    <select id="anio" name="anio" class="search-input" style="min-width: 115px;" onchange="this.form.submit()">
                        @foreach($aniosDisponibles as $a)
                            <option value="{{ $a }}" {{ (int)$anio === (int)$a ? 'selected' : '' }}>{{ $a }}</option>
                        @endforeach
                    </select>
                </div>
            </form>

            <form method="POST"
                  action="{{ route('iva.correlativos.inicializar_anio') }}"
                  onsubmit="return confirm('¿Desea reiniciar a 0 (próximo = 1) todos los correlativos del año {{ $anio }}? Use esto únicamente al iniciar un nuevo año calendario o antes de emitir documentos en ese año.');"
                  style="margin: 0;">
                @csrf
                <input type="hidden" name="anio" value="{{ $anio }}">
                <input type="hidden" name="reiniciar" value="1">
                <button type="submit" class="btn-secondary" style="background: #b45309; display: inline-flex; align-items: center; gap: 6px; border: none; cursor: pointer;">
                    <i class="fa-solid fa-rotate-left"></i> Reiniciar Año {{ $anio }} a 1
                </button>
            </form>
        </div>
    </div>

    {{-- ALERTAS --}}
    @if(session('success'))
        <div style="background: #dcfce7; border: 1px solid #16a34a; color: #166534; padding: 12px 16px; border-radius: 8px; margin-bottom: 15px; font-size: 13px; font-weight: 600;">
            <i class="fa-solid fa-circle-check"></i> {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div style="background: #fee2e2; border: 1px solid #dc2626; color: #991b1b; padding: 12px 16px; border-radius: 8px; margin-bottom: 15px; font-size: 13px; font-weight: 600;">
            <i class="fa-solid fa-triangle-exclamation"></i> {{ session('error') }}
        </div>
    @endif

    @if($errors->any())
        <div style="background: #fee2e2; border: 1px solid #dc2626; color: #991b1b; padding: 12px 16px; border-radius: 8px; margin-bottom: 15px; font-size: 13px;">
            <strong><i class="fa-solid fa-triangle-exclamation"></i> Revise los datos ingresados:</strong>
            <ul style="margin: 6px 0 0 18px; padding: 0;">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if(!empty($errorConexion))
        <div style="background: #fef3c7; border: 1px solid #f59e0b; color: #92400e; padding: 14px 16px; border-radius: 8px; margin-bottom: 15px; font-size: 13px;">
            <i class="fa-solid fa-circle-exclamation"></i>
            <strong>Error de conexión con Facturación Electrónica:</strong> {{ $errorConexion }}
        </div>
    @endif

    {{-- GUÍA RÁPIDA --}}
    <div style="background: #eff6ff; border: 1px solid #93c5fd; color: #1e3a8a; padding: 12px 16px; border-radius: 8px; margin-bottom: 18px; font-size: 13px; line-height: 1.5;">
        <i class="fa-solid fa-circle-info"></i>
        <strong>¿Cómo funciona?</strong>
        Coloque en <strong>Último Usado</strong> el último número ya emitido (por ejemplo, <code>804</code> en FE o <code>13600</code> en CCF del proveedor anterior).
        El próximo documento que emita el sistema tomará automáticamente <strong>Último Usado + 1</strong>.
        Al iniciar un nuevo año calendario (1 de enero), Hacienda exige reiniciar en <code>1</code> — el sistema crea automáticamente los contadores del nuevo año en <code>0</code> (próximo <code>1</code>).
    </div>

    {{-- TABLA DE CORRELATIVOS --}}
    <div class="erp-table-container">
        <table class="erp-table">
            <thead>
                <tr>
                    <th style="width: 75px; text-align: center;">Tipo</th>
                    <th>Documento DTE</th>
                    <th style="width: 115px; text-align: center;">Establec.</th>
                    <th style="width: 115px; text-align: center;">Punto Venta</th>
                    <th style="width: 160px; text-align: center;">Último Usado</th>
                    <th style="width: 280px;">Próximo N° Control a Emitir</th>
                    <th style="width: 110px; text-align: center;">Acción</th>
                </tr>
            </thead>
            <tbody>
                @forelse($correlativos as $c)
                    @php $formId = 'form-corr-' . $c['id']; @endphp
                    <tr>
                        <td style="text-align: center;">
                            <span style="display: inline-block; padding: 4px 10px; border-radius: 5px; font-family: monospace; font-weight: 700; font-size: 13px;
                                {{ $c['tipo_dte'] === '03' ? 'background: #1e3a8a; color: #93c5fd;' : ($c['tipo_dte'] === '01' ? 'background: #065f46; color: #6ee7b7;' : 'background: #334155; color: #e2e8f0;') }}">
                                {{ $c['tipo_dte'] }}
                            </span>
                        </td>
                        <td>
                            <div style="font-weight: 600; color: #f8fafc;">{{ $c['tipo_dte_nombre'] }}</div>
                            @if(!empty($c['updated_at']))
                                <div style="font-size: 11px; color: #94a3b8; margin-top: 2px;">Actualizado: {{ $c['updated_at'] }}</div>
                            @endif
                        </td>
                        <td style="text-align: center;">
                            <input type="text"
                                   form="{{ $formId }}"
                                   name="cod_establecimiento"
                                   value="{{ $c['cod_establecimiento'] }}"
                                   maxlength="4"
                                   readonly
                                   data-preview-target="prev-{{ $c['id'] }}"
                                   data-tipo="{{ $c['tipo_dte'] }}"
                                   class="search-input corr-input"
                                   style="width: 82px; text-align: center; text-transform: uppercase; font-family: monospace; font-weight: 700; opacity: 0.75; cursor: not-allowed;"
                                   title="Configurado en el Emisor DTE">
                        </td>
                        <td style="text-align: center;">
                            <input type="text"
                                   form="{{ $formId }}"
                                   name="cod_punto_venta"
                                   value="{{ $c['cod_punto_venta'] }}"
                                   maxlength="4"
                                   readonly
                                   data-preview-target="prev-{{ $c['id'] }}"
                                   data-tipo="{{ $c['tipo_dte'] }}"
                                   class="search-input corr-input"
                                   style="width: 82px; text-align: center; text-transform: uppercase; font-family: monospace; font-weight: 700; opacity: 0.75; cursor: not-allowed;"
                                   title="Configurado en el Emisor DTE">
                        </td>
                        <td style="text-align: center;">
                            <input type="number"
                                   form="{{ $formId }}"
                                   name="ultimo_correlativo"
                                   value="{{ $c['ultimo_correlativo'] }}"
                                   min="0"
                                   step="1"
                                   required
                                   data-preview-target="prev-{{ $c['id'] }}"
                                   data-tipo="{{ $c['tipo_dte'] }}"
                                   class="search-input corr-input"
                                   style="width: 130px; text-align: right; font-family: monospace; font-weight: 700; color: #38bdf8;">
                        </td>
                        <td>
                            <span id="prev-{{ $c['id'] }}"
                                  style="display: inline-block; background: #0f172a; border: 1px solid #334155; color: #4ade80; padding: 5px 9px; border-radius: 6px; font-family: monospace; font-size: 12px; font-weight: 700; letter-spacing: 0.3px;">
                                {{ $c['proximo_numero_control'] }}
                            </span>
                        </td>
                        <td style="text-align: center;">
                            <form id="{{ $formId }}" method="POST" action="{{ route('iva.correlativos.update', $c['id']) }}" style="margin: 0;">
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="anio" value="{{ $anio }}">
                                <input type="hidden" name="tipo_dte" value="{{ $c['tipo_dte'] }}">
                                <input type="hidden" name="activo" value="1">
                                <button type="submit"
                                        class="btn-primary"
                                        style="padding: 7px 14px; font-size: 12px; display: inline-flex; align-items: center; gap: 5px; cursor: pointer;">
                                    <i class="fa-solid fa-floppy-disk"></i> Guardar
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="no-results" style="padding: 30px;">
                            <i class="fa-solid fa-folder-open" style="font-size: 2em; color: #64748b; display: block; margin-bottom: 8px;"></i>
                            No se pudieron cargar los correlativos para el año {{ $anio }}.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    function actualizarPreview(row) {
        const estInput = row.querySelector('input[name="cod_establecimiento"]');
        const pvInput  = row.querySelector('input[name="cod_punto_venta"]');
        const numInput = row.querySelector('input[name="ultimo_correlativo"]');
        if (!estInput || !pvInput || !numInput) return;

        const targetId = numInput.getAttribute('data-preview-target');
        const tipo = numInput.getAttribute('data-tipo');
        const previewEl = document.getElementById(targetId);
        if (!previewEl) return;

        const est = (estInput.value || 'M001').toUpperCase().replace(/[^A-Z0-9]/g, '').padEnd(4, '0').slice(0, 4);
        const pv  = (pvInput.value  || 'P001').toUpperCase().replace(/[^A-Z0-9]/g, '').padEnd(4, '0').slice(0, 4);
        const ult = Math.max(0, parseInt(numInput.value || '0', 10) || 0);
        const prox = String(ult + 1).padStart(15, '0');

        previewEl.textContent = `DTE-${tipo}-${est}${pv}-${prox}`;
    }

    document.querySelectorAll('.corr-input').forEach(function (input) {
        input.addEventListener('input', function () {
            const row = this.closest('tr');
            if (row) actualizarPreview(row);
        });
    });
});
</script>
@endsection
