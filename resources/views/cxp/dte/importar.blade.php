@extends('layouts.app')

@section('content')
<div class="erp-section" style="max-width: 1440px;">

    {{-- ENCABEZADO --}}
    <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 12px; margin-bottom: 16px;">
        <div>
            <h2 class="erp-title" style="margin-bottom: 4px;">
                <i class="fa-solid fa-file-code" style="color: #0284c7;"></i> Importación Masiva de JSON DTE (Facturas Electrónicas Recibidas)
            </h2>
            <div style="font-size: 13px; color: #475569;">
                Extraiga automáticamente Proveedor, N° Control, UUID, Sello MH, Gravado, IVA 13% Crédito Fiscal y Vencimiento desde archivos `.json` o `.zip`, o leyendo la carpeta del servidor.
            </div>
        </div>
        <div style="display: flex; gap: 8px;">
            <a href="{{ route('cxp.cargos.create') }}" class="btn-secondary" style="text-decoration: none;">Registro Manual</a>
            <a href="{{ route('cxp.index') }}" class="btn-secondary" style="text-decoration: none;">Volver a CxP</a>
        </div>
    </div>

    @if(session('success'))
        <div style="background: #dcfce7; border: 1px solid #16a34a; color: #14532d; padding: 12px 16px; border-radius: 8px; margin-bottom: 14px; font-weight: 700;">
            <i class="fa-solid fa-circle-check"></i> {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div style="background: #fee2e2; border: 1px solid #dc2626; color: #7f1d1d; padding: 12px 16px; border-radius: 8px; margin-bottom: 14px; font-weight: 700;">
            <i class="fa-solid fa-triangle-exclamation"></i> {{ session('error') }}
        </div>
    @endif

    {{-- DOS MODOS DE LECTURA MASIVA --}}
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(430px, 1fr)); gap: 16px; margin-bottom: 20px;">

        {{-- MODO 1: SUBIR CARPETA LOCAL DE LA PC O MÚLTIPLES .JSON / .ZIP SIN LÍMITE DE 20 ARCHIVOS --}}
        <div style="background: #0f172a; color: #f8fafc; border: 1px solid #334155; border-top: 4px solid #0284c7; border-radius: 12px; padding: 18px 20px;">
            <h4 style="margin: 0 0 8px; color: #38bdf8; font-size: 15.5px; font-weight: 800;">
                <i class="fa-solid fa-laptop-file"></i> Opción 1: Cargar Carpeta Local o Archivos .JSON desde su PC
            </h4>
            <p style="margin: 0 0 12px; font-size: 12px; color: #94a3b8;">
                Elija directamente <strong>la carpeta de su computadora</strong> donde guardó los JSON del correo (o seleccione 100+ archivos `.json` sueltos sin necesidad de crear `.zip`). Todo se agrupa automáticamente con <strong>un solo mensaje de confirmación</strong>.
            </p>

            <form id="formSubirDteLocal" method="POST" action="{{ route('cxp.dte.importar.previsualizar') }}" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="modo" value="subir">

                {{-- Input real oculto donde JS deposita el paquete unificado --}}
                <input type="file" name="archivos[]" id="inPayloadFinal" multiple style="display: none;">

                {{-- Selectores amigables para Carpeta completa de la PC o Archivos sueltos --}}
                <input type="file" id="inCarpetaPc" webkitdirectory directory multiple style="display: none;" onchange="procesarSeleccionLocal(this.files, 'carpeta')">
                <input type="file" id="inArchivosPc" accept=".json,.zip" multiple style="display: none;" onchange="procesarSeleccionLocal(this.files, 'archivos')">

                <div style="display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 8px;">
                    <button type="button" onclick="document.getElementById('inCarpetaPc').click()"
                            style="flex: 1; min-width: 190px; background: #1e293b; color: #38bdf8; border: 1px dashed #38bdf8; border-radius: 8px; padding: 10px 12px; font-weight: 800; font-size: 12.5px; cursor: pointer;">
                        <i class="fa-solid fa-folder-plus"></i> Elegir Carpeta de mi PC
                    </button>
                    <button type="button" onclick="document.getElementById('inArchivosPc').click()"
                            style="flex: 1; min-width: 190px; background: #1e293b; color: #e2e8f0; border: 1px dashed #64748b; border-radius: 8px; padding: 10px 12px; font-weight: 700; font-size: 12.5px; cursor: pointer;">
                        <i class="fa-solid fa-file-circle-plus"></i> Elegir Archivos .JSON / .ZIP
                    </button>
                </div>

                <div id="lblResumenSeleccionLocal" style="background: #1e293b; border-radius: 6px; padding: 7px 11px; margin-bottom: 10px; font-size: 12px; color: #94a3b8;">
                    <i class="fa-solid fa-circle-info"></i> Ningún archivo seleccionado aún.
                </div>

                <div style="display: grid; grid-template-columns: 1fr 110px; gap: 10px; margin-bottom: 10px;">
                    <div>
                        <label style="display: block; font-size: 11px; color: #cbd5e1; margin-bottom: 3px;">Categoría Gasto por Defecto</label>
                        <select name="categoria_gasto" style="width: 100%; height: 36px; padding: 4px 8px; background: #1e293b; color: #fff; border: 1px solid #475569; border-radius: 6px; font-size: 12px;">
                            @foreach($categorias as $cat)
                                <option value="{{ $cat }}">{{ $cat }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label style="display: block; font-size: 11px; color: #cbd5e1; margin-bottom: 3px;">Plazo Crédito (d)</label>
                        <input type="number" min="0" name="dias_credito_defecto" value="30"
                               style="width: 100%; height: 36px; padding: 4px 8px; background: #1e293b; color: #fff; border: 1px solid #475569; border-radius: 6px;">
                    </div>
                </div>

                <div style="display: flex; gap: 14px; flex-wrap: wrap; font-size: 12px; margin-bottom: 12px;">
                    <label style="display: flex; align-items: center; gap: 6px; cursor: pointer;">
                        <input type="checkbox" name="solo_credito" value="1">
                        <span>Solo DTE a Crédito</span>
                    </label>
                    <label style="display: flex; align-items: center; gap: 6px; cursor: pointer; color: #fde68a;">
                        <input type="hidden" name="crear_proveedores" value="0">
                        <input type="checkbox" name="crear_proveedores" value="1" checked>
                        <span>Auto-crear proveedores nuevos</span>
                    </label>
                </div>

                <button type="submit" id="btnSubirLoteLocal" class="btn-primary" style="width: 100%; background: #0284c7; padding: 10px; font-weight: 800;">
                    <i class="fa-solid fa-magnifying-glass"></i> Leer y Previsualizar Lote Completo
                </button>
            </form>
        </div>

        {{-- MODO 2: LEER DIRECTAMENTE DESDE LA CARPETA DEL SERVIDOR --}}
        <div style="background: #0f172a; color: #f8fafc; border: 1px solid #334155; border-top: 4px solid #10b981; border-radius: 12px; padding: 18px 20px; display: flex; flex-direction: column; justify-content: space-between;">
            <div>
                <h4 style="margin: 0 0 10px; color: #4ade80; font-size: 15.5px; font-weight: 800;">
                    <i class="fa-solid fa-folder-open"></i> Opción 2: Leer Carpeta del Servidor (Masivo Automático)
                </h4>
                <p style="margin: 0 0 10px; font-size: 12px; color: #94a3b8;">
                    Coloque los `.json` recibidos en la carpeta configurada del VPS y escanéela en un clic. Al importar, los archivos procesados se mueven automáticamente a `procesados/`.
                </p>

                <div style="background: #1e293b; border: 1px dashed #475569; border-radius: 8px; padding: 10px 12px; margin-bottom: 12px; font-size: 12px;">
                    <div style="color: #94a3b8;">Ruta monitoreada:</div>
                    <code style="color: #38bdf8; font-weight: 700; word-break: break-all;">{{ $carpetaServidor }}</code>
                    <div style="margin-top: 6px; color: #4ade80; font-weight: 800;">
                        <i class="fa-solid fa-file-lines"></i> Archivos .json detectados ahora: {{ $pendientesServidor }}
                    </div>
                </div>
            </div>

            <form method="POST" action="{{ route('cxp.dte.importar.previsualizar') }}">
                @csrf
                <input type="hidden" name="modo" value="carpeta">

                <div style="display: grid; grid-template-columns: 1fr 110px; gap: 10px; margin-bottom: 10px;">
                    <div>
                        <label style="display: block; font-size: 11px; color: #cbd5e1; margin-bottom: 3px;">Categoría Gasto por Defecto</label>
                        <select name="categoria_gasto" style="width: 100%; height: 36px; padding: 4px 8px; background: #1e293b; color: #fff; border: 1px solid #475569; border-radius: 6px; font-size: 12px;">
                            @foreach($categorias as $cat)
                                <option value="{{ $cat }}">{{ $cat }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label style="display: block; font-size: 11px; color: #cbd5e1; margin-bottom: 3px;">Plazo Crédito (d)</label>
                        <input type="number" min="0" name="dias_credito_defecto" value="30"
                               style="width: 100%; height: 36px; padding: 4px 8px; background: #1e293b; color: #fff; border: 1px solid #475569; border-radius: 6px;">
                    </div>
                </div>

                <div style="display: flex; gap: 14px; flex-wrap: wrap; font-size: 12px; margin-bottom: 12px;">
                    <label style="display: flex; align-items: center; gap: 6px; cursor: pointer;">
                        <input type="checkbox" name="solo_credito" value="1">
                        <span>Solo DTE a Crédito</span>
                    </label>
                    <label style="display: flex; align-items: center; gap: 6px; cursor: pointer; color: #fde68a;">
                        <input type="hidden" name="crear_proveedores" value="0">
                        <input type="checkbox" name="crear_proveedores" value="1" checked>
                        <span>Auto-crear proveedores nuevos</span>
                    </label>
                </div>

                <button type="submit" class="btn-primary" style="width: 100%; background: #059669; padding: 10px; font-weight: 800;">
                    <i class="fa-solid fa-folder-tree"></i> Escanear Carpeta del Servidor ({{ $pendientesServidor }} JSON)
                </button>
            </form>
        </div>
    </div>

    {{-- RESULTADO DE ANÁLISIS Y PREVISUALIZACIÓN --}}
    @if($analisis)
        @php
            $r = $analisis['resumen'];
            $opc = $analisis['opciones'];
        @endphp

        {{-- KPIs FISCALES DEL LOTE --}}
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(185px, 1fr)); gap: 12px; margin-bottom: 16px;">
            <div style="background: #fff; border: 1px solid #cbd5e1; border-left: 4px solid #2563eb; border-radius: 10px; padding: 12px 14px;">
                <div style="font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase;">JSON Leídos</div>
                <div style="font-size: 24px; font-weight: 800; color: #0f172a;">{{ $r['total_archivos'] }}</div>
                <div style="font-size: 11.5px; color: #64748b;">Fuente: {{ $modoFuente === 'carpeta' ? 'Carpeta Servidor' : 'Subida PC' }}</div>
            </div>
            <div style="background: #fff; border: 1px solid #cbd5e1; border-left: 4px solid #16a34a; border-radius: 10px; padding: 12px 14px;">
                <div style="font-size: 11px; font-weight: 700; color: #16a34a; text-transform: uppercase;">Válidos Nuevos</div>
                <div style="font-size: 24px; font-weight: 800; color: #15803d;">{{ $r['validos'] }}</div>
                <div style="font-size: 11.5px; color: #64748b;">Prov. nuevos: <strong>{{ $r['proveedores_nuevos'] }}</strong></div>
            </div>
            <div style="background: #fff; border: 1px solid #cbd5e1; border-left: 4px solid #f59e0b; border-radius: 10px; padding: 12px 14px;">
                <div style="font-size: 11px; font-weight: 700; color: #d97706; text-transform: uppercase;">Duplicados / Omitidos</div>
                <div style="font-size: 24px; font-weight: 800; color: #b45309;">{{ $r['duplicados'] + $r['omitidos_condicion'] }}</div>
                <div style="font-size: 11.5px; color: #64748b;">{{ $r['duplicados'] }} dup. · {{ $r['omitidos_condicion'] }} omit.</div>
            </div>
            <div style="background: #fff; border: 1px solid #cbd5e1; border-left: 4px solid #0284c7; border-radius: 10px; padding: 12px 14px;">
                <div style="font-size: 11px; font-weight: 700; color: #0284c7; text-transform: uppercase;">Gravado + IVA 13%</div>
                <div style="font-size: 15px; font-weight: 800; color: #0f172a; margin-top: 3px;">Grav: ${{ number_format($r['total_gravado'], 2) }}</div>
                <div style="font-size: 14px; font-weight: 800; color: #0284c7;">IVA: ${{ number_format($r['total_iva'], 2) }}</div>
            </div>
            <div style="background: #ecfdf5; border: 2px solid #16a34a; border-radius: 10px; padding: 12px 14px;">
                <div style="font-size: 11px; font-weight: 800; color: #166534; text-transform: uppercase;">Total a Cargar en CxP</div>
                <div style="font-size: 23px; font-weight: 800; color: #15803d;">${{ number_format($r['total_pagar'], 2) }}</div>
                <div style="font-size: 11.5px; color: #166534;">Errores: {{ $r['errores'] }}</div>
            </div>
        </div>

        {{-- BARRA DE CONFIRMACIÓN --}}
        <div style="background: #ecfdf5; border: 2px solid #16a34a; border-radius: 12px; padding: 14px 18px; margin-bottom: 16px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
            <div>
                <div style="font-size: 15.5px; font-weight: 800; color: #14532d;">
                    <i class="fa-solid fa-check-double"></i> Confirmar Importación de {{ $r['validos'] }} Factura(s) Electrónica(s) DTE
                </div>
                <div style="font-size: 12.5px; color: #166534;">
                    Se registrarán en <code>cxp_cuentas</code> con su UUID, N° Control, Sello MH, Gravado e IVA 13% por <strong>${{ number_format($r['total_pagar'], 2) }}</strong>.
                </div>
            </div>

            <form method="POST" action="{{ route('cxp.dte.importar.confirmar') }}"
                  onsubmit="return confirm('¿Confirma importar {{ $r['validos'] }} DTE válidos hacia Cuentas por Pagar por ${{ number_format($r['total_pagar'], 2) }}?');">
                @csrf
                <input type="hidden" name="modo" value="{{ $modoFuente }}">
                <input type="hidden" name="token" value="{{ $token }}">
                <input type="hidden" name="solo_credito" value="{{ $opc['solo_credito'] ? '1' : '0' }}">
                <input type="hidden" name="crear_proveedores" value="{{ $opc['crear_proveedores'] ? '1' : '0' }}">
                <input type="hidden" name="dias_credito_defecto" value="{{ $opc['dias_credito_defecto'] }}">
                <input type="hidden" name="categoria_gasto" value="{{ $opc['categoria_gasto'] }}">
                <button type="submit" class="btn-primary" {{ $r['validos'] <= 0 ? 'disabled' : '' }}
                        style="padding: 11px 24px; font-size: 14.5px; font-weight: 800; background: {{ $r['validos'] > 0 ? '#15803d' : '#94a3b8' }};">
                    <i class="fa-solid fa-file-import"></i> Importar {{ $r['validos'] }} DTE a CxP
                </button>
            </form>
        </div>

        {{-- TABLA PREVISUALIZACIÓN --}}
        <div class="erp-table-container" style="overflow-x: auto;">
            <table class="erp-table" style="width: 100%;">
                <thead>
                    <tr>
                        <th style="text-align: center;">Estado</th>
                        <th>Archivo / DTE</th>
                        <th>Proveedor (Emisor)</th>
                        <th>Emisión / Vence</th>
                        <th style="text-align: center;">Condición</th>
                        <th style="text-align: right;">Gravado</th>
                        <th style="text-align: right;">IVA 13%</th>
                        <th style="text-align: right;">Total Pagar</th>
                        <th>Detalle</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($analisis['filas'] as $f)
                        <tr>
                            <td style="text-align: center;">
                                @if($f['estado'] === 'VALIDO')
                                    <span style="background: #14532d; color: #4ade80; padding: 3px 8px; border-radius: 999px; font-size: 11px; font-weight: 800;">VÁLIDO</span>
                                @elseif($f['estado'] === 'DUPLICADO')
                                    <span style="background: #78350f; color: #fde68a; padding: 3px 8px; border-radius: 999px; font-size: 11px; font-weight: 800;">DUPLICADO</span>
                                @elseif($f['estado'] === 'OMITIDO')
                                    <span style="background: #334155; color: #cbd5e1; padding: 3px 8px; border-radius: 999px; font-size: 11px; font-weight: 700;">OMITIDO</span>
                                @else
                                    <span style="background: #7f1d1d; color: #fecaca; padding: 3px 8px; border-radius: 999px; font-size: 11px; font-weight: 800;">ERROR</span>
                                @endif
                            </td>
                            <td>
                                <div style="font-weight: 800; color: #38bdf8;">[{{ $f['tipo_dte'] }}] {{ $f['numero_documento'] }}</div>
                                <div style="font-size: 10.5px; color: #94a3b8;">{{ $f['dte_numero_control'] ?: $f['archivo'] }}</div>
                            </td>
                            <td>
                                <div style="font-weight: 700; color: #ffffff;">{{ $f['proveedor_nombre'] }}</div>
                                <div style="font-size: 11px; color: #cbd5e1;">
                                    {{ $f['proveedor_nit'] ? 'NIT: ' . $f['proveedor_nit'] : '' }}
                                    {{ $f['proveedor_nrc'] ? ' · NRC: ' . $f['proveedor_nrc'] : '' }}
                                    @if($f['proveedor_nuevo'])
                                        <span style="background: #1d4ed8; color: #dbeafe; padding: 1px 6px; border-radius: 4px; font-weight: 700;">NUEVO</span>
                                    @endif
                                </div>
                            </td>
                            <td style="white-space: nowrap; font-size: 12px;">
                                <div>Emi: {{ $f['fecha_emision_fmt'] }}</div>
                                <div style="color: #fbbf24;">Venc: {{ $f['fecha_venc_fmt'] }} ({{ $f['dias_credito'] }}d)</div>
                            </td>
                            <td style="text-align: center;">
                                <span style="background: {{ $f['condicion_operacion'] === 2 ? '#1e3a8a' : '#334155' }}; color: #e2e8f0; padding: 2px 8px; border-radius: 999px; font-size: 11px; font-weight: 700;">
                                    {{ $f['condicion_texto'] }}
                                </span>
                            </td>
                            <td style="text-align: right; color: #e2e8f0;">${{ number_format($f['monto_gravado'], 2) }}</td>
                            <td style="text-align: right; color: #38bdf8; font-weight: 700;">${{ number_format($f['monto_iva'], 2) }}</td>
                            <td style="text-align: right; color: #4ade80; font-weight: 800; font-size: 14px;">${{ number_format($f['total_pagar'], 2) }}</td>
                            <td style="font-size: 11.5px; color: {{ $f['estado'] === 'ERROR' ? '#f87171' : '#cbd5e1' }};">
                                {{ $f['motivo'] ?: ($f['dte_sello_recibido'] ? 'Sello MH verificado' : 'Listo para importar') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" style="text-align: center; padding: 24px; color: #94a3b8;">
                                No se encontraron archivos `.json` en la fuente seleccionada.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endif
</div>

<script>
let archivosJsonSeleccionados = [];
let archivosZipSeleccionados = [];

function procesarSeleccionLocal(fileList, origen) {
    archivosJsonSeleccionados = [];
    archivosZipSeleccionados = [];

    for (const f of Array.from(fileList || [])) {
        const lower = (f.name || '').toLowerCase();
        if (lower.endsWith('.json')) {
            archivosJsonSeleccionados.push(f);
        } else if (lower.endsWith('.zip')) {
            archivosZipSeleccionados.push(f);
        }
    }

    const lbl = document.getElementById('lblResumenSeleccionLocal');
    const tot = archivosJsonSeleccionados.length + archivosZipSeleccionados.length;
    if (tot === 0) {
        lbl.style.color = '#f87171';
        lbl.innerHTML = '<i class="fa-solid fa-triangle-exclamation"></i> No se detectaron archivos .json ni .zip en la selección.';
        return;
    }

    lbl.style.color = '#4ade80';
    lbl.innerHTML = `<i class="fa-solid fa-circle-check"></i> Listos para analizar: <strong>${archivosJsonSeleccionados.length} archivo(s) .JSON</strong>`
        + (archivosZipSeleccionados.length > 0 ? ` + <strong>${archivosZipSeleccionados.length} .ZIP</strong>` : '')
        + ` (${origen === 'carpeta' ? 'desde carpeta local' : 'selección directa'}).`;
}

document.getElementById('formSubirDteLocal')?.addEventListener('submit', async function(e) {
    if (this.dataset.empaquetado === '1') {
        return;
    }
    e.preventDefault();

    if (archivosJsonSeleccionados.length === 0 && archivosZipSeleccionados.length === 0) {
        alert('Primero seleccione una carpeta de su PC o uno o más archivos .JSON / .ZIP.');
        return;
    }

    const btn = document.getElementById('btnSubirLoteLocal');
    btn.disabled = true;
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Empaquetando ' + archivosJsonSeleccionados.length + ' archivo(s) JSON...';

    try {
        const dt = new DataTransfer();

        if (archivosJsonSeleccionados.length > 0) {
            const items = [];
            for (const f of archivosJsonSeleccionados) {
                const txt = await f.text();
                items.push({ name: f.name, content: txt });
            }
            const payload = JSON.stringify({
                __acerosal_dte_bundle__: true,
                files: items
            });
            const bundleFile = new File([payload], 'lote_dte_acerosal.json', { type: 'application/json' });
            dt.items.add(bundleFile);
        }

        for (const z of archivosZipSeleccionados) {
            dt.items.add(z);
        }

        document.getElementById('inPayloadFinal').files = dt.files;
        this.dataset.empaquetado = '1';
        this.submit();
    } catch (err) {
        btn.disabled = false;
        btn.innerHTML = '<i class="fa-solid fa-magnifying-glass"></i> Leer y Previsualizar Lote Completo';
        alert('Error al preparar el lote de archivos: ' + (err.message || err));
    }
});
</script>
@endsection
