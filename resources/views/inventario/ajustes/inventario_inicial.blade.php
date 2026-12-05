@extends('layouts.app')

@section('content')

<style>
    /* === ESTILOS DARK MODE === */
    .dark-container {
        background-color: #1a202c;
        min-height: 100vh;
        padding: 40px 20px;
        color: #e2e8f0;
        display: flex;
        justify-content: center;
        align-items: flex-start;
    }

    .card-dark {
        background-color: #2d3748;
        border: 1px solid #4a5568;
        border-radius: 12px;
        box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.5);
        width: 100%;
        max-width: 1050px; /* Un poco más ancho para la nueva columna */
    }

    .card-header-dark {
        background: linear-gradient(90deg, #2b6cb0 0%, #2c5282 100%);
        color: white;
        padding: 20px 30px;
        border-radius: 12px 12px 0 0;
        font-weight: 700;
        letter-spacing: 0.5px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        border-bottom: 1px solid #4a5568;
    }

    .label-dark {
        color: #a0aec0;
        font-size: 0.8rem;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        font-weight: 700;
        margin-bottom: 8px;
        display: block;
    }

    .input-dark, .select-dark {
        background-color: #171923 !important;
        border: 1px solid #4a5568 !important;
        color: #fff !important;
        border-radius: 6px;
        padding: 12px;
        width: 100%;
        transition: all 0.2s ease;
    }

    .input-dark:focus, .select-dark:focus {
        border-color: #63b3ed !important;
        outline: none;
        box-shadow: 0 0 0 3px rgba(99, 179, 237, 0.15) !important;
        background-color: #1a202c !important;
    }

    /* Hack Autocomplete */
    input:-webkit-autofill,
    input:-webkit-autofill:hover,
    input:-webkit-autofill:focus,
    input:-webkit-autofill:active {
        -webkit-box-shadow: 0 0 0 30px #171923 inset !important;
        -webkit-text-fill-color: white !important;
    }

    /* Tabla */
    .table-dark-custom {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0 8px;
    }

    .table-dark-custom th {
        color: #cbd5e0;
        font-size: 0.85rem;
        text-transform: uppercase;
        padding: 10px 15px;
        border-bottom: 1px solid #4a5568;
        font-weight: 600;
        opacity: 0.8;
    }

    .table-dark-custom td {
        background-color: #232936;
        padding: 8px;
        border: 1px solid #2d3748;
        vertical-align: middle;
    }

    .table-dark-custom tr td:first-child { border-radius: 6px 0 0 6px; }
    .table-dark-custom tr td:last-child { border-radius: 0 6px 6px 0; }

    /* Botones */
    .btn-action {
        border: none;
        padding: 8px 12px;
        border-radius: 6px;
        cursor: pointer;
        transition: transform 0.1s;
    }
    .btn-action:active { transform: scale(0.95); }
    .btn-delete { background-color: #fc8181; color: #742a2a; }
    .btn-delete:hover { background-color: #f56565; color: white; }

    .btn-add {
        background-color: #38a169;
        color: white;
        width: 100%;
        padding: 12px;
        margin-top: 15px;
        font-weight: bold;
        border: none;
        border-radius: 6px;
        transition: background 0.3s;
        text-transform: uppercase;
        font-size: 0.9rem;
    }
    .btn-add:hover { background-color: #2f855a; }

    .btn-save {
        background: linear-gradient(to right, #3182ce, #2b6cb0);
        color: white;
        padding: 14px 40px;
        font-size: 1rem;
        font-weight: bold;
        border: none;
        border-radius: 8px;
        box-shadow: 0 4px 6px rgba(0,0,0,0.3);
        cursor: pointer;
        letter-spacing: 1px;
    }
    .btn-save:hover { filter: brightness(1.1); transform: translateY(-1px); }

    /* Estilo para opción seleccionada */
    option { background-color: #1a202c; color: white; }
</style>

<div class="dark-container">

    <div class="card-dark">
        <div class="card-header-dark">
            <span><i class="fas fa-boxes"></i> CARGA INICIAL DE INVENTARIO</span>
            <div>
                <button type="button" class="btn btn-sm" data-toggle="modal" data-target="#modalCSV" style="background-color: #38a169; color: white; border: none; padding: 6px 12px; border-radius: 6px; margin-right: 10px; font-weight: 600;">
                    <i class="fas fa-file-excel"></i> Importar Excel / CSV
                </button>
                <small style="opacity: 0.85;">Empresa: <strong>{{ session('nombreEmpresa') ?? ('#' . session('idEmpresa')) }}</strong></small>
            </div>
        </div>

        <div class="card-body" style="padding: 25px;">
            {{-- Contenedor de Alertas JS --}}
            <div id="alerta-container"></div>

            {{-- FORMULARIO --}}
            <form id="formInicial" method="POST" action="{{ route('inventario.inicial.store') }}">
                @csrf

            {{-- BUSCADOR RÁPIDO POR CÓDIGO, DESCRIPCIÓN O MEDIDA --}}
            <div class="row mb-3">
                <div class="col-12" style="position: relative;">
                    <label class="label-dark" style="color: #63b3ed;">
                        <i class="fas fa-search"></i> Buscador Rápido (Código, Descripción o Medida mm / plg)
                    </label>
                    <input type="text"
                           id="buscadorRapidoInicial"
                           class="input-dark"
                           autocomplete="off"
                           placeholder="Escriba código (ej. 1110003), descripción o medida (ej. 130, 5/8) para seleccionar calidad y producto automáticamente...">
                    <div id="resultadosBuscadorInicial"
                         style="display:none; position:absolute; left:15px; right:15px; top:100%; z-index:1050; background:#1a202c; border:1px solid #63b3ed; border-radius:0 0 8px 8px; max-height:260px; overflow-y:auto; box-shadow:0 12px 28px rgba(0,0,0,0.5);">
                    </div>
                </div>
            </div>

            <div class="row">
                {{-- 1. FAMILIA (EL AMARRE) --}}
                <div class="col-md-3 mb-3">
                    <label class="label-dark">1. Calidad *</label>
                    <select id="id_familia" class="select-dark" onchange="cargarProductos(this.value)" required>
                        <option value="">-- Seleccione Calidad --</option>
                        @foreach($familias as $f)
                            <option value="{{ $f->id_familia }}">{{ $f->nombre }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-4 mb-3">
                    <label class="label-dark">2. Producto *</label>
                    <select id="id_producto" name="id_producto" class="select-dark" required disabled>
                        <option value="">-- Seleccione Calidad Primero --</option>
                    </select>
                    <small style="color: #63b3ed; font-size: 0.8rem; margin-top: 5px; display:block;">
                        <i class="fas fa-info-circle"></i> Factor: <span id="info-factor">0.00</span> LB/MTS
                    </small>
                </div>
                {{-- FILA 1: DATOS GENERALES --}}
                    {{-- PRODUCTO (CON MEDIDAS) --}}


                    {{-- CÓDIGO LOTE --}}
                <div class="col-md-3 mb-3">
                        <label class="label-dark">3. Código de Lote *</label>
                        <input type="text" id="codigo_lote" name="codigo_lote"
                            class="input-dark"
                            value="{{ $siguienteCodigo }}"
                            placeholder="Ej: INI-001" required>
                    </div>

                    {{-- FECHA --}}
                    <div class="col-md-2 mb-3">
                            <label class="label-dark">4. Fecha *</label>
                            <input type="date" name="fecha" class="input-dark" value="{{ date('Y-m-d') }}" required>
                     </div>

                <hr style="border-color: #4a5568; margin: 20px 0;">

                {{-- SECCIÓN DETALLE --}}
                <div class="row">
                    <div class="col-12">
                        <h5 style="color: #e2e8f0; margin-bottom: 15px;">Detalle de Piezas Físicas</h5>

                        <table class="table-dark-custom">
                            <thead>
                                <tr style="background-color: #2b6cb0; color: white;">
                                    <th width="5%" class="text-center">#</th>
                                    {{-- 🔥 COLUMNA NUEVA: CANTIDAD --}}
                                    <th width="15%" style="color:#fbbf24;">CANTIDAD</th>
                                    <th width="35%">LONGITUD (Metros)</th>
                                    <th width="35%">PESO TOTAL (Libras)</th>
                                    <th width="10%" class="text-center">ACCIÓN</th>
                                </tr>
                            </thead>
                            <tbody id="cuerpoPiezas">
                                {{-- JS inyectará filas aquí --}}
                            </tbody>
                        </table>

                        <button type="button" class="btn-add" onclick="agregarFila()">
                            <i class="fas fa-plus"></i> Agregar Nuevo Grupo (Enter)
                        </button>
                    </div>
                </div>

                {{-- BOTONERA --}}
                <div class="mt-4 text-right">
                    <a href="{{ url()->previous() }}" class="btn btn-secondary btn-lg mr-2" style="margin-right: 10px;">
                        <i class="fas fa-times-circle"></i> Cancelar
                    </a>
                    <button type="submit" class="btn btn-primary btn-lg">
                        <i class="fas fa-save"></i> Procesar Inventario
                    </button>
                </div>

            </form>
        </div>
    </div>

    {{-- MODAL IMPORTAR EXCEL / CSV --}}
    <div class="modal fade" id="modalCSV" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content" style="background-color: #2d3748; color: #e2e8f0; border: 1px solid #4a5568;">
                <div class="modal-header" style="border-bottom: 1px solid #4a5568; background: linear-gradient(90deg, #276749 0%, #2f855a 100%);">
                    <h5 class="modal-title" style="font-weight: 700;"><i class="fas fa-file-excel"></i> Carga Masiva de Inventario Inicial (Excel / CSV)</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="color: white; opacity: 0.9;">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form id="formCSV" action="{{ route('inventario.inicial.importar_csv') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="modal-body">
                        <div style="background-color: #1a365d; border: 1px solid #2b6cb0; border-radius: 6px; padding: 10px 14px; margin-bottom: 14px; font-size: 0.9rem;">
                            <i class="fas fa-building"></i> Empresa activa donde se cargará el inventario:
                            <strong style="color: #63b3ed; margin-left: 4px;">{{ session('nombreEmpresa') ?? ('Empresa #' . session('idEmpresa')) }}</strong>
                        </div>

                        <p style="font-size: 0.88rem; color: #cbd5e0; margin-bottom: 8px;">
                            Sube tu archivo <strong>Excel (.xlsx)</strong> o <strong>CSV (.csv)</strong>. El sistema detecta automáticamente las columnas por encabezado y agrupa las barras en <strong>1 lote por producto</strong> (usando el <code>peso_lb_mts</code> guardado en la BD):
                        </p>
                        <ul style="font-size: 0.84rem; color: #cbd5e0; background-color: #1a202c; padding: 12px 15px 12px 32px; border-radius: 6px; margin-bottom: 14px;">
                            <li><strong>Código</strong> (o <code>codigo</code>) — debe existir en <code>productos</code> de esta empresa</li>
                            <li><strong>Longitud (mts)</strong> (o <code>longitud</code>) — metros por barra</li>
                            <li><strong>Cantidad (barras)</strong> (o <code>cantidad</code>) — número de piezas físicas a crear</li>
                        </ul>

                        <div class="row">
                            <div class="col-md-8 form-group">
                                <label class="label-dark">Seleccionar Archivo (.xlsx o .csv) *</label>
                                <input type="file" name="archivo_csv" id="inputArchivoMasivo" class="input-dark" accept=".xlsx,.csv" required>
                            </div>
                            <div class="col-md-4 form-group">
                                <label class="label-dark">Fecha de Ingreso *</label>
                                <input type="date" name="fecha" class="input-dark" value="{{ date('Y-m-d') }}" required>
                            </div>
                        </div>

                        <div id="grupoHojaExcel" class="form-group mt-2" style="display: none;">
                            <label class="label-dark">Hoja de Excel a Importar *</label>
                            <select name="hoja" id="selectHojaExcel" class="select-dark"></select>
                            <small style="color: #68d391; font-size: 0.8rem; display: block; margin-top: 4px;">
                                <i class="fas fa-check-circle"></i> Verifica que la hoja seleccionada corresponda a la empresa activa.
                            </small>
                        </div>

                        <div id="estadoCargaMasiva" style="display: none; background-color: #1a202c; border: 1px solid #4a5568; border-radius: 6px; padding: 12px; margin-top: 12px; text-align: center;">
                            <i class="fas fa-spinner fa-spin" style="color: #63b3ed; font-size: 1.2rem;"></i>
                            <span style="margin-left: 8px; color: #e2e8f0; font-weight: 600;">Procesando lotes, piezas y actualizando stock... Por favor espere.</span>
                        </div>
                    </div>
                    <div class="modal-footer" style="border-top: 1px solid #4a5568;">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal" id="btnCancelarCSV">Cancelar</button>
                        <button type="submit" class="btn btn-success" id="btnProcesarCSV" style="background-color: #38a169; border-color: #38a169; font-weight: 600;">
                            <i class="fas fa-upload"></i> Iniciar Carga Masiva
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- MODAL RESULTADO DE IMPORTACIÓN (CONFIRMACIÓN FINAL + OMITIDAS) --}}
    <div class="modal fade" id="modalResultadoImportacion" tabindex="-1" role="dialog" data-backdrop="static" data-keyboard="false" aria-hidden="true">
        <div class="modal-dialog modal-xl" role="document">
            <div class="modal-content" style="background-color: #2d3748; color: #e2e8f0; border: 1px solid #4a5568;">
                <div class="modal-header" id="resHeader" style="border-bottom: 1px solid #4a5568; background: linear-gradient(90deg, #276749 0%, #2f855a 100%);">
                    <h5 class="modal-title" id="resTitulo" style="font-weight: 700;">
                        <i class="fas fa-check-circle"></i> ¡Proceso de Carga Inicial Terminado!
                    </h5>
                </div>
                <div class="modal-body">
                    <p id="resMensaje" style="font-size: 1rem; margin-bottom: 15px;"></p>

                    <div id="resTarjetas" class="row mb-3" style="display: none;">
                        <div class="col-md-2 col-6 mb-2">
                            <div style="background: #1a202c; border-radius: 8px; padding: 12px; text-align: center; border: 1px solid #4a5568;">
                                <div style="font-size: 0.72rem; color: #a0aec0; text-transform: uppercase;">Lotes Creados</div>
                                <div id="resLotes" style="font-size: 1.4rem; font-weight: 700; color: #63b3ed;">0</div>
                            </div>
                        </div>
                        <div class="col-md-2 col-6 mb-2">
                            <div style="background: #1a202c; border-radius: 8px; padding: 12px; text-align: center; border: 1px solid #4a5568;">
                                <div style="font-size: 0.72rem; color: #a0aec0; text-transform: uppercase;">Piezas Creadas</div>
                                <div id="resPiezas" style="font-size: 1.4rem; font-weight: 700; color: #68d391;">0</div>
                            </div>
                        </div>
                        <div class="col-md-2 col-6 mb-2">
                            <div style="background: #1a202c; border-radius: 8px; padding: 12px; text-align: center; border: 1px solid #4a5568;">
                                <div style="font-size: 0.72rem; color: #a0aec0; text-transform: uppercase;">Productos Act.</div>
                                <div id="resProductos" style="font-size: 1.4rem; font-weight: 700; color: #90cdf4;">0</div>
                            </div>
                        </div>
                        <div class="col-md-2 col-6 mb-2">
                            <div style="background: #1a202c; border-radius: 8px; padding: 12px; text-align: center; border: 1px solid #4a5568;">
                                <div style="font-size: 0.72rem; color: #a0aec0; text-transform: uppercase;">Total Metros</div>
                                <div id="resMetros" style="font-size: 1.2rem; font-weight: 700; color: #e2e8f0;">0</div>
                            </div>
                        </div>
                        <div class="col-md-2 col-6 mb-2">
                            <div style="background: #1a202c; border-radius: 8px; padding: 12px; text-align: center; border: 1px solid #4a5568;">
                                <div style="font-size: 0.72rem; color: #a0aec0; text-transform: uppercase;">Total Libras</div>
                                <div id="resLibras" style="font-size: 1.2rem; font-weight: 700; color: #e2e8f0;">0</div>
                            </div>
                        </div>
                        <div class="col-md-2 col-6 mb-2">
                            <div style="background: #1a202c; border-radius: 8px; padding: 12px; text-align: center; border: 1px solid #4a5568;">
                                <div style="font-size: 0.72rem; color: #a0aec0; text-transform: uppercase;">Filas Omitidas</div>
                                <div id="resOmitidasCount" style="font-size: 1.4rem; font-weight: 700; color: #f6ad55;">0</div>
                            </div>
                        </div>
                    </div>

                    <div id="resOmitidasSeccion" style="display: none;">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                            <h6 style="color: #fbd38d; margin: 0; font-weight: 700;">
                                <i class="fas fa-exclamation-triangle"></i> Detalle de Filas Omitidas (<span id="resOmitidasTituloCount">0</span>)
                            </h6>
                            <button type="button" class="btn btn-sm" id="btnDescargarOmitidas" style="background-color: #d69e2e; color: #1a202c; font-weight: 700; border: none; padding: 4px 10px; border-radius: 5px;">
                                <i class="fas fa-download"></i> Descargar Omitidas (CSV)
                            </button>
                        </div>
                        <div style="max-height: 280px; overflow-y: auto; border: 1px solid #4a5568; border-radius: 6px;">
                            <table class="table table-sm table-dark mb-0" style="font-size: 0.82rem;">
                                <thead style="position: sticky; top: 0; background-color: #1a202c;">
                                    <tr>
                                        <th>Fila</th>
                                        <th>Código</th>
                                        <th>Longitud</th>
                                        <th>Cantidad</th>
                                        <th>Motivo</th>
                                    </tr>
                                </thead>
                                <tbody id="resOmitidasBody"></tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="modal-footer" style="border-top: 1px solid #4a5568;">
                    <button type="button" class="btn btn-primary" id="btnCerrarResultado" style="font-weight: 600;">
                        <i class="fas fa-check"></i> Aceptar y Actualizar
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- JAVASCRIPT MAGISTRAL --}}
<script>
let contadorFilas = 0;
let relacionActual = 0;

document.addEventListener('DOMContentLoaded', function() {
    agregarFila(); // Iniciar con una fila

    // Evento cambio de producto
    const selectProducto = document.getElementById('id_producto');
    selectProducto.addEventListener('change', function() {
        const selectedOption = this.options[this.selectedIndex];
        relacionActual = parseFloat(selectedOption.getAttribute('data-relacion')) || 0;

        // Actualizar etiqueta visual
        document.getElementById('info-factor').textContent = relacionActual.toFixed(4);

        // Recalcular todo si ya había datos
        recalcularTodaLaTabla();
    });

    // Buscador rápido por código, descripción o medida
    const inputBuscar = document.getElementById('buscadorRapidoInicial');
    const listaResultados = document.getElementById('resultadosBuscadorInicial');
    let timerBuscar = null;

    if (inputBuscar && listaResultados) {
        inputBuscar.addEventListener('input', function() {
            const q = this.value.trim();
            clearTimeout(timerBuscar);
            if (q.length < 1) {
                listaResultados.style.display = 'none';
                listaResultados.innerHTML = '';
                return;
            }
            timerBuscar = setTimeout(() => {
                fetch(`{{ route('inventario.inicial.buscar_productos') }}?q=${encodeURIComponent(q)}`)
                    .then(r => r.json())
                    .then(items => {
                        if (!items.length) {
                            listaResultados.innerHTML = '<div style="padding:10px 14px; color:#94a3b8; font-size:13px;">Sin coincidencias.</div>';
                            listaResultados.style.display = 'block';
                            return;
                        }
                        listaResultados.innerHTML = items.map(p => {
                            const med = [p.milimetros ? `${p.milimetros} mm` : '', p.pulgadas ? `${p.pulgadas}"` : ''].filter(Boolean).join(' / ');
                            return `<div class="item-busq-ini"
                                         data-familia="${p.id_familia}"
                                         data-producto="${p.id_producto}"
                                         data-factor="${parseFloat(p.peso_lb_mts || 0)}"
                                         data-texto="${(p.codigo || '')} - ${(p.descripcion || '').replace(/"/g, '&quot;')}"
                                         style="padding:9px 14px; border-bottom:1px solid #2d3748; cursor:pointer; display:flex; justify-content:space-between; align-items:center; gap:10px;"
                                         onmouseover="this.style.background='#2b6cb0'"
                                         onmouseout="this.style.background='transparent'">
                                        <div>
                                            <strong style="color:#fbbf24;">${p.codigo || '-'}</strong>
                                            <span style="color:#f8fafc; margin-left:6px;">${p.descripcion}</span>
                                            ${med ? `<span style="color:#93c5fd; font-size:12px; margin-left:6px;">(${med})</span>` : ''}
                                        </div>
                                        <span style="color:#94a3b8; font-size:11px; white-space:nowrap;">${p.familia_nombre || ''}</span>
                                    </div>`;
                        }).join('');
                        listaResultados.style.display = 'block';

                        listaResultados.querySelectorAll('.item-busq-ini').forEach(el => {
                            el.addEventListener('click', function() {
                                const idFam = this.dataset.familia;
                                const idProd = this.dataset.producto;
                                const factor = parseFloat(this.dataset.factor) || 0;
                                inputBuscar.value = this.dataset.texto;
                                listaResultados.style.display = 'none';

                                const selFam = document.getElementById('id_familia');
                                if (selFam) selFam.value = idFam;

                                if (typeof cargarProductos === 'function') {
                                    cargarProductos(idFam);
                                    // Esperar a que carguen las opciones y seleccionar el producto exacto
                                    let intentos = 0;
                                    const iv = setInterval(() => {
                                        intentos++;
                                        const selP = document.getElementById('id_producto');
                                        if (selP && !selP.disabled && selP.querySelector(`option[value="${idProd}"]`)) {
                                            selP.value = idProd;
                                            selP.dispatchEvent(new Event('change'));
                                            if (relacionActual <= 0 && factor > 0) {
                                                relacionActual = factor;
                                                document.getElementById('info-factor').textContent = relacionActual.toFixed(4);
                                                recalcularTodaLaTabla();
                                            }
                                            clearInterval(iv);
                                        } else if (intentos > 30) {
                                            clearInterval(iv);
                                        }
                                    }, 120);
                                }
                            });
                        });
                    })
                    .catch(() => { listaResultados.style.display = 'none'; });
            }, 220);
        });

        document.addEventListener('click', function(e) {
            if (!inputBuscar.contains(e.target) && !listaResultados.contains(e.target)) {
                listaResultados.style.display = 'none';
            }
        });
    }
});

function agregarFila() {
    contadorFilas++;
    // Nota: Quitamos los 'name' de los inputs para que NO se envíen automáticamente.
    // Nosotros construiremos los datos manualmente en el submit (Explosión).
    const html = `
        <tr id="fila_${contadorFilas}">
            <td class="text-center" style="font-weight:bold; color: #63b3ed;">${contadorFilas}</td>

            <td>
                <input type="number"
                       class="input-dark input-cantidad"
                       value="1" min="1" step="1"
                       oninput="calcularPeso(this)"
                       style="text-align: center; color: #fbbf24; font-weight: bold;">
            </td>

            <td>
                <input type="number" step="0.0001" min="0"
                       class="input-dark input-metros"
                       oninput="calcularPeso(this)"
                       placeholder="0.0000" style="text-align: right;">
            </td>

            <td>
                <input type="text"
                       class="input-dark input-libras-visual"
                       readonly
                       placeholder="0.00"
                       style="background-color: #2d3748; cursor: not-allowed; text-align: right;">
            </td>

            <td class="text-center">
                <button type="button" class="btn-action btn-delete" onclick="eliminarFila(${contadorFilas})">
                    <i class="fas fa-trash"></i>
                </button>
            </td>
        </tr>
    `;
    document.getElementById('cuerpoPiezas').insertAdjacentHTML('beforeend', html);

    // Auto-focus al input de metros (más cómodo)
    const nuevasFilas = document.querySelectorAll('.input-metros');
    if(nuevasFilas.length > 0) nuevasFilas[nuevasFilas.length - 1].focus();
}

function calcularPeso(elemento) {
    const fila = elemento.closest('tr');

    const inputCant = fila.querySelector('.input-cantidad');
    const inputMetros = fila.querySelector('.input-metros');
    const inputLibrasVisual = fila.querySelector('.input-libras-visual');

    const cantidad = parseInt(inputCant.value) || 1;
    const metros = parseFloat(inputMetros.value) || 0;

    // Cálculo visual: (Metros * Factor * Cantidad)
    // Para que el usuario sepa cuánto pesa TODO el grupo que está metiendo
    if (relacionActual > 0) {
        const pesoUnitario = metros * relacionActual;
        const pesoTotalGrupo = pesoUnitario * cantidad;

        inputLibrasVisual.value = pesoTotalGrupo.toFixed(2);
    } else {
        inputLibrasVisual.value = '';
    }
}

function recalcularTodaLaTabla() {
    document.querySelectorAll('.input-metros').forEach(input => {
        calcularPeso(input);
    });
}

function eliminarFila(id) {
    const cuerpo = document.getElementById('cuerpoPiezas');
    if (cuerpo.querySelectorAll('tr').length > 1) {
        document.getElementById('fila_' + id).remove();
        reindexar();
    } else {
        mostrarAlerta('error', 'Debe haber al menos una línea.');
    }
}

function reindexar() {
    let filas = document.querySelectorAll('#cuerpoPiezas tr');
    let i = 1;
    filas.forEach(fila => {
        fila.querySelector('td').textContent = i;
        i++;
    });
    contadorFilas = i - 1;
}

// Navegación con Enter
document.addEventListener('keydown', function(e) {
    if (e.key === 'Enter') {
        const activo = document.activeElement;
        if (activo.classList.contains('input-metros') || activo.classList.contains('input-cantidad')) {
            e.preventDefault();
            agregarFila();
        }
    }
});

// === 🎩 MAGIA: EL SUBMIT CON EXPLOSIÓN DE DATOS ===
document.getElementById('formInicial').addEventListener('submit', function(e) {
    e.preventDefault(); // Detenemos el envío normal

    // Validaciones básicas
    const prod = document.getElementById('id_producto').value;
    if(!prod) { mostrarAlerta('error', 'Seleccione un producto'); return; }

    if (!relacionActual || relacionActual <= 0) {
        const msgPeso = 'Este producto no tiene configurado su Peso (LB/MTS). Configúrelo primero en el catálogo de Productos antes de ingresar inventario.';
        mostrarAlerta('error', msgPeso);
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: 'warning',
                title: 'Producto sin Peso configurado',
                text: msgPeso,
                background: '#1f2937',
                color: '#f3f4f6'
            });
        }
        return;
    }

    const boton = this.querySelector('button[type="submit"]');
    boton.disabled = true;
    boton.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Procesando...';

    // 1. Creamos un FormData MANUAL
    const formData = new FormData();

    // 2. Agregamos los campos fijos (Header)
    formData.append('_token', document.querySelector('input[name="_token"]').value);
    formData.append('id_producto', prod);
    formData.append('codigo_lote', document.getElementById('codigo_lote').value);
    formData.append('fecha', document.querySelector('input[name="fecha"]').value);

    // 3. LA EXPLOSIÓN: Recorremos las filas visuales
    const filas = document.querySelectorAll('#cuerpoPiezas tr');
    let contadorReal = 0;

    filas.forEach(fila => {
        const qty = parseInt(fila.querySelector('.input-cantidad').value) || 1;
        const mts = parseFloat(fila.querySelector('.input-metros').value) || 0;

        if (mts > 0) {
            // Calculamos peso UNITARIO (Para la base de datos)
            // Ojo: Enviamos el peso de 1 sola pieza, no del grupo entero.
            const pesoUnitario = (mts * relacionActual).toFixed(4);

            // Bucle mágico: Agregamos N veces los datos al FormData
            for (let i = 0; i < qty; i++) {
                formData.append('metros[]', mts);
                formData.append('libras[]', pesoUnitario);
                contadorReal++;
            }
        }
    });

    if (contadorReal === 0) {
        mostrarAlerta('error', 'Ingrese al menos una cantidad válida.');
        boton.disabled = false;
        boton.innerHTML = '<i class="fas fa-save"></i> Procesar Inventario';
        return;
    }

    // 4. Enviamos el FormData manual (Que ahora tiene 50 filas si pusiste 50)
    fetch(this.action, {
        method: 'POST',
        body: formData,
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(res => res.json())
    .then(data => {
        if(data.status === 'success') {
            const loteTxt = document.getElementById('codigo_lote').value;
            const msgExito = `Se guardó correctamente el lote ${loteTxt} con ${contadorReal} pieza(s).`;
            mostrarAlerta('success', msgExito);

            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'success',
                    title: '¡Proceso Terminado!',
                    text: msgExito,
                    confirmButtonText: 'Aceptar',
                    confirmButtonColor: '#38a169',
                    background: '#1f2937',
                    color: '#f3f4f6'
                }).then(() => {
                    window.location.reload();
                });
            } else {
                alert('¡Proceso Terminado! ' + msgExito);
                window.location.reload();
            }
        } else {
            const msgErr = data.message || 'Error desconocido';
            mostrarAlerta('error', msgErr);
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'error',
                    title: 'Error al guardar',
                    text: msgErr,
                    background: '#1f2937',
                    color: '#f3f4f6'
                });
            }
            boton.disabled = false;
            boton.innerHTML = '<i class="fas fa-save"></i> Procesar Inventario';
        }
    })
    .catch(err => {
        console.error(err);
        mostrarAlerta('error', 'Error de conexión');
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: 'error',
                title: 'Error de conexión',
                text: 'No se pudo comunicar con el servidor.',
                background: '#1f2937',
                color: '#f3f4f6'
            });
        }
        boton.disabled = false;
        boton.innerHTML = '<i class="fas fa-save"></i> Procesar Inventario';
    });
});

