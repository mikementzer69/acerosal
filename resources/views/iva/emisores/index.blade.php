@extends('layouts.app')

@section('content')
<div class="erp-section" style="max-width: 1360px;">

    {{-- ENCABEZADO --}}
    <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 12px; margin-bottom: 16px;">
        <div>
            <h2 class="erp-title" style="margin-bottom: 4px;">
                <i class="fa-solid fa-building-shield"></i> Mantenimiento de Emisores DTE
            </h2>
            <div style="font-size: 13px; color: #334155; font-weight: 600;">
                Configuración fiscal, credenciales API de Hacienda y certificados digitales <code>.crt</code> por empresa
            </div>
        </div>

        <div style="display: flex; gap: 10px; align-items: center;">
            <a href="{{ route('iva.emisores.create') }}"
               class="btn-primary"
               style="display: inline-flex; align-items: center; gap: 7px;">
                <i class="fa-solid fa-plus"></i> Nuevo Emisor DTE
            </a>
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

    @if(!empty($errorConexion))
        <div style="background: #fef3c7; border: 1px solid #f59e0b; color: #92400e; padding: 14px 16px; border-radius: 8px; margin-bottom: 15px; font-size: 13px;">
            <i class="fa-solid fa-circle-exclamation"></i>
            <strong>Error de conexión con Facturación Electrónica:</strong> {{ $errorConexion }}
        </div>
    @endif

    {{-- INFO SEGURIDAD --}}
    <div style="background: #eff6ff; border: 1px solid #93c5fd; color: #1e3a8a; padding: 12px 16px; border-radius: 8px; margin-bottom: 18px; font-size: 13px; line-height: 1.5;">
        <i class="fa-solid fa-shield-halved"></i>
        <strong>Seguridad:</strong> Por normativa, cada empresa (ej. <strong>Acerosal</strong> y <strong>AceroNopa</strong>) debe tener su propio Emisor DTE con su NIT, claves de Hacienda y archivo <code>.crt</code>.
        Las contraseñas nunca se muestran en pantalla y el botón <strong>Probar MH</strong> valida el <code>.crt</code> y la conexión real con Hacienda <strong>sin emitir ninguna factura</strong>.
    </div>

    {{-- TABLA DE EMISORES --}}
    <div class="erp-table-container">
        <table class="erp-table">
            <thead>
                <tr>
                    <th style="width: 140px;">Empresa ERP</th>
                    <th>Razón Social / NIT / NRC</th>
                    <th style="width: 120px; text-align: center;">Ambiente</th>
                    <th style="width: 110px; text-align: center;">Estab / PV</th>
                    <th style="width: 185px;">Certificado & Claves</th>
                    <th style="width: 140px; text-align: center;">Token MH</th>
                    <th style="width: 220px; text-align: center;">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse($emisores as $e)
                    @php
                        $empErp = $empresas->get($e['id_empresa']);
                        $esProd = ($e['ambiente'] === '01');
                    @endphp
                    <tr>
                        <td>
                            <div style="font-weight: 700; color: #38bdf8;">
                                #{{ $e['id_empresa'] }} — {{ $empErp->nombre ?? 'Empresa #' . $e['id_empresa'] }}
                            </div>
                            <div style="font-size: 11px; margin-top: 3px;">
                                @if($e['activo'])
                                    <span style="background: #065f46; color: #6ee7b7; padding: 1px 6px; border-radius: 4px;">Activo</span>
                                @else
                                    <span style="background: #7f1d1d; color: #fca5a5; padding: 1px 6px; border-radius: 4px;">Inactivo</span>
                                @endif
                            </div>
                        </td>
                        <td>
                            <div style="font-weight: 700; color: #f8fafc;">{{ $e['nombre_razon_social'] }}</div>
                            @if(!empty($e['nombre_comercial']))
                                <div style="font-size: 11px; color: #94a3b8;">Comercial: {{ $e['nombre_comercial'] }}</div>
                            @endif
                            <div style="font-size: 12px; color: #cbd5e1; margin-top: 3px; font-family: monospace;">
                                NIT: <strong>{{ $e['nit'] }}</strong> &nbsp;|&nbsp; NRC: <strong>{{ $e['nrc'] }}</strong>
                            </div>
                        </td>
                        <td style="text-align: center;">
                            <span style="display: inline-block; padding: 4px 9px; border-radius: 5px; font-size: 11px; font-weight: 700;
                                {{ $esProd ? 'background: #14532d; color: #86efac; border: 1px solid #16a34a;' : 'background: #78350f; color: #fde68a; border: 1px solid #d97706;' }}">
                                {{ $esProd ? '01 - PROD' : '00 - PRUEBAS' }}
                            </span>
                        </td>
                        <td style="text-align: center; font-family: monospace; font-weight: 700;">
                            {{ $e['cod_establecimiento_local'] }}{{ $e['cod_punto_venta_local'] }}
                        </td>
                        <td>
                            <div style="font-size: 12px; margin-bottom: 4px;">
                                @if($e['tiene_certificado_archivo'])
                                    <span style="color: #4ade80;"><i class="fa-solid fa-file-shield"></i> {{ $e['certificado_archivo_nombre'] }}</span>
                                @else
                                    <span style="color: #f87171;"><i class="fa-solid fa-circle-xmark"></i> Falta archivo .crt</span>
                                @endif
                            </div>
                            <div style="display: flex; gap: 6px; flex-wrap: wrap; font-size: 11px;">
                                <span style="padding: 1px 6px; border-radius: 4px; {{ $e['tiene_mh_password'] ? 'background: #064e3b; color: #a7f3d0;' : 'background: #7f1d1d; color: #fecaca;' }}">
                                    API {{ $e['tiene_mh_password'] ? '✓' : '✗' }}
                                </span>
                                <span style="padding: 1px 6px; border-radius: 4px; {{ $e['tiene_certificate_password'] ? 'background: #064e3b; color: #a7f3d0;' : 'background: #7f1d1d; color: #fecaca;' }}">
                                    Privada {{ $e['tiene_certificate_password'] ? '✓' : '✗' }}
                                </span>
                                <span style="padding: 1px 6px; border-radius: 4px; {{ !empty($e['tiene_smtp_propio']) ? 'background: #1e3a8a; color: #93c5fd;' : 'background: #334155; color: #cbd5e1;' }}"
                                      title="{{ !empty($e['tiene_smtp_propio']) ? ($e['mail_username'] . ' via ' . $e['mail_host']) : 'Usando SMTP de respaldo (.env)' }}">
                                    {{ !empty($e['tiene_smtp_propio']) ? 'SMTP Propio ✓' : 'SMTP .env' }}
                                </span>
                            </div>
                        </td>
                        <td style="text-align: center; font-size: 11px;">
                            @if($e['tiene_token_vigente'])
                                <span style="color: #4ade80; font-weight: 700;"><i class="fa-solid fa-key"></i> Vigente</span>
                                <div style="color: #94a3b8; margin-top: 2px;">Hasta {{ $e['token_expires_at'] }}</div>
                            @else
                                <span style="color: #94a3b8;">Sin token activo</span>
                            @endif
                        </td>
                        <td style="text-align: center; white-space: nowrap;">
                            <div style="display: flex; gap: 6px; justify-content: center; flex-wrap: wrap;">
                                <button type="button"
                                        class="btn-table"
                                        style="background: #0284c7; padding: 6px 10px; font-size: 12px; font-weight: 600; border: none; cursor: pointer;"
                                        title="Verificar .crt (RS512) y probar autenticación real contra Hacienda sin emitir DTE"
                                        onclick="probarEmisor({{ $e['id'] }}, '{{ addslashes($e['nombre_razon_social']) }}', '{{ $e['ambiente'] }}')">
                                    <i class="fa-solid fa-plug-circle-check"></i>&nbsp;Probar MH
                                </button>

                                <button type="button"
                                        class="btn-table"
                                        style="background: #7c3aed; border: none; cursor: pointer;"
                                        title="Enviar correo de prueba con el SMTP de este emisor"
                                        onclick="probarCorreoEmisor({{ $e['id'] }}, '{{ addslashes($e['nombre_razon_social']) }}', '{{ addslashes($e['correo'] ?? '') }}')">
                                    <i class="fa-solid fa-envelope-circle-check"></i>
                                </button>

                                <a href="{{ route('iva.emisores.edit', $e['id']) }}"
                                   class="btn-table btn-edit"
                                   title="Editar Emisor DTE">
                                    <i class="fa-solid fa-pen-to-square"></i>
                                </a>

                                <form method="POST"
                                      action="{{ route('iva.emisores.limpiar_token', $e['id']) }}"
                                      onsubmit="return confirm('¿Limpiar el token en caché de Hacienda para {{ addslashes($e['nombre_razon_social']) }}?');"
                                      style="margin: 0;">
                                    @csrf
                                    <button type="submit"
                                            class="btn-table"
                                            style="background: #475569; border: none; cursor: pointer;"
                                            title="Limpiar token en caché">
                                        <i class="fa-solid fa-broom"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="no-results" style="padding: 30px;">
                            <i class="fa-solid fa-building-circle-exclamation" style="font-size: 2em; color: #64748b; display: block; margin-bottom: 8px;"></i>
                            No hay emisores DTE registrados todavía. Haga clic en <strong>Nuevo Emisor DTE</strong>.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<script>
