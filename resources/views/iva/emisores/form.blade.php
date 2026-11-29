@extends('layouts.app')

@section('content')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<style>
.emisor-form-wrap input,
.emisor-form-wrap select {
    box-sizing: border-box !important;
}
.select2-container {
    width: 100% !important;
}
.select2-container--default .select2-selection--single {
    background-color: #0f172a !important;
    border: 1px solid #334155 !important;
    border-radius: 8px !important;
    height: 40px !important;
    color: #e2e8f0 !important;
}
.select2-container--default .select2-selection--single .select2-selection__rendered {
    color: #e2e8f0 !important;
    line-height: 38px !important;
    padding-left: 12px !important;
    font-size: 14px !important;
}
.select2-container--default .select2-selection--single .select2-selection__arrow {
    height: 38px !important;
}
.select2-container--default .select2-selection--single .select2-selection__placeholder {
    color: #94a3b8 !important;
}
.select2-dropdown {
    background-color: #0f172a !important;
    border: 1px solid #475569 !important;
    color: #e2e8f0 !important;
}
.select2-search--dropdown .select2-search__field {
    background-color: #1e293b !important;
    color: #ffffff !important;
    border: 1px solid #475569 !important;
    border-radius: 6px !important;
    padding: 6px 10px !important;
}
.select2-results__option {
    color: #e2e8f0 !important;
    font-size: 13px !important;
}
.select2-results__option--highlighted[aria-selected] {
    background-color: #2563eb !important;
    color: #ffffff !important;
}
</style>

@php
    $esEdicion = !empty($emisor);
    $actionUrl = $esEdicion
        ? route('iva.emisores.update', $emisor['id'])
        : route('iva.emisores.store');
    $muniInicialVal = str_pad((string)old('municipio', $emisor['municipio'] ?? '23'), 2, '0', STR_PAD_LEFT);
@endphp