let alertaTimeoutId = null;
function mostrarAlerta(tipo, msj, fijo = false) {
    const color = tipo === 'success' ? '#48bb78' : '#f56565';
    const html = `
        <div style="background-color: ${color}; color: white; padding: 15px; border-radius: 8px; margin-bottom: 20px; box-shadow: 0 4px 6px rgba(0,0,0,0.2);">
            <strong>${tipo === 'success' ? 'ÉXITO' : 'ERROR'}:</strong> ${msj}
        </div>
    `;
    const container = document.getElementById('alerta-container');
    container.innerHTML = html;
    window.scrollTo({ top: 0, behavior: 'smooth' });
    if (alertaTimeoutId) {
        clearTimeout(alertaTimeoutId);
        alertaTimeoutId = null;
    }
    if (!fijo) {
        alertaTimeoutId = setTimeout(() => { container.innerHTML = ''; }, 5000);
    }
}

let ultimasOmitidas = [];
let recargarAlCerrarResultado = false;

// Detectar hojas al seleccionar archivo Excel (.xlsx)
document.getElementById('inputArchivoMasivo').addEventListener('change', function() {
    const archivo = this.files[0];
    const grupoHoja = document.getElementById('grupoHojaExcel');
    const selectHoja = document.getElementById('selectHojaExcel');

    if (!archivo || !archivo.name.toLowerCase().endsWith('.xlsx')) {
        grupoHoja.style.display = 'none';
        selectHoja.innerHTML = '';
        return;
    }

    const fd = new FormData();
    fd.append('_token', document.querySelector('#formCSV input[name="_token"]').value);
    fd.append('archivo_csv', archivo);

    selectHoja.innerHTML = '<option value="0">Leyendo hojas del Excel...</option>';
    grupoHoja.style.display = 'block';

    fetch("{{ route('inventario.inicial.leer_hojas') }}", {
        method: 'POST',
        body: fd,
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(res => res.json())
    .then(data => {
        if (data.status === 'success' && data.hojas && data.hojas.length > 0) {
            selectHoja.innerHTML = '';
            data.hojas.forEach(h => {
                const opt = document.createElement('option');
                opt.value = h.index;
                opt.textContent = h.name;
                if (h.index === data.hoja_sugerida) opt.selected = true;
                selectHoja.appendChild(opt);
            });
        } else {
            grupoHoja.style.display = 'none';
        }
    })
    .catch(() => {
        grupoHoja.style.display = 'none';
    });
});

// Manejo del formulario de carga masiva (Excel / CSV)
document.getElementById('formCSV').addEventListener('submit', function(e) {
    e.preventDefault();
    const btn = document.getElementById('btnProcesarCSV');
    const btnCancelar = document.getElementById('btnCancelarCSV');
    const estadoCarga = document.getElementById('estadoCargaMasiva');

    btn.disabled = true;
    btnCancelar.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Procesando...';
    estadoCarga.style.display = 'block';

    const formData = new FormData(this);

    fetch(this.action, {
        method: 'POST',
        body: formData,
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(async res => {
        const data = await res.json();
        return { ok: res.ok, data };
    })
    .then(({ ok, data }) => {
        $('#modalCSV').modal('hide');
        btn.disabled = false;
        btnCancelar.disabled = false;
        btn.innerHTML = '<i class="fas fa-upload"></i> Iniciar Carga Masiva';
        estadoCarga.style.display = 'none';

        mostrarResultadoImportacion(data.status === 'success', data);
    })
    .catch(err => {
        console.error(err);
        $('#modalCSV').modal('hide');
        btn.disabled = false;
        btnCancelar.disabled = false;
        btn.innerHTML = '<i class="fas fa-upload"></i> Iniciar Carga Masiva';
        estadoCarga.style.display = 'none';
        mostrarAlerta('error', 'Error de conexión al subir o procesar el archivo.');
    });
});

function escapeHtml(str) {
    if (str === null || str === undefined) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

function mostrarResultadoImportacion(exito, data) {
    const header = document.getElementById('resHeader');
    const titulo = document.getElementById('resTitulo');
    const mensaje = document.getElementById('resMensaje');
    const tarjetas = document.getElementById('resTarjetas');
    const omitidasSeccion = document.getElementById('resOmitidasSeccion');
    const omitidasBody = document.getElementById('resOmitidasBody');
    const btnCerrar = document.getElementById('btnCerrarResultado');

    ultimasOmitidas = Array.isArray(data.omitidas) ? data.omitidas : [];
    recargarAlCerrarResultado = exito;

    if (exito && data.resumen) {
        header.style.background = 'linear-gradient(90deg, #276749 0%, #2f855a 100%)';
        titulo.innerHTML = '<i class="fas fa-check-circle"></i> ¡Proceso de Carga Inicial Terminado!';
        mensaje.innerHTML = `La carga masiva en <strong>${escapeHtml(data.resumen.empresa)}</strong> ha finalizado correctamente.`;
        tarjetas.style.display = 'flex';
        document.getElementById('resLotes').textContent = data.resumen.lotes_creados.toLocaleString();
        document.getElementById('resPiezas').textContent = data.resumen.piezas_creadas.toLocaleString();
        document.getElementById('resProductos').textContent = data.resumen.productos_actualizados.toLocaleString();
        document.getElementById('resMetros').textContent = Number(data.resumen.total_metros).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        document.getElementById('resLibras').textContent = Number(data.resumen.total_libras).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        document.getElementById('resOmitidasCount').textContent = data.resumen.filas_omitidas.toLocaleString();
        btnCerrar.innerHTML = '<i class="fas fa-check"></i> Aceptar y Actualizar';
    } else {
        header.style.background = 'linear-gradient(90deg, #9b2c2c 0%, #c53030 100%)';
        titulo.innerHTML = '<i class="fas fa-times-circle"></i> No se completó la carga';
        mensaje.textContent = data.message || 'Ocurrió un error al procesar el archivo.';
        tarjetas.style.display = 'none';
        btnCerrar.innerHTML = '<i class="fas fa-times"></i> Cerrar';
    }

    if (ultimasOmitidas.length > 0) {
        omitidasSeccion.style.display = 'block';
        document.getElementById('resOmitidasTituloCount').textContent = ultimasOmitidas.length;
        omitidasBody.innerHTML = ultimasOmitidas.map(o => `
            <tr>
                <td>${escapeHtml(o.fila)}</td>
                <td><code>${escapeHtml(o.codigo)}</code></td>
                <td>${escapeHtml(o.longitud)}</td>
                <td>${escapeHtml(o.cantidad)}</td>
                <td style="color: #fbd38d;">${escapeHtml(o.motivo)}</td>
            </tr>
        `).join('');
    } else {
        omitidasSeccion.style.display = 'none';
        omitidasBody.innerHTML = '';
    }

    if (typeof $ !== 'undefined' && typeof $.fn.modal === 'function') {
        $('#modalResultadoImportacion').modal('show');
    } else if (typeof Swal !== 'undefined') {
        const textoResumen = exito && data.resumen
            ? `Empresa: ${data.resumen.empresa} | Lotes: ${data.resumen.lotes_creados} | Piezas: ${data.resumen.piezas_creadas} | Omitidas: ${data.resumen.filas_omitidas}`
            : (data.message || 'Ocurrió un error al procesar el archivo.');
        Swal.fire({
            icon: exito ? 'success' : 'error',
            title: exito ? '¡Proceso de Carga Inicial Terminado!' : 'No se completó la carga',
            text: textoResumen,
            confirmButtonText: 'Aceptar',
            background: '#1f2937',
            color: '#f3f4f6'
        }).then(() => {
            if (exito) window.location.reload();
        });
    } else {
        alert(exito ? '¡Proceso de Carga Inicial Terminado!' : (data.message || 'Error al procesar'));
        if (exito) window.location.reload();
    }
}

document.getElementById('btnCerrarResultado').addEventListener('click', function() {
    $('#modalResultadoImportacion').modal('hide');
    if (recargarAlCerrarResultado) {
        window.location.reload();
    }
});

document.getElementById('btnDescargarOmitidas').addEventListener('click', function() {
    if (!ultimasOmitidas.length) return;
    const filas = [['Fila', 'Codigo', 'Longitud', 'Cantidad', 'Motivo']];
    ultimasOmitidas.forEach(o => {
        filas.push([o.fila, o.codigo, o.longitud ?? '', o.cantidad ?? '', o.motivo]);
    });
    const csv = '\uFEFF' + filas.map(r => r.map(v => `"${String(v).replace(/"/g, '""')}"`).join(',')).join('\r\n');
    const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = 'filas_omitidas_inventario_inicial.csv';
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    URL.revokeObjectURL(url);
});

// --- NUEVA FUNCIÓN: CARGAR PRODUCTOS EN CASCADA ---
/**
 * Función magistral para cargar productos por familia
 * Replicando la lógica de medidas (mm / plg) de Acerosal
 */
function cargarProductos(idFamilia) {
    const selectProd = document.getElementById('id_producto');
    const factorTxt = document.getElementById('info-factor');

    if (!idFamilia) {
        selectProd.innerHTML = '<option value="">-- Seleccione Calidad Primero --</option>';
        selectProd.disabled = true;
        return;
    }

    selectProd.innerHTML = '<option value="">Cargando material...</option>';
    selectProd.disabled = true;

    // 🔮 RUTA CONFIRMADA POR TU TERMINAL
    fetch("{{ url('inventario/ajustes/inventario/inicial/productos') }}/" + idFamilia)
        .then(response => {
            if (!response.ok) throw new Error('Error ' + response.status);
            return response.json();
        })
        .then(productos => {
            // Limpiamos el selector
            selectProd.innerHTML = '<option value="">-- Seleccione Producto --</option>';

            productos.forEach(p => {
                // 🛠️ LÓGICA DE MEDIDAS (mm y plg)
                const mm = parseFloat(p.milimetros ?? 0);
                const plg = p.pulgadas;
                let txtMedidas = "";

                if (mm > 0 || (plg && plg !== '-' && plg !== '')) {
                    const tMM = mm > 0 ? `${mm} mm` : '';
                    const tPLG = (plg && plg !== '-' && plg !== '') ? `${plg} plg` : '';
                    const sep = (tMM && tPLG) ? ' / ' : '';
                    txtMedidas = ` (${tMM}${sep}${tPLG})`;
                }

                // Creamos la opción físicamente
                const option = document.createElement('option');
                option.value = p.id_producto;
                // Importante: Guardamos el factor de peso para que tu tabla calcule bien
                option.setAttribute('data-relacion', p.peso_lb_mts);
                option.setAttribute('data-codigo', p.codigo);
                option.textContent = `${p.descripcion}${txtMedidas} (Cod: ${p.codigo})`;

                selectProd.appendChild(option);
            });

            selectProd.disabled = false;
        })
        .catch(error => {
            console.error('Error en el amarre:', error);
            // Si sale 404 aquí, revisá que no falte un prefijo en web.php
            alert("No se pudieron cargar los productos. Revisá la consola.");
        });
}
// Actualizamos tu listener original para que funcione con el nuevo select dinámico
document.addEventListener('DOMContentLoaded', function() {
    if (document.querySelectorAll('#cuerpoPiezas tr').length === 0) {
        agregarFila();
    }

    const selectProducto = document.getElementById('id_producto');
    const btnGuardar = document.querySelector('#formInicial button[type="submit"]');
    selectProducto.addEventListener('change', function() {
        const selectedOption = this.options[this.selectedIndex];
        // Validamos que exista la opción seleccionada (evita errores al limpiar el select)
        if (selectedOption && selectedOption.value) {
            relacionActual = parseFloat(selectedOption.getAttribute('data-relacion')) || 0;
            document.getElementById('info-factor').textContent = relacionActual.toFixed(4);
            recalcularTodaLaTabla();

            if (relacionActual <= 0) {
                mostrarAlerta('error', 'Este producto no tiene Peso (LB/MTS) configurado. Debe asignarle peso en el catálogo de Productos para poder cargar inventario.', true);
                if (btnGuardar) btnGuardar.disabled = true;
            } else {
                if (alertaTimeoutId) {
                    clearTimeout(alertaTimeoutId);
                    alertaTimeoutId = null;
                }
                document.getElementById('alerta-container').innerHTML = '';
                if (btnGuardar) btnGuardar.disabled = false;
            }
        } else {
            relacionActual = 0;
            document.getElementById('info-factor').textContent = '0.0000';
            if (btnGuardar) btnGuardar.disabled = false;
        }
    });
});

</script>

@endsection