function probarEmisor(id, nombre, ambiente) {
    const ambTexto = ambiente === '01' ? 'PRODUCCIÓN (api.dtes.mh.gob.sv)' : 'PRUEBAS (apitest.dtes.mh.gob.sv)';

    Swal.fire({
        title: 'Probando Certificado y Hacienda...',
        html: `<div style="font-size: 13px; color: #334155;">Verificando archivo <code>.crt</code>, firma RS512 y conexión real con <strong>${ambTexto}</strong> para <strong>${nombre}</strong>.<br><br>No se emitirá ningún DTE.</div>`,
        allowOutsideClick: false,
        didOpen: () => {
            Swal.showLoading();
        }
    });

    fetch(`{{ url('/iva/emisores') }}/${id}/probar`, {
        method: 'POST',
        headers: {
            'Accept': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
        }
    })
    .then(r => r.json())
    .then(res => {
        const cert = res.certificado || {};
        const mh   = res.hacienda || {};
        const okCert = cert.ok === true;
        const okMh   = mh.ok === true;
        const todoOk = res.success === true;

        Swal.fire({
            title: todoOk ? '¡Verificación Exitosa!' : 'Resultado de Verificación',
            icon: todoOk ? 'success' : 'warning',
            width: 600,
            html: `
                <div style="text-align: left; font-size: 13px; line-height: 1.5;">
                    <div style="padding: 10px 12px; border-radius: 6px; margin-bottom: 10px; border: 1px solid ${okCert ? '#16a34a' : '#dc2626'}; background: ${okCert ? '#f0fdf4' : '#fef2f2'};">
                        <div style="font-weight: 700; color: ${okCert ? '#166534' : '#991b1b'};">
                            ${okCert ? '✅' : '❌'} 1. Certificado Digital (.crt) y Firma RS512
                        </div>
                        <div style="margin-top: 4px; color: #1e293b;">${cert.mensaje || res.message || 'Sin respuesta'}</div>
                        ${cert.archivo ? `<div style="font-size: 11px; color: #475569; margin-top: 3px;">Archivo: <code>${cert.archivo}</code></div>` : ''}
                    </div>

                    <div style="padding: 10px 12px; border-radius: 6px; border: 1px solid ${okMh ? '#16a34a' : '#dc2626'}; background: ${okMh ? '#f0fdf4' : '#fef2f2'};">
                        <div style="font-weight: 700; color: ${okMh ? '#166534' : '#991b1b'};">
                            ${okMh ? '✅' : '❌'} 2. Conexión y Autenticación Hacienda (/seguridad/auth)
                        </div>
                        <div style="margin-top: 4px; color: #1e293b;">${mh.mensaje || res.message || 'Sin respuesta'}</div>
                        ${mh.url ? `<div style="font-size: 11px; color: #475569; margin-top: 3px;">URL: <code>${mh.url}</code></div>` : ''}
                        ${mh.token_valido_hasta ? `<div style="font-size: 11px; color: #166534; margin-top: 3px;">Token válido hasta: <strong>${mh.token_valido_hasta}</strong></div>` : ''}
                    </div>
                </div>
            `,
            confirmButtonText: 'Cerrar y Actualizar'
        }).then(() => {
            if (okMh) window.location.reload();
        });
    })
    .catch(err => {
        Swal.fire({
            title: 'Error de Comunicación',
            icon: 'error',
            text: err.message || 'No se pudo ejecutar la prueba.',
            confirmButtonText: 'Cerrar'
        });
    });
}

