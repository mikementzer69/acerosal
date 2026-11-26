@extends('layouts.app')

<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<style>
/* Ajuste de Select2 para el tema oscuro */
.select2-container--default .select2-selection--single {
    background-color: #111 !important;
    border: 1px solid #444 !important;
    height: 45px !important;
    color: white !important;
}
.select2-container--default .select2-selection--single .select2-selection__rendered {
    color: white !important;
    line-height: 45px !important;
}
.select2-container--default .select2-selection--single .select2-selection__arrow {
    height: 43px !important;
}
.select2-dropdown {
    background-color: #111 !important;
    border: 1px solid #444 !important;
    color: white !important;
}
.select2-search__field {
    background-color: #222 !important;
    color: white !important;
    border: 1px solid #444 !important;
}
.select2-results__option--highlighted[aria-selected] {
    background-color: #3b82f6 !important;
}
</style>
@section('content')

<div class="form-container">

    <h2 class="form-title">
        <i class="fa-solid fa-user-pen"></i> Editar Cliente
    </h2>

    {{-- MENSAJE DE ÉXITO --}}
    @if(session('success'))
        <div style="background-color: #064e3b; color: #a7f3d0; border: 1px solid #059669; padding: 14px 20px; border-radius: 8px; margin-bottom: 25px; font-weight: bold; font-size: 1rem; display: flex; align-items: center; gap: 12px; box-shadow: 0 4px 6px rgba(0,0,0,0.3);">
            <i class="fa-solid fa-circle-check" style="font-size: 1.4rem; color: #34d399;"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    {{-- MENSAJES DE ERROR DE VALIDACIÓN --}}
    @if ($errors->any())
        <div style="background-color: #7f1d1d; color: #fecaca; border: 1px solid #dc2626; padding: 15px 20px; border-radius: 8px; margin-bottom: 25px; font-weight: bold; font-size: 0.95rem; box-shadow: 0 4px 6px rgba(0,0,0,0.3);">
            <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 8px;">
                <i class="fa-solid fa-triangle-exclamation" style="font-size: 1.4rem; color: #f87171;"></i>
                <span>Por favor revisa los siguientes errores para poder guardar:</span>
            </div>
            <ul style="margin: 0; padding-left: 28px; font-weight: normal; line-height: 1.6;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST"
          action="{{ route('clientes.update', $cliente->id_cliente) }}"
          class="erp-form">

        @csrf
        @method('PUT')

        {{-- TÍTULO 1 --}}
        <h5 style="color: #aaa; border-bottom: 1px solid #444; margin-bottom: 25px; padding-bottom: 5px; font-size: 0.9rem; text-transform: uppercase; letter-spacing: 1px;">
            Datos de Identificación
        </h5>

        {{-- LÍNEA 1: CÓDIGO | TIPO | DOCUMENTO --}}
        {{-- Aumentamos el gap a 30px para mayor separación --}}
        <div style="display: flex; gap: 30px; margin-bottom: 20px; flex-wrap: wrap;">

            {{-- Código (Solo lectura - Gris metálico para resaltar pero oscuro) --}}
            <div style="flex: 1; min-width: 150px;">
                <label style="display:block; margin-bottom: 8px; color: #ddd;">Código</label>
                <input type="text"
                       name="codigo"
                       value="{{ $cliente->codigo }}"
                       style="width: 100%; background-color: #4a5568 !important; color: #fff !important; font-weight: bold; border: 1px solid #2d3748; padding: 10px; border-radius: 4px;">
            </div>

            {{-- Tipo Cliente (Fondo Negro, Letra Blanca) --}}
            <div style="flex: 1; min-width: 150px;">
                <label style="display:block; margin-bottom: 8px; color: #ddd;">Tipo Cliente *</label>
                <select name="tipo_cliente" style="width: 100%; height: 45px; padding: 5px 10px; background-color: #111; color: #fff; border: 1px solid #444; border-radius: 4px;">
                    <option value="NATURAL" {{ $cliente->tipo_cliente == 'NATURAL' ? 'selected' : '' }}>Persona Natural</option>
                    <option value="JURIDICO" {{ $cliente->tipo_cliente == 'JURIDICO' ? 'selected' : '' }}>Jurídico (Empresa)</option>
                    <option value="EXENTO" {{ $cliente->tipo_cliente == 'EXENTO' ? 'selected' : '' }}>Contribuyente Exento</option>
                </select>
            </div>

            {{-- Origen --}}
            <div style="flex: 1; min-width: 120px;">
                <label style="display:block; margin-bottom: 8px; color: #ddd;">Origen *</label>
                <select name="origen" style="width: 100%; height: 45px; padding: 5px 10px; background-color: #111; color: #fff; border: 1px solid #444; border-radius: 4px;">
                    <option value="N" {{ $cliente->origen == 'N' ? 'selected' : '' }}>Nacional</option>
                    <option value="E" {{ $cliente->origen == 'E' ? 'selected' : '' }}>Extranjero</option>
                </select>
            </div>

            {{-- Tipo Contribuyente --}}
            <div style="flex: 1; min-width: 150px;">
                @php
                    $valTipo = strtoupper(trim((string)old('tipo_contribuyente', $cliente->tipo_contribuyente)));
                @endphp
                <select name="tipo_contribuyente" style="width: 100%; height: 45px; padding: 5px 10px; background-color: #111; color: #fff; border: 1px solid #444; border-radius: 4px;">
                    <option value="O" {{ in_array($valTipo, ['O', '0', 'N', '']) ? 'selected' : '' }}>Otros (O)</option>
                    <option value="P" {{ in_array($valTipo, ['P', '3']) ? 'selected' : '' }}>Pequeño (P)</option>
                    <option value="M" {{ in_array($valTipo, ['M', '2']) ? 'selected' : '' }}>Mediano (M)</option>
                    <option value="G" {{ in_array($valTipo, ['G', '1']) ? 'selected' : '' }}>Grande (G)</option>
                </select>
            </div>

            {{-- Documento --}}
            <div style="flex: 1; min-width: 180px;">
                <label style="display:block; margin-bottom: 8px; color: #ddd;">Documento (DUI)</label>
                <input type="text" name="documento" value="{{ old('documento', $cliente->documento) }}" placeholder="00000000-0"
                       style="width: 100%; padding: 10px; background-color: #111; color: #fff; border: 1px solid #444; border-radius: 4px;">
                <small id="help_dui" style="display:block; color:#888; font-size:0.75rem; margin-top:4px;">DUI: 9 dígitos (00000000-0)</small>
            </div>
            
            {{-- NIT --}}
            <div style="flex: 1; min-width: 180px;">
                <label style="display:block; margin-bottom: 8px; color: #ddd;">NIT</label>
                <input type="text" name="nit" value="{{ old('nit', $cliente->nit) }}" placeholder="0000-000000-000-0 ó 00000000-0"
                       style="width: 100%; padding: 10px; background-color: #111; color: #fff; border: 1px solid #444; border-radius: 4px;">
                <small id="help_nit" style="display:block; color:#888; font-size:0.75rem; margin-top:4px;">Empresa: 14 dígitos | Natural: 9 dígitos</small>
            </div>

            {{-- NRC --}}
            <div style="flex: 1; min-width: 150px;">
                <label style="display:block; margin-bottom: 8px; color: #ddd;">NRC</label>
                <input type="text" name="nrc" value="{{ old('nrc', $cliente->nrc) }}" placeholder="123456-7"
                       style="width: 100%; padding: 10px; background-color: #111; color: #fff; border: 1px solid #444; border-radius: 4px;">
                <small style="display:block; color:#888; font-size:0.75rem; margin-top:4px;">Registro IVA (ej. 123456-7)</small>
            </div>

            {{-- Giro de Negocio --}}
            <div style="flex: 1; min-width: 250px;">
                <label style="display:block; margin-bottom: 8px; color: #ddd;">Giro de Negocio</label>
                <select name="id_giro" style="width: 100%; height: 45px; padding: 5px 10px; background-color: #111; color: #fff; border: 1px solid #444; border-radius: 4px;">
                    <option value="">-- Seleccione --</option>
                    @foreach($giros as $giro)
                        <option value="{{ $giro->id }}" {{ $cliente->id_giro == $giro->id ? 'selected' : '' }}>
                            {{ $giro->codigo }} - {{ $giro->descripcion }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        {{-- LÍNEA 2: NOMBRES --}}
        <div style="display: flex; gap: 30px; margin-bottom: 20px; flex-wrap: wrap;">
            <div style="flex: 1; min-width: 250px;">
                <label style="display:block; margin-bottom: 8px; color: #ddd;">Nombre Fiscal (Razón Social) *</label>
                <input type="text" name="nombre" value="{{ old('nombre', $cliente->nombre) }}" required
                       style="width: 100%; padding: 10px; background-color: #111; color: #fff; border: 1px solid #444; border-radius: 4px;">
            </div>
            <div style="flex: 1; min-width: 250px;">
                <label style="display:block; margin-bottom: 8px; color: #ddd;">Nombre Comercial</label>
                <input type="text" name="nombre_comercial" value="{{ old('nombre_comercial', $cliente->nombre_comercial) }}"
                       style="width: 100%; padding: 10px; background-color: #111; color: #fff; border: 1px solid #444; border-radius: 4px;">
            </div>
        </div>

        {{-- LÍNEA EXTRA: DOCUMENTOS EXTRANJEROS --}}
        <div style="display: flex; gap: 30px; margin-bottom: 20px; flex-wrap: wrap;">
            <div style="flex: 1; min-width: 200px;">
                <label style="display:block; margin-bottom: 8px; color: #ddd;">NIT Extranjero (NITE)</label>
                <input type="text" name="nite" value="{{ old('nite', $cliente->nite) }}" placeholder="Opcional..."
                       style="width: 100%; padding: 10px; background-color: #111; color: #fff; border: 1px solid #444; border-radius: 4px;">
            </div>
            <div style="flex: 1; min-width: 200px;">
                <label style="display:block; margin-bottom: 8px; color: #ddd;">Pasaporte</label>
                <input type="text" name="pasaporte" value="{{ old('pasaporte', $cliente->pasaporte) }}" placeholder="Opcional..."
                       style="width: 100%; padding: 10px; background-color: #111; color: #fff; border: 1px solid #444; border-radius: 4px;">
            </div>
        </div>

        {{-- TÍTULO 2 --}}
        <h5 style="color: #aaa; border-bottom: 1px solid #444; margin: 30px 0 25px 0; padding-bottom: 5px; font-size: 0.9rem; text-transform: uppercase; letter-spacing: 1px;">
            Contacto y Ubicación
        </h5>

        {{-- LÍNEA 3: TELÉFONO | CORREO --}}
        <div style="display: flex; gap: 30px; margin-bottom: 20px; flex-wrap: wrap;">
            <div style="flex: 1; min-width: 200px;">
                <label style="display:block; margin-bottom: 8px; color: #ddd;">Teléfono</label>
                <input type="text" name="telefono" value="{{ old('telefono', $cliente->telefono) }}"
                       style="width: 100%; padding: 10px; background-color: #111; color: #fff; border: 1px solid #444; border-radius: 4px;">
            </div>
            <div style="flex: 1; min-width: 200px;">
                <label style="display:block; margin-bottom: 8px; color: #ddd;">Correo Electrónico</label>
                <input type="email" name="correo" value="{{ old('correo', $cliente->correo) }}"
                       style="width: 100%; padding: 10px; background-color: #111; color: #fff; border: 1px solid #444; border-radius: 4px;">
            </div>
        </div>

        {{-- LÍNEA EXTRA: DIRECCIÓN | CONTACTO --}}
        <div style="display: flex; gap: 30px; margin-bottom: 20px; flex-wrap: wrap;">
             <div style="flex: 1; min-width: 200px;">
                <label style="display:block; margin-bottom: 8px; color: #ddd;">Dirección</label>
                <input type="text" name="direccion" value="{{ old('direccion', $cliente->direccion) }}"
                       style="width: 100%; padding: 10px; background-color: #111; color: #fff; border: 1px solid #444; border-radius: 4px;">
            </div>
            <div style="flex: 1; min-width: 200px;">
                <label style="display:block; margin-bottom: 8px; color: #ddd;">Contacto Principal</label>
                <input type="text" name="contacto_principal" value="{{ old('contacto_principal', $cliente->contacto_principal) }}"
                       style="width: 100%; padding: 10px; background-color: #111; color: #fff; border: 1px solid #444; border-radius: 4px;">
            </div>
        </div>

        {{-- LÍNEA 4: DEPARTAMENTO | CIUDAD --}}
        <div style="display: flex; gap: 30px; margin-bottom: 20px; flex-wrap: wrap;">
            <div style="flex: 1; min-width: 200px;">
                <label style="display:block; margin-bottom: 8px; color: #ddd;">Departamento</label>
                <select name="departamento" id="select_departamento" style="width: 100%; height: 45px; padding: 5px 10px; background-color: #111; color: #fff; border: 1px solid #444; border-radius: 4px;">
                    <option value="">-- Seleccione Departamento --</option>
                    @foreach($departamentos as $depto)
                        @php
                            $currentDepto = strtoupper(trim(old('departamento', $cliente->departamento ?? '')));
                            $deptoUpper = strtoupper(trim($depto->depto_nombre));
                            $isSel = ($currentDepto === $deptoUpper || str_contains($currentDepto, $deptoUpper) || str_contains($deptoUpper, $currentDepto));
                        @endphp
                        <option value="{{ $depto->depto_nombre }}"
                                data-depto-key="{{ (int)$depto->depto_codigodte == 0 ? 17 : (int)$depto->depto_codigodte }}"
                                data-codigodte="{{ $depto->depto_codigodte }}"
                                {{ $isSel ? 'selected' : '' }}>
                            {{ $depto->depto_nombre }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div style="flex: 1; min-width: 200px;">
                <label style="display:block; margin-bottom: 8px; color: #ddd;">Ciudad / Municipio</label>
                <select name="ciudad" id="select_ciudad" style="width: 100%; height: 45px; padding: 5px 10px; background-color: #111; color: #fff; border: 1px solid #444; border-radius: 4px;">
                    <option value="">-- Seleccione Municipio --</option>
                </select>
            </div>
        </div>

        {{-- TÍTULO 3 --}}
        <h5 style="color: #aaa; border-bottom: 1px solid #444; margin: 30px 0 25px 0; padding-bottom: 5px; font-size: 0.9rem; text-transform: uppercase; letter-spacing: 1px;">
            Crédito y Estado
        </h5>

        {{-- LÍNEA 5: LÍMITE | DÍAS | ESTADO --}}
        <div style="display: flex; gap: 30px; margin-bottom: 20px; flex-wrap: wrap;">
            <div style="flex: 1; min-width: 150px;">
                <label style="display:block; margin-bottom: 8px; color: #ddd;">Límite Crédito ($)</label>
                <input type="number" step="0.01" name="limite_credito" value="{{ old('limite_credito', $cliente->limite_credito) }}"
                       style="width: 100%; padding: 10px; background-color: #111; color: #fff; border: 1px solid #444; border-radius: 4px;">
            </div>
            <div style="flex: 1; min-width: 150px;">
                <label style="display:block; margin-bottom: 8px; color: #ddd;">Días Crédito</label>
                <input type="number" name="dias_credito" value="{{ old('dias_credito', $cliente->dias_credito) }}"
                       style="width: 100%; padding: 10px; background-color: #111; color: #fff; border: 1px solid #444; border-radius: 4px;">
            </div>
            <div style="flex: 1; min-width: 150px;">
                <label style="display:block; margin-bottom: 8px; color: #ddd;">Estado</label>
                <select name="estado" style="width: 100%; height: 45px; padding: 5px 10px; background-color: #111; color: #fff; border: 1px solid #444; border-radius: 4px;">
                    <option value="ACTIVO" {{ $cliente->estado == 'ACTIVO' ? 'selected' : '' }}>ACTIVO</option>
                    <option value="INACTIVO" {{ $cliente->estado == 'INACTIVO' ? 'selected' : '' }}>INACTIVO</option>
                    <option value="BLOQUEADO" {{ $cliente->estado == 'BLOQUEADO' ? 'selected' : '' }}>BLOQUEADO</option>
                </select>
            </div>
            
            <div style="flex: 1; min-width: 150px; display: flex; align-items: center; margin-top: 25px;">
                @php
                    $valExento = old('exento', $cliente->exento ?? '0');
                    $isExentoChecked = in_array(strtoupper(trim((string)$valExento)), ['1', 'S', 'SI', 'TRUE'], true);
                @endphp
                <input type="checkbox" name="exento" value="1" {{ $isExentoChecked ? 'checked' : '' }} id="exento" style="width: 20px; height: 20px; margin-right: 10px; cursor: pointer;">
                <label for="exento" style="color: #ddd; cursor: pointer;">Cliente Exento de Impuestos</label>
            </div>
        </div>

        {{-- BOTONES DE ACCIÓN --}}
        <div class="erp-actions" style="margin-top: 40px; text-align: center; display: flex; justify-content: center; gap: 15px; flex-wrap: wrap;">
            {{-- Guardar Cambios (Permanece en la vista para verificar cambios) --}}
            <button class="btn-primary" type="submit" style="padding: 12px 28px; font-size: 1rem; cursor: pointer; display: inline-flex; align-items: center; gap: 8px;">
                <i class="fa-solid fa-floppy-disk"></i> Guardar Cambios
            </button>

            {{-- Guardar y Volver al Directorio --}}
            <button class="btn-primary" type="submit" name="redirect_to" value="index" style="background-color: #2563eb; border: 1px solid #1d4ed8; padding: 12px 28px; font-size: 1rem; cursor: pointer; display: inline-flex; align-items: center; gap: 8px;">
                <i class="fa-solid fa-arrow-left-long"></i> Guardar y Volver al Listado
            </button>

            {{-- Cancelar --}}
            <a class="btn-secondary" href="{{ route('clientes.index') }}" style="padding: 12px 25px; font-size: 1rem; text-decoration: none; cursor: pointer; display: inline-flex; align-items: center; gap: 8px;">
                <i class="fa-solid fa-xmark"></i> Cancelar
            </a>
        </div>

    </form>
</div>

@endsection

<script>
$(document).ready(function() {
    $('select[name="id_giro"]').select2({
        placeholder: '-- Escribe para buscar giro --',
        allowClear: true
    });
});

document.addEventListener('DOMContentLoaded', function() {
    const tipoClienteSelect = document.querySelector('select[name="tipo_cliente"]');
    const duiInput = document.querySelector('input[name="documento"]');
    const nitInput = document.querySelector('input[name="nit"]');
    const nrcInput = document.querySelector('input[name="nrc"]');

    function formatearDUI(val) {
        let digits = val.replace(/\D/g, '');
        if (!digits) return '';
        if (digits.length > 9) {
            // Formato NIT 14 dígitos si se colocó en documento
            digits = digits.slice(0, 14);
            let m = digits.match(/(\d{0,4})(\d{0,6})(\d{0,3})(\d{0,1})/);
            return !m[2] ? m[1] : m[1] + (m[2] ? '-' + m[2] : '') + (m[3] ? '-' + m[3] : '') + (m[4] ? '-' + m[4] : '');
        }
        digits = digits.slice(0, 9);
        let m = digits.match(/(\d{0,8})(\d{0,1})/);
        return !m[2] ? m[1] : m[1] + '-' + m[2];
    }

    function formatearNIT(val) {
        let isNatural = tipoClienteSelect && tipoClienteSelect.value === 'NATURAL';
        let digits = val.replace(/\D/g, '').slice(0, 14);
        if (!digits) return '';

        if (isNatural && digits.length <= 9) {
            // Persona natural: 9 dígitos con guion al final
            let m = digits.match(/(\d{0,8})(\d{0,1})/);
            return !m[2] ? m[1] : m[1] + '-' + m[2];
        }

        // 14 dígitos (Empresa o tradicional)
        let m = digits.match(/(\d{0,4})(\d{0,6})(\d{0,3})(\d{0,1})/);
        return !m[2] ? m[1] : m[1] + (m[2] ? '-' + m[2] : '') + (m[3] ? '-' + m[3] : '') + (m[4] ? '-' + m[4] : '');
    }

    function formatearNRC(val) {
        let digits = val.replace(/\D/g, '').slice(0, 8);
        if (!digits) return '';
        return digits.length > 1 ? digits.slice(0, -1) + '-' + digits.slice(-1) : digits;
    }

    if (duiInput) {
        duiInput.addEventListener('input', function(e) {
            e.target.value = formatearDUI(e.target.value);
        });
    }

    if (nitInput) {
        nitInput.addEventListener('input', function(e) {
            e.target.value = formatearNIT(e.target.value);
        });
    }

    if (nrcInput) {
        nrcInput.addEventListener('input', function(e) {
            e.target.value = formatearNRC(e.target.value);
        });
    }

    if (tipoClienteSelect) {
        tipoClienteSelect.addEventListener('change', function() {
            if (nitInput && nitInput.value) {
                nitInput.value = formatearNIT(nitInput.value);
            }
        });
    }

    // Lógica dinámica de Departamentos y Municipios en Edición
    const allMunicipios = @json($municipios ?? []);
    const selectDepto = document.getElementById('select_departamento');
    const selectCiudad = document.getElementById('select_ciudad');

    function actualizarMunicipios(ciudadSeleccionada = null) {
        if (!selectDepto || !selectCiudad) return;

        const selectedOption = selectDepto.options[selectDepto.selectedIndex];
        const deptoKey = selectedOption ? selectedOption.getAttribute('data-depto-key') : null;

        selectCiudad.innerHTML = '';

        if (!deptoKey) {
            selectCiudad.innerHTML = '<option value="">-- Seleccione primero un Departamento --</option>';
            return;
        }

        selectCiudad.innerHTML = '<option value="">-- Seleccione Municipio --</option>';

        const filtrados = allMunicipios.filter(m => String(m.depto_id) === String(deptoKey));
        let encontrado = false;
        const objetivo = ciudadSeleccionada ? ciudadSeleccionada.trim().toUpperCase() : '';

        filtrados.forEach(muni => {
            const opt = document.createElement('option');
            opt.value = muni.muni_nombre;
            opt.textContent = muni.muni_nombre;
            opt.setAttribute('data-codigodte', muni.muni_codigodte);

            if (objetivo) {
                const muniUpper = muni.muni_nombre.toUpperCase();
                if (muniUpper === objetivo || muniUpper.includes(objetivo) || objetivo.includes(muniUpper)) {
                    opt.selected = true;
                    encontrado = true;
                }
            }

            selectCiudad.appendChild(opt);
        });

        if (objetivo && !encontrado) {
            const optExtra = document.createElement('option');
            optExtra.value = ciudadSeleccionada;
            optExtra.textContent = ciudadSeleccionada;
            optExtra.selected = true;
            selectCiudad.appendChild(optExtra);
        }
    }

    if (selectDepto) {
        selectDepto.addEventListener('change', function() {
            actualizarMunicipios();
        });
    }

    // Inicializar cargando los municipios del cliente actual
    actualizarMunicipios(@json(old('ciudad', $cliente->ciudad)));

    @if(session('success'))
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: 'success',
                title: '¡Operación Exitosa!',
                text: "{{ session('success') }}",
                timer: 2500,
                showConfirmButton: false,
                background: '#1e293b',
                color: '#fff'
            });
        }
    @endif
});
</script>