<div class="form-container emisor-form-wrap" style="max-width: 1080px !important; margin: 20px auto !important;">

    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; margin-bottom: 18px;">
        <h2 class="form-title" style="margin: 0;">
            <i class="fa-solid fa-building-shield"></i>
            {{ $esEdicion ? 'Editar Emisor DTE' : 'Registrar Nuevo Emisor DTE' }}
        </h2>
        <a href="{{ route('iva.emisores.index') }}" class="btn-secondary" style="font-size: 13px;">
            <i class="fa-solid fa-arrow-left"></i> Volver al Listado
        </a>
    </div>

    {{-- ALERTAS --}}
    @if(session('error'))
        <div style="background: #7f1d1d; color: #fecaca; border: 1px solid #dc2626; padding: 12px 16px; border-radius: 8px; margin-bottom: 18px; font-size: 13px;">
            <i class="fa-solid fa-triangle-exclamation"></i> {{ session('error') }}
        </div>
    @endif

    @if($errors->any())
        <div style="background: #7f1d1d; color: #fecaca; border: 1px solid #dc2626; padding: 12px 16px; border-radius: 8px; margin-bottom: 18px; font-size: 13px;">
            <strong><i class="fa-solid fa-triangle-exclamation"></i> Corrija los siguientes campos:</strong>
            <ul style="margin: 6px 0 0 18px; padding: 0;">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ $actionUrl }}" enctype="multipart/form-data" class="erp-form">
        @csrf
        @if($esEdicion)
            @method('PUT')
        @endif

        {{-- SECCIÓN 1: EMPRESA E IDENTIFICACIÓN FISCAL --}}
        <h4>1. Empresa e Identificación Fiscal (Ministerio de Hacienda)</h4>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px;">
            <div class="form-group">
                <label>Empresa en ERP *</label>
                <select name="id_empresa" required>
                    <option value="">-- Seleccione Empresa --</option>
                    @foreach($empresas as $emp)
                        <option value="{{ $emp->id_empresa }}"
                            {{ (string)old('id_empresa', $emisor['id_empresa'] ?? '') === (string)$emp->id_empresa ? 'selected' : '' }}>
                            #{{ $emp->id_empresa }} — {{ $emp->nombre }} ({{ $emp->razon_social }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="form-group">
                <label>NIT (14 dígitos sin guiones) *</label>
                <input type="text"
                       id="input_nit"
                       name="nit"
                       value="{{ old('nit', $emisor['nit'] ?? '') }}"
                       placeholder="06140302870017"
                       maxlength="17"
                       required>
            </div>

            <div class="form-group">
                <label>NRC (sin guion) *</label>
                <input type="text"
                       name="nrc"
                       value="{{ old('nrc', $emisor['nrc'] ?? '') }}"
                       placeholder="1776516"
                       maxlength="12"
                       required>
            </div>

            <div class="form-group">
                <label>Estado</label>
                <select name="activo">
                    <option value="1" {{ old('activo', ($emisor['activo'] ?? true) ? '1' : '0') == '1' ? 'selected' : '' }}>Activo</option>
                    <option value="0" {{ old('activo', ($emisor['activo'] ?? true) ? '1' : '0') == '0' ? 'selected' : '' }}>Inactivo</option>
                </select>
            </div>
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 16px;">
            <div class="form-group">
                <label>Nombre / Razón Social *</label>
                <input type="text"
                       name="nombre_razon_social"
                       value="{{ old('nombre_razon_social', $emisor['nombre_razon_social'] ?? '') }}"
                       placeholder="ACEROSAL S.A. DE C.V."
                       required>
            </div>

            <div class="form-group">
                <label>Nombre Comercial</label>
                <input type="text"
                       name="nombre_comercial"
                       value="{{ old('nombre_comercial', $emisor['nombre_comercial'] ?? '') }}"
                       placeholder="ACEROSAL">
            </div>
        </div>

        <div style="display: grid; grid-template-columns: 1.5fr 0.65fr 1.35fr; gap: 18px;">
            <div class="form-group">
                <label>Buscar Actividad Económica (por código o nombre)</label>
                <select id="select_giro_ayuda">
                    <option value="">-- Escriba código o descripción para buscar --</option>
                    @foreach($giros as $g)
                        <option value="{{ $g->codigo }}"
                                data-desc="{{ $g->descripcion }}"
                                {{ old('cod_actividad', $emisor['cod_actividad'] ?? '') == $g->codigo ? 'selected' : '' }}>
                            {{ $g->codigo }} — {{ $g->descripcion }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="form-group">
                <label>Código Actividad *</label>
                <input type="text"
                       id="cod_actividad"
                       name="cod_actividad"
                       value="{{ old('cod_actividad', $emisor['cod_actividad'] ?? '') }}"
                       placeholder="46631"
                       required>
            </div>

            <div class="form-group">
                <label>Descripción Actividad Económica *</label>
                <input type="text"
                       id="desc_actividad"
                       name="desc_actividad"
                       value="{{ old('desc_actividad', $emisor['desc_actividad'] ?? '') }}"
                       placeholder="Venta al por mayor de materiales..."
                       required>
            </div>
        </div>

        <hr>

        {{-- SECCIÓN 2: UBICACIÓN, CONTACTO Y ESTABLECIMIENTO --}}
        <h4>2. Ubicación, Contacto y Códigos de Establecimiento</h4>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 16px;">
            <div class="form-group">
                <label>Departamento (CAT-012) *</label>
                @php $deptoVal = str_pad((string)old('departamento', $emisor['departamento'] ?? '06'), 2, '0', STR_PAD_LEFT); @endphp
                <select id="select_depto" name="departamento" required>
                    @foreach($departamentos as $d)
                        @php
                            $codD = str_pad((string)$d->depto_codigodte, 2, '0', STR_PAD_LEFT);
                            $deptoKey = (int)$d->depto_codigodte == 0 ? 17 : (int)$d->depto_codigodte;
                        @endphp
                        <option value="{{ $codD }}" data-depto-id="{{ $deptoKey }}" {{ $deptoVal === $codD ? 'selected' : '' }}>
                            {{ $codD }} — {{ $d->depto_nombre }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="form-group">
                <label>Municipio (CAT-013) *</label>
                <select id="select_muni" name="municipio" required></select>
            </div>

            <div class="form-group">
                <label>Teléfono *</label>
                <input type="text"
                       name="telefono"
                       value="{{ old('telefono', $emisor['telefono'] ?? '') }}"
                       placeholder="2222-0000"
                       required>
            </div>

            <div class="form-group">
                <label>Correo Electrónico Emisor *</label>
                <input type="email"
                       name="correo"
                       value="{{ old('correo', $emisor['correo'] ?? '') }}"
                       placeholder="facturacion@empresa.com"
                       required>
            </div>
        </div>

        <div class="form-group">
            <label>Dirección Complemento *</label>
            <input type="text"
                   name="direccion_complemento"
                   value="{{ old('direccion_complemento', $emisor['direccion_complemento'] ?? '') }}"
                   placeholder="Dirección registrada en Hacienda"
                   required>
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 16px;">
            <div class="form-group">
                <label>Tipo Establecimiento *</label>
                @php $tipoEst = old('tipo_establecimiento', $emisor['tipo_establecimiento'] ?? '02'); @endphp
                <select name="tipo_establecimiento" required>
                    @foreach($tiposEstablecimiento as $cod => $lbl)
                        <option value="{{ $cod }}" {{ $tipoEst === $cod ? 'selected' : '' }}>{{ $lbl }}</option>
                    @endforeach
                </select>
            </div>

            <div class="form-group">
                <label>Cód. Establecimiento Local *</label>
                <input type="text"
                       name="cod_establecimiento_local"
                       value="{{ old('cod_establecimiento_local', $emisor['cod_establecimiento_local'] ?? 'M001') }}"
                       maxlength="4"
                       style="text-transform: uppercase; font-family: monospace;"
                       required>
            </div>

            <div class="form-group">
                <label>Cód. Punto Venta Local *</label>
                <input type="text"
                       name="cod_punto_venta_local"
                       value="{{ old('cod_punto_venta_local', $emisor['cod_punto_venta_local'] ?? 'P001') }}"
                       maxlength="4"
                       style="text-transform: uppercase; font-family: monospace;"
                       required>
            </div>

            <div class="form-group">
                <label>Cód. Establecimiento MH (Opcional)</label>
                <input type="text"
                       name="cod_establecimiento_mh"
                       value="{{ old('cod_establecimiento_mh', $emisor['cod_establecimiento_mh'] ?? '') }}"
                       maxlength="4"
                       placeholder="Dejar vacío si es null"
                       style="text-transform: uppercase; font-family: monospace;">
            </div>

            <div class="form-group">
                <label>Cód. Punto Venta MH (Opcional)</label>
                <input type="text"
                       name="cod_punto_venta_mh"
                       value="{{ old('cod_punto_venta_mh', $emisor['cod_punto_venta_mh'] ?? '') }}"
                       maxlength="4"
                       placeholder="Dejar vacío si es null"
                       style="text-transform: uppercase; font-family: monospace;">
            </div>
        </div>

        <hr>

        {{-- SECCIÓN 3: AMBIENTE, CREDENCIALES API MH Y CERTIFICADO .CRT --}}
        <h4>3. Ambiente, Credenciales API de Hacienda y Certificado Digital (.crt)</h4>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(230px, 1fr)); gap: 16px;">
            <div class="form-group">
                <label>Ambiente Ministerio de Hacienda *</label>
                @php $amb = old('ambiente', $emisor['ambiente'] ?? '00'); @endphp
                <select name="ambiente" required>
                    <option value="00" {{ $amb === '00' ? 'selected' : '' }}>00 — Pruebas (Sandbox / apitest)</option>
                    <option value="01" {{ $amb === '01' ? 'selected' : '' }}>01 — Producción (api.dtes.mh.gob.sv)</option>
                </select>
            </div>

            <div class="form-group">
                <label>Usuario API MH (NIT sin guiones) *</label>
                <input type="text"
                       id="input_mh_user"
                       name="mh_user"
                       value="{{ old('mh_user', $emisor['mh_user'] ?? '') }}"
                       placeholder="Igual al NIT de 14 dígitos"
                       required>
            </div>

            <div class="form-group">
                <label>
                    Contraseña API Hacienda (mh_password)
                    @if($esEdicion && !empty($emisor['tiene_mh_password']))
                        <span style="color: #4ade80; font-size: 11px;">(Configurada ✓)</span>
                    @endif
                </label>
                <input type="password"
                       name="mh_password"
                       autocomplete="new-password"
                       placeholder="{{ $esEdicion ? 'Dejar vacío para mantener la actual' : 'Clave API generada en MH' }}">
            </div>
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 16px; margin-top: 6px;">
            <div class="form-group">
                <label>
                    Archivo Certificado Digital (.crt XML de Hacienda)
                    @if($esEdicion && !empty($emisor['tiene_certificado_archivo']))
                        <span style="color: #4ade80; font-size: 11px;">(Cargado: {{ $emisor['certificado_archivo_nombre'] }} ✓)</span>
                    @endif
                </label>
                <input type="file"
                       name="certificado_crt"
                       accept=".crt,.xml"
                       style="padding: 7px;">
                <small style="display: block; color: #94a3b8; font-size: 11px; margin-top: 4px;">
                    Se guarda de forma privada en <code>storage/app/certificates/{NIT}.crt</code> (fuera de Git y fuera de <code>public/</code>).
                </small>
            </div>

            <div class="form-group">
                <label>
                    Contraseña Privada del Certificado (passwordPri)
                    @if($esEdicion && !empty($emisor['tiene_certificate_password']))
                        <span style="color: #4ade80; font-size: 11px;">(Configurada ✓)</span>
                    @endif
                </label>
                <input type="password"
                       name="certificate_password"
                       autocomplete="new-password"
                       placeholder="{{ $esEdicion ? 'Dejar vacío para mantener la actual' : 'Clave Privada del .crt' }}">
            </div>
        </div>

        <hr>

        {{-- SECCIÓN 4: CORREO CORPORATIVO SALIENTE (SMTP POR EMISOR) --}}
        <h4>4. Correo Saliente Corporativo (SMTP propio por Emisor — Opcional)</h4>
        <div style="background: #0f172a; border: 1px solid #334155; color: #94a3b8; padding: 10px 14px; border-radius: 6px; font-size: 12px; margin-bottom: 14px;">
            <i class="fa-solid fa-envelope-circle-check" style="color: #38bdf8;"></i>
            Si configura estos datos, los DTE (PDF + JSON) de esta empresa se enviarán desde su propio correo corporativo. Si se dejan vacíos, el sistema usará el SMTP global del <code>.env</code> como respaldo.
        </div>

        <div style="display: grid; grid-template-columns: 1.5fr 0.7fr 0.8fr; gap: 16px;">
            <div class="form-group">
                <label>Servidor SMTP (Host)</label>
                <input type="text"
                       name="mail_host"
                       value="{{ old('mail_host', $emisor['mail_host'] ?? '') }}"
                       placeholder="Ej: smtp.gmail.com, smtp.office365.com o mail.empresa.com">
            </div>

            <div class="form-group">
                <label>Puerto SMTP</label>
                <input type="number"
                       name="mail_port"
                       value="{{ old('mail_port', $emisor['mail_port'] ?? '') }}"
                       placeholder="587 ó 465"
                       min="1"
                       max="65535">
            </div>

            <div class="form-group">
                <label>Cifrado</label>
                @php $encVal = strtolower((string)old('mail_encryption', $emisor['mail_encryption'] ?? 'tls')); @endphp
                <select name="mail_encryption">
                    <option value="tls" {{ $encVal === 'tls' ? 'selected' : '' }}>TLS (STARTTLS — Puerto 587)</option>
                    <option value="ssl" {{ $encVal === 'ssl' ? 'selected' : '' }}>SSL (SMTPS — Puerto 465)</option>
                </select>
            </div>
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(230px, 1fr)); gap: 16px;">
            <div class="form-group">
                <label>Usuario SMTP (Correo de autenticación)</label>
                <input type="text"
                       name="mail_username"
                       value="{{ old('mail_username', $emisor['mail_username'] ?? '') }}"
                       placeholder="facturacion@empresa.com">
            </div>

            <div class="form-group">
                <label>
                    Contraseña SMTP / Clave de Aplicación
                    @if($esEdicion && !empty($emisor['tiene_mail_password']))
                        <span style="color: #4ade80; font-size: 11px;">(Configurada ✓)</span>
                    @endif
                </label>
                <input type="password"
                       name="mail_password"
                       autocomplete="new-password"
                       placeholder="{{ $esEdicion ? 'Dejar vacío para mantener la actual' : 'Clave SMTP o App Password' }}">
            </div>
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 16px;">
            <div class="form-group">
                <label>Correo Remitente (From Address)</label>
                <input type="email"
                       name="mail_from_address"
                       value="{{ old('mail_from_address', $emisor['mail_from_address'] ?? '') }}"
                       placeholder="facturacion@empresa.com (si vacío usa Usuario SMTP)">
            </div>

            <div class="form-group">
                <label>Nombre Visible del Remitente (From Name)</label>
                <input type="text"
                       name="mail_from_name"
                       value="{{ old('mail_from_name', $emisor['mail_from_name'] ?? '') }}"
                       placeholder="Ej: ACEROSAL — Facturación Electrónica">
            </div>
        </div>

        <div class="form-actions" style="margin-top: 24px;">
            <button type="submit" class="btn-primary" style="display: inline-flex; align-items: center; gap: 7px;">
                <i class="fa-solid fa-floppy-disk"></i>
                {{ $esEdicion ? 'Guardar Cambios del Emisor' : 'Crear Emisor DTE' }}
            </button>
            <a href="{{ route('iva.emisores.index') }}" class="btn-secondary">Cancelar</a>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // Autocompletar código y descripción de actividad económica (con buscador Select2)
    const selectGiro = document.getElementById('select_giro_ayuda');
    const codAct = document.getElementById('cod_actividad');
    const descAct = document.getElementById('desc_actividad');

    function aplicarGiroSeleccionado() {
        if (!selectGiro) return;
        const opt = selectGiro.options[selectGiro.selectedIndex];
        if (opt && opt.value) {
            codAct.value = opt.value;
            descAct.value = opt.getAttribute('data-desc') || '';
        }
    }

    if (typeof jQuery !== 'undefined' && jQuery.fn.select2 && selectGiro) {
        jQuery('#select_giro_ayuda').select2({
            placeholder: '-- Escriba código o descripción para buscar --',
            allowClear: true,
            width: '100%'
        }).on('select2:select change', function () {
            aplicarGiroSeleccionado();
        });
    } else if (selectGiro) {
        selectGiro.addEventListener('change', aplicarGiroSeleccionado);
    }

    // Copiar NIT al Usuario API MH automáticamente si está vacío
    const nitInput = document.getElementById('input_nit');
    const mhUserInput = document.getElementById('input_mh_user');
    if (nitInput && mhUserInput) {
        nitInput.addEventListener('blur', function () {
            const soloDigitos = (this.value || '').replace(/\D/g, '');
            this.value = soloDigitos;
            if (!mhUserInput.value.trim() && soloDigitos.length === 14) {
                mhUserInput.value = soloDigitos;
            }
        });
    }

    // Cascada Departamento -> Municipio usando códigos DTE oficiales
    const allMunicipios = @json($municipios ?? []);
    const selectDepto = document.getElementById('select_depto');
    const selectMuni  = document.getElementById('select_muni');
    const muniInicial = @json($muniInicialVal);

    function cargarMunicipios(muniSeleccionado) {
        if (!selectDepto || !selectMuni) return;
        const opt = selectDepto.options[selectDepto.selectedIndex];
        const deptoId = opt ? opt.getAttribute('data-depto-id') : null;

        selectMuni.innerHTML = '';
        const filtrados = allMunicipios.filter(m => String(m.depto_id) === String(deptoId));

        if (!filtrados.length) {
            const defOpt = document.createElement('option');
            defOpt.value = muniSeleccionado || '23';
            defOpt.textContent = muniSeleccionado || '23';
            defOpt.selected = true;
            selectMuni.appendChild(defOpt);
            return;
        }

        filtrados.forEach(m => {
            const codM = String(m.muni_codigo || m.muni_codigodte || '').padStart(2, '0');
            const o = document.createElement('option');
            o.value = codM;
            o.textContent = `${codM} — ${m.muni_nombre}`;
            if (codM === muniSeleccionado) {
                o.selected = true;
            }
            selectMuni.appendChild(o);
        });
    }

    if (selectDepto) {
        selectDepto.addEventListener('change', function () {
            cargarMunicipios('');
        });
        cargarMunicipios(muniInicial);
    }
});
</script>
@endsection