function probarCorreoEmisor(id, nombre, correoDefault) {
    Swal.fire({
        title: `Probar Correo SMTP — ${nombre}`,
        input: 'email',
        inputLabel: 'Correo de destino para recibir el mensaje de prueba:',
        inputValue: correoDefault || '',
        inputPlaceholder: 'correo@ejemplo.com',
        showCancelButton: true,
        confirmButtonText: '<i class="fa-solid fa-paper-plane"></i> Enviar Prueba',
        cancelButtonText: 'Cancelar',
        confirmButtonColor: '#7c3aed',
        showLoaderOnConfirm: true,
        preConfirm: (email) => {
            if (!email) {
                Swal.showValidationMessage('Ingrese un correo de destino válido.');
                return false;
            }
            return fetch(`{{ url('/iva/emisores') }}/${id}/probar-correo`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                },
                body: JSON.stringify({ correo_destino: email })
            })
            .then(async r => {
                const data = await r.json();
                if (!r.ok || !data.success) {
                    throw new Error(data.message || 'No se pudo enviar el correo de prueba.');
                }
                return data;
            })
            .catch(err => {
                Swal.showValidationMessage(`Error: ${err.message}`);
            });
        },
        allowOutsideClick: () => !Swal.isLoading()
    }).then(result => {
        if (result.isConfirmed && result.value) {
            const d = result.value;
            Swal.fire({
                title: '¡Correo de Prueba Enviado!',
                icon: 'success',
                html: `
                    <div style="text-align: left; font-size: 13px; line-height: 1.6;">
                        <div>${d.message}</div>
                        ${d.from ? `<div style="margin-top: 8px;"><strong>Remitente:</strong> <code>${d.from}</code></div>` : ''}
                        ${d.servidor ? `<div><strong>Servidor:</strong> <code>${d.servidor}</code></div>` : ''}
                    </div>
                `,
                confirmButtonText: 'Aceptar'
            });
        }
    });
}
</script>
@endsection
