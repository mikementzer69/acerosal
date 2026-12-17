@extends('layouts.app')

<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

@section('content')

<style>
/* Ajuste de Select2 para el tema oscuro */
.select2-container--default .select2-selection--single {
    background-color: #1f2a3a !important;
    border: 1px solid #4a5568 !important;
    height: 38px !important;
    color: white !important;
    border-radius: 4px;
}
.select2-container--default .select2-selection--single .select2-selection__rendered {
    color: white !important;
    line-height: 36px !important;
}
.select2-container--default .select2-selection--single .select2-selection__arrow {
    height: 36px !important;
}
.select2-dropdown {
    background-color: #1f2a3a !important;
    border: 1px solid #4a5568 !important;
    color: white !important;
}
.select2-search__field {
    background-color: #2d3a4f !important;
    color: white !important;
    border: 1px solid #4a5568 !important;
}
.select2-results__option--highlighted[aria-selected] {
    background-color: #3b82f6 !important;
    color: white !important;
}
.select2-container--default .select2-results__option {
    color: #ffffff !important;
    background-color: #1f2a3a !important;
}
.select2-container--default .select2-results__option--selected {
    background-color: #2563eb !important;
    color: #ffffff !important;
}

/* Badges de inventario en Select2 de Productos */
.prod-opt-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    width: 100%;
}
.prod-opt-text {
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}
.prod-opt-sin-stock {
    color: #94a3b8;
}
.badge-sin-stock {
    background-color: #dc2626;
    color: #ffffff;
    font-size: 10px;
    font-weight: 700;
    padding: 2px 8px;
    border-radius: 999px;
    letter-spacing: 0.4px;
    white-space: nowrap;
    flex-shrink: 0;
}
.badge-con-stock {
    background-color: #14532d;
    color: #86efac;
    border: 1px solid #22c55e;
    font-size: 10px;
    font-weight: 600;
    padding: 1px 8px;
    border-radius: 999px;
    white-space: nowrap;
    flex-shrink: 0;
}

/* Placeholders legibles */
::placeholder {
    color: #94a3b8 !important;
    opacity: 1 !important;
}

/* Tabla detalle despacho */
#tablaDetalle {
    background: #1f2a3a;
    border-collapse: collapse;
    border-radius: 8px;
    overflow: hidden;
}

/* Encabezado tabla */
#tablaDetalle thead th {
    background: #2d3a4f;
    color: #ffffff;
    padding: 10px;
    font-weight: 600;
}

/* Filas */
#tablaDetalle tbody tr {
    background: #223047;
    transition: background 0.15s ease;
}

/* Hover */
#tablaDetalle tbody tr:hover {
    background: #2f4363;
}

/* Celdas */
#tablaDetalle td {
    color: #e8edf5;
    padding: 8px 10px;
    font-size: 14px;
}

/* Botón quitar */
#tablaDetalle button {
    background: #3b82f6;
    border: none;
    padding: 4px 10px;
    border-radius: 6px;
    color: white;
    font-size: 13px;
}
</style>

{{-- CONTENEDOR PARA ALERTAS JAVASCRIPT --}}
<div id="alerta-js-container"></div>

<div class="form-container">

    {{-- Bloque de Alertas --}}
    @if($errors->any())
        <div style="background-color: #fff3cd; color: #856404; padding: 15px; border-radius: 8px; margin-bottom: 20px; border: 1px solid #ffeeba;">
            <ul>
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if(session('error'))
        <div class="alert-auto-close" style="background-color: #f8d7da; color: #721c24; padding: 15px; border-radius: 8px; margin-bottom: 20px; border: 1px solid #f5c6cb; font-weight: bold; cursor: pointer;">
            ⚠️ Error: {{ session('error') }}
        </div>
    @endif

    @if(session('success'))
        <div class="alert-auto-close" style="background-color: #d4edda; color: #155724; padding: 15px; border-radius: 8px; margin-bottom: 20px; border: 1px solid #c3e6cb; cursor: pointer;">
            ✅ {{ session('success') }}
        </div>
    @endif

    <h2>Nueva Orden de Despacho</h2>

    <form id="formDespacho" method="POST" action="{{ route('inventario.despacho.store') }}">
    @csrf

    <h4>Encabezado</h4>

    <div style="display:flex; gap:12px;">
        <div class="form-group" style="flex:1;">
            <label>Número de orden</label>
            <input type="text" name="numero_orden" value="{{ $numeroOrden }}" readonly>
        </div>

        <div class="form-group" style="flex:1;">
            <label>Fecha</label>
            <input type="date" name="fecha" value="{{ date('Y-m-d') }}">
        </div>
    </div>

    <div style="display:flex; gap:12px; margin-top:10px;">
        <div class="form-group" style="flex:1;">
            <label>Cliente</label>
            <select name="id_cliente" style="width: 100%;">
                <option value="">Seleccione cliente</option>
                @foreach($clientes as $c)
                    <option value="{{ $c->id_cliente }}">{{ $c->nombre }}</option>
                @endforeach
            </select>
        </div>

        <div class="form-group" style="flex:1;">
            <label>Vendedor</label>
            <select name="id_usuario">
                <option value="">Seleccione vendedor</option>
                @foreach($vendedores as $v)
                    <option value="{{ $v->id_usuario }}">
                        {{ $v->nombre }} {{ $v->apellidos }}
                    </option>
                @endforeach
            </select>
        </div>
    </div>

    {{-- SEMÁFORO VISUAL DE CRÉDITO Y MORA (Informativo, no bloquea el despacho) --}}
    <div id="alertaCreditoDespacho" style="display: none; margin-top: 12px; padding: 11px 15px; border-radius: 8px; font-size: 13px;"></div>

    <hr>

    <h4>Detalle</h4>

    <div style="display:flex; gap:12px;">
        <div class="form-group" style="flex:1;">
            <label>Calidad</label>
            <select id="familia">
                <option value="">Seleccione Calidad</option>
                @foreach($familias as $f)
                    <option value="{{ $f->id_familia }}" 
                            data-codigo="{{ $f->codigo ?? '' }}"
                            data-ubicacion="{{ $f->ubicacion }}"
                            data-preciolista="{{ $f->precio_lista ?? 0 }}"
                            data-precioespecial="{{ $f->precio_especial ?? 0 }}"
                            data-precioautorizado="{{ $f->precio_autorizado ?? 'N' }}">
                        {{ $f->nombre }}
                    </option>
                @endforeach
            </select>

            <label style="margin-top: 15px; display: block;">Tipo de Precio</label>
            <select name="tipo_precio" id="tipo_precio" style="background:#1f2a3a; color:#fff; padding:8px; border:1px solid #4a5568; border-radius:4px; width:100%;">
                <option value="lista">Precio de Lista</option>
                <option value="especial">Precio Especial</option>
            </select>

            <div id="div_motivo_precio" style="display:none; margin-top: 15px;">
                <label>Justificación de Precio Especial</label>
                <select name="motivo_precio" id="motivo_precio" style="background:#1f2a3a; color:#fff; padding:8px; border:1px solid #4a5568; border-radius:4px; width:100%;">
                    <option value="">Seleccione justificación...</option>
                    <option value="1">Precio autorizado por gerencia</option>
                    <option value="2">Precio igual competencia</option>
                </select>
            </div>
        </div>

        <div class="form-group" style="flex:1;">
            <label>1. Producto</label>
            {{-- BUSCADORES POR MEDIDA Y CODIGO --}}
            <div style="display:flex; flex-direction:column; gap:5px; margin-bottom:5px;">
                <input type="text" id="buscar_codigo" placeholder="-- Escribe para buscar producto por código o nombre --"
                    style="width:100%; font-size:12px; padding:6px; background:#1f2a3a; border:1px solid #4a5568; color:#fff;">
                
                <div style="display:flex; gap:5px;">
                    <input type="text" id="buscar_mm" placeholder="Busca mm"
                        style="flex:1; font-size:12px; padding:4px; background:#1f2a3a; border:1px solid #4a5568; color:#4ade80;">
                    <input type="text" id="buscar_plg" placeholder="Busca plg"
                        style="flex:1; font-size:12px; padding:4px; background:#1f2a3a; border:1px solid #4a5568; color:#ffc107;">
                </div>
            </div>
            <select id="producto" disabled style="width:100%;"></select>
            
            <div style="margin-top: 10px;">
                <label style="display:block; margin-bottom:5px; color: #ffffff; font-weight: 600; font-size: 13px;">Escriba medida solicitada por cliente</label>
                <input type="text" id="medida_solicitada" placeholder="..." maxlength="200"
                       style="width:100%; background-color: #1f2a3a; color: #ffffff; padding: 6px; border: 1px solid #4a5568; border-radius: 4px;">
            </div>
        </div>
    </div>

    <div style="display:flex; gap:12px; margin-top:10px;">
        <div class="form-group" style="flex:1;">
            <label>Lote</label>
            <select id="lote" disabled></select>
        </div>

        <div class="form-group" style="flex:1;">
            <label>Pieza (Opcional) / Nº Cortes</label>
            <div style="display:flex; gap:5px;">
                <select id="pieza" disabled style="flex:1;"></select>
                <input type="number" id="cantidad_piezas_auto" placeholder="Cortes" title="Dejar vacío para auto-completar un Total, o escribir cantidad para Múltiples Cortes" min="1" style="width:70px; background-color:#1f2a3a; color:#fff; border:1px solid #4a5568; padding:5px; border-radius:4px;">
            </div>
            <div id="hint_extraccion" style="color: #4ade80; font-size: 11px; margin-top: 5px; height: 14px;"></div>
        </div>

        <div class="form-group" style="flex:1;">
            <label>Ubicación</label>
            <input type="text" id="ubicacion" placeholder="Ubicación" readonly>
        </div>
    </div>

    <div style="display:flex; gap:35px; margin-top:15px; align-items: flex-end; width: 100%;">
        <div class="form-group" style="flex: 2.5; min-width: 0;">
            <label style="display:block; margin-bottom:8px; color: #ffffff; font-weight: 600;">Cantidad (Metros)</label>
            <div style="display:flex; gap:10px; align-items:center;">
                <input type="number" id="cant_aux" placeholder="Cant." step="any"
                       style="width:90px; background-color: #1f2a3a; color: #4ade80; border: 1px solid #3b82f6; padding: 5px; text-align: center;">

                <select id="unid_aux" style="width:110px; background-color: #1f2a3a; color: #fff; padding: 5px; border-radius: 4px;">
                    <option value="mts">Metros</option>
                    <option value="plg">Pulgadas</option>
                    <option value="ft">Pies</option>
                    <option value="cm">Cm</option>
                    <option value="mm">Mm</option>
                </select>

                <span style="color: #60a5fa; font-weight: bold; margin: 0 5px;">➔</span>
                <div style="flex: 1; display: flex; align-items: center; background-color: #2d3a4f; border: 1px solid #4a5568; border-radius: 4px; padding: 0 8px; min-width: 120px;">
                    <input type="number" id="cantidad" step="0.0001"
                       style="flex: 1; background-color: #2d3a4f; color: #ffffff; font-weight: bold; text-align: center; border: 1px solid #4a5568;"
                       placeholder="0.0000" readonly>
                        <span style="color: #4ade80; font-weight: bold; font-size: 14px; margin-right: 5px;">Mts</span>
                </div>
            </div>
        </div>

        <div class="form-group" style="flex: 1; min-width: 0;">
            <label style="display:block; margin-bottom:8px; color: #ffffff; font-weight: 600;">Peso (lb)</label>
            <input type="number" id="peso" step="0.01" style="width:100%; background-color: #2d3a4f; color: #ffffff; text-align: center;" readonly>
        </div>

        <div class="form-group" style="flex: 1; min-width: 0;">
            <label style="display:block; margin-bottom:8px; color: #ffffff; font-weight: 600;">Tol. (mts)</label>
            <input type="number" id="tolerancia_visual" style="width:100%; background-color: #2d3a4f; color: #ffffff; text-align: center;" readonly>
        </div>

        <div class="form-group" style="flex: 1; min-width: 0;">
            <label style="display:block; margin-bottom:8px; color: #ffffff; font-weight: 600;">Tol. (lbs)</label>
            <input type="number" id="tolerancia_lbs_visual" style="width:100%; background-color: #2d3a4f; color: #ffffff; text-align: center;" readonly>
        </div>

        <div class="form-group" style="flex: 1; min-width: 0;">
            <label style="display:block; margin-bottom:8px; color: #ffffff; font-weight: 600;">Precio S/IVA</label>
            <input type="number" id="precio_venta_sin_iva" step="0.01" style="width:100%; background-color: #2d3a4f; color: #ffffff; text-align: center; border: 1px solid #4a5568; padding: 6px; border-radius: 4px;" readonly>
        </div>

        <div style="flex: 0 0 auto; margin-left: 10px;">
            <button type="button" id="agregarDetalle" class="btn-primary" style="height: 40px; padding: 0 20px; border-radius: 8px; font-weight: bold;">
                Agregar línea
            </button>
        </div>
    </div>

    <hr>

    <div style="overflow-x:auto; margin-top:10px;">
        <table border="1" width="100%" id="tablaDetalle">
            <thead>
            <tr>
                <th>Calidad</th>
                <th>Producto</th>
                <th>Medida Sol.</th>
                <th>Lote</th>
                <th>Pieza</th>
                <th style="text-align:right;">Metros</th>
                <th style="color: #ffc107;">Tolerancia (mts)</th>
                <th style="color: #ffc107;">Tolerancia (lbs)</th>
                <th>Peso (lb)</th>
                <th style="text-align:right;">Precio S/IVA</th>
                <th>Acción</th>
            </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>

    <input type="hidden" name="detalles" id="detalles">
    <input type="hidden" name="tipo_guardado" id="tipo_guardado" value="despacho">

    <div style="margin-top: 25px; display: flex; gap: 12px; align-items: center; flex-wrap: wrap;">
        <button type="button" id="btnCotizacion" onclick="enviarFormulario('cotizacion')"
                style="background-color: #f59e0b; color: #111827; padding: 11px 22px; border: none; border-radius: 6px; font-weight: 700; font-size: 14px; cursor: pointer; display: inline-flex; align-items: center; gap: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.15);">
            <i class="fa-solid fa-file-lines"></i> Guardar como Cotización
        </button>

        <button type="button" id="btnDespacho" onclick="enviarFormulario('despacho')"
                style="background-color: #10b981; color: #ffffff; padding: 11px 22px; border: none; border-radius: 6px; font-weight: 700; font-size: 14px; cursor: pointer; display: inline-flex; align-items: center; gap: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.15);">
            <i class="fa-solid fa-truck-fast"></i> Despachar de Inmediato
        </button>

        <a href="{{ route('inventario.despacho.index') }}"
           style="background-color: #6c757d; color: white; padding: 11px 20px; text-decoration: none; border-radius: 6px; font-weight: 600; font-size: 14px; display: inline-flex; align-items: center; gap: 6px;">
            <i class="fa-solid fa-ban"></i> Cancelar
        </a>
    </div>
    </form>
</div>

{{-- SCRIPTS ORIGINALES --}}
<script>
// Variable global para guardar los productos de la familia seleccionada
let productosLocal = [];

// 0. Cambio Tipo Precio
document.getElementById('tipo_precio').addEventListener('change', function() {
    actualizarPrecioDesdeFamilia();
});

function actualizarPrecioDesdeFamilia() {
    const famSel = document.getElementById('familia');
    const tipoPrecio = document.getElementById('tipo_precio');
    const inputPrecio = document.getElementById('precio_venta_sin_iva');
    const divMotivo = document.getElementById('div_motivo_precio');
    const inputMotivo = document.getElementById('motivo_precio');
    
    if (famSel.selectedIndex > 0) {
        const opt = famSel.options[famSel.selectedIndex];
        const nombreCalidad = opt.text.trim();
        const pLista = parseFloat(opt.getAttribute('data-preciolista')) || 0;
        const pEspecial = parseFloat(opt.getAttribute('data-precioespecial')) || 0;
        const pAutorizado = opt.getAttribute('data-precioautorizado');
        
        if (tipoPrecio.value === 'especial') {
            if (pEspecial <= 0) {
                if (pLista > 0) {
                    inputPrecio.value = pLista.toFixed(2);
                    alert("Esta Calidad no tiene un Precio Especial configurado (es cero o nulo). Se aplicará el Precio de Lista ($" + pLista.toFixed(2) + ").");
                } else {
                    inputPrecio.value = '';
                    alert("¡Atención! La calidad '" + nombreCalidad + "' no tiene configurado ni Precio Especial ni Precio de Lista. Debe asignarle precio a la calidad antes de despachar.");
                }
                tipoPrecio.value = 'lista';
                divMotivo.style.display = 'none';
                inputMotivo.value = '';
            } else if (pAutorizado === 'S') {
                inputPrecio.value = pEspecial.toFixed(2);
                divMotivo.style.display = 'block';
            } else {
                if (pLista > 0) {
                    inputPrecio.value = pLista.toFixed(2);
                    alert("Esta Calidad no tiene el Precio Especial autorizado. Se aplicará el Precio de Lista ($" + pLista.toFixed(2) + ").");
                } else {
                    inputPrecio.value = '';
                    alert("¡Atención! El Precio Especial de '" + nombreCalidad + "' no está autorizado y tampoco tiene configurado Precio de Lista. Asigne un precio antes de despachar.");
                }
                tipoPrecio.value = 'lista';
                divMotivo.style.display = 'none';
                inputMotivo.value = '';
            }
        } else {
            if (pLista > 0) {
                inputPrecio.value = pLista.toFixed(2);
            } else {
                inputPrecio.value = '';
                alert("¡Atención! La calidad '" + nombreCalidad + "' no tiene Precio de Lista configurado (es cero o nulo). No se podrá despachar hasta que se configure un precio.");
            }
            divMotivo.style.display = 'none';
            inputMotivo.value = '';
        }
    } else {
        inputPrecio.value = '';
        if (tipoPrecio.value === 'especial') {
            alert("Por favor, seleccione primero la Calidad.");
            tipoPrecio.value = 'lista';
        }
        divMotivo.style.display = 'none';
        inputMotivo.value = '';
    }
}

// 1. Cambio de Familia
document.getElementById('familia').addEventListener('change', function () {
    const idFamilia = this.value;
    const productoSelect = document.getElementById('producto');
    const ubicacionInput = document.getElementById('ubicacion');

    // Limpiar buscadores al cambiar de familia
    document.getElementById('buscar_codigo').value = '';
    document.getElementById('buscar_mm').value = '';
    document.getElementById('buscar_plg').value = '';

    if (!idFamilia) {
        ubicacionInput.value = '';
        productoSelect.innerHTML = '<option value="">Seleccione producto</option>';
        productoSelect.disabled = true;
        productosLocal = [];
        actualizarSelect2Producto();
        actualizarPrecioDesdeFamilia();
        return;
    }

    actualizarPrecioDesdeFamilia();

    productoSelect.innerHTML = '<option value="">Cargando productos...</option>';
    productoSelect.disabled = true;
    actualizarSelect2Producto();

    fetch(`/inventario/productos-por-familia/${idFamilia}`)
        .then(res => res.json())
        .then(data => {
            productosLocal = data; // Guardamos los datos originales
            renderizarProductos(data); // Llamamos a la función que dibuja el select
            productoSelect.disabled = false;
            actualizarSelect2Producto();
        });
});

function formatoOpcionProducto(option) {
    if (!option.id) return option.text;
    const el = option.element;
    if (!el) return option.text;

    const tieneStock = el.getAttribute('data-tiene-stock') === '1';
    if (tieneStock) {
        return $('<div class="prod-opt-row"><span class="prod-opt-text"></span></div>').each(function() {
            $(this).find('span').first().text(option.text);
        });
    }

    return $('<div class="prod-opt-row"><span class="prod-opt-text prod-opt-sin-stock"></span><span class="badge-sin-stock">SIN INVENTARIO</span></div>').each(function() {
        $(this).find('span').first().text(option.text);
    });
}

function actualizarSelect2Producto() {
    const $sel = $('#producto');
    if ($sel.hasClass('select2-hidden-accessible')) {
        $sel.select2('destroy');
    }
    $sel.select2({
        width: '100%',
        templateResult: formatoOpcionProducto,
        templateSelection: formatoOpcionProducto,
        language: {
            noResults: function() { return 'No se encontraron productos'; }
        }
    });
}

// FUNCIÓN PARA FILTRAR Y DIBUJAR LOS PRODUCTOS (orden natural alfabético/numérico)
function renderizarProductos(lista) {
    const productoSelect = document.getElementById('producto');
    productoSelect.innerHTML = '<option value="">Seleccione producto (' + lista.length + ')</option>';

    const itemsFormateados = lista.map(p => {
        let mm = '';
        if (p.milimetros && p.milimetros !== '0') {
            const strMM = String(p.milimetros).trim();
            mm = /mm/i.test(strMM) ? strMM : (strMM + ' mm');
        }

        let plg = '';
        if (p.pulgadas && p.pulgadas !== '-') {
            const strPlg = String(p.pulgadas).trim();
            plg = /plg|pulg/i.test(strPlg) ? strPlg : (strPlg + ' plg');
        }

        const peso = p.peso_lb_mts && parseFloat(p.peso_lb_mts) > 0 ? Number(p.peso_lb_mts) + ' lb/mts' : '';
        const partes = [mm, plg, peso].filter(Boolean);
        const textoMostrar = partes.length > 0 ? partes.join(' | ') : (p.descripcion || p.codigo || '');

        const metrosLotes = parseFloat(p.metros_disponibles) || 0;
        const stockMetros = parseFloat(p.stock_metros) || 0;
        const stockActual = parseInt(p.stock_actual) || 0;
        const metrosReales = metrosLotes > 0 ? metrosLotes : stockMetros;
        const tieneStock = (metrosLotes > 0 || stockMetros > 0 || stockActual > 0);

        return { p, textoMostrar, metrosReales, tieneStock };
    });

    // Orden alfabético/numérico natural (ej: 25 MM, 32 MM, ..., 100 MM, 120 MM)
    itemsFormateados.sort((a, b) =>
        a.textoMostrar.localeCompare(b.textoMostrar, 'es', { numeric: true, sensitivity: 'base' })
    );

    itemsFormateados.forEach(({ p, textoMostrar, metrosReales, tieneStock }) => {
        const opt = document.createElement('option');
        opt.value = p.id_producto;
        opt.setAttribute('data-codigo', p.codigo || '');
        opt.setAttribute('data-factor', p.peso_lb_mts || 0);
        opt.setAttribute('data-tolerancia', p.tolerancia || 0);
        opt.setAttribute('data-ubicacion', p.nombre_ubicacion || '');
        opt.setAttribute('data-precio', p.precio_venta_sin_iva || 0);
        opt.setAttribute('data-tiene-stock', tieneStock ? '1' : '0');
        opt.setAttribute('data-metros-disp', metrosReales.toFixed(2));
        opt.textContent = textoMostrar;
        productoSelect.appendChild(opt);
    });

    actualizarSelect2Producto();
}

// LOGICA DE BUSQUEDA EN TIEMPO REAL
function filtrarLocal() {
    const valMM = document.getElementById('buscar_mm').value.toLowerCase().trim();
    const valPLG = document.getElementById('buscar_plg').value.toLowerCase().trim();
    
    // NUEVO FILTRO CODIGO / DESCRIPCION
    const valCodigo = document.getElementById('buscar_codigo').value.toLowerCase().trim();

    const cleanValMM = valMM.replace(/\s*mm/gi, '').trim();
    const cleanValPLG = valPLG.replace(/\s*(plg|pulg|")/gi, '').trim();

    const filtrados = productosLocal.filter(p => {
        // FILTRO MM (flexible con o sin unidad mm):
        const strMM = String(p.milimetros || '').toLowerCase();
        const matchMM = valMM === '' || strMM.includes(valMM) || (cleanValMM !== '' && strMM.includes(cleanValMM));

        // FILTRO PLG:
        const strPLG = String(p.pulgadas || '').toLowerCase();
        const matchPLG = valPLG === '' || strPLG.includes(valPLG) || (cleanValPLG !== '' && strPLG.includes(cleanValPLG));

        // FILTRO CODIGO / DESCRIPCIÓN:
        const strCodigo = (p.codigo || '').toLowerCase();
        const strDesc = (p.descripcion || '').toLowerCase();
        const matchCodigo = valCodigo === '' || strCodigo.includes(valCodigo) || strDesc.includes(valCodigo);

        return matchMM && matchPLG && matchCodigo;
    });

    renderizarProductos(filtrados);
}
// Eventos para los buscadores
document.getElementById('buscar_mm').addEventListener('input', filtrarLocal);
document.getElementById('buscar_plg').addEventListener('input', filtrarLocal);
document.getElementById('buscar_codigo').addEventListener('input', filtrarLocal);

// 2. Cambio de Producto -> Lotes (compatible con Select2)
$('#producto').on('change', function () {
    const idProducto = this.value;
    const loteSelect = document.getElementById('lote');
    loteSelect.innerHTML = '<option value="">Cargando lotes...</option>';
    loteSelect.disabled = true;

    const ubicacionInput = document.getElementById('ubicacion');
    const selected = this.options[this.selectedIndex];
    if (selected && idProducto) {
        ubicacionInput.value = selected.getAttribute('data-ubicacion') || 'Sin ubicación';
        // PRECIO YA NO SE TOMA DEL PRODUCTO, SINO DE LA FAMILIA
    }

    if (!idProducto) {
        loteSelect.innerHTML = '<option value="">Seleccione lote</option>';
        return;
    }

    fetch(`/inventario/lotes-por-producto/${idProducto}`)
        .then(res => res.json())
        .then(data => {
            loteSelect.innerHTML = '<option value="">Seleccione lote</option>';
            data.forEach(l => {
                loteSelect.innerHTML += `<option value="${l.id_lote}">${l.codigo} — ${parseFloat(l.cantidad_total_metros).toFixed(2)} mts</option>`;
            });
            loteSelect.disabled = false;
        });
    calcularPeso();
});

// 3. Cambio de Lote -> Piezas
document.getElementById('lote').addEventListener('change', function () {
    const idLote = this.value;
    const piezaSelect = document.getElementById('pieza');
    piezaSelect.innerHTML = '<option value="">Cargando piezas...</option>';
    piezaSelect.disabled = true;

    if (!idLote) return;

    fetch(`/piezas/por-lote/${idLote}`)
        .then(res => res.json())
        .then(data => {
            piezaSelect.innerHTML = '<option value="">Seleccione Pieza...</option>';
            data.forEach(p => {
                piezaSelect.innerHTML += `<option value="${p.id_pieza}" data-metros="${p.cantidad_metros_actual}" data-lote="${p.id_lote || idLote}">${p.codigo} — ${parseFloat(p.cantidad_metros_actual).toFixed(2)} mts</option>`;
            });
            piezaSelect.disabled = false;
        });
});

// 4. Lógica de Tabla y Guardado
let detalles = [];

document.getElementById('agregarDetalle').addEventListener('click', function () {
    const familiaSel = document.getElementById('familia');
    const productoSel = document.getElementById('producto');
    const loteSel = document.getElementById('lote');
    const piezaSel = document.getElementById('pieza');
    const cantidadCortes = parseInt(document.getElementById('cantidad_piezas_auto').value) || 0;
    const cantidadInp = document.getElementById('cantidad');
    const pesoInp = document.getElementById('peso');
    const tolMtsVis = document.getElementById('tolerancia_visual');
    const tolLbsVis = document.getElementById('tolerancia_lbs_visual');
    const medidaSolicitadaInp = document.getElementById('medida_solicitada');
    const precioInp = document.getElementById('precio_venta_sin_iva');
    const tipoPrecioInp = document.getElementById('tipo_precio');

    if (!familiaSel.value || !productoSel.value || !loteSel.value || !parseFloat(cantidadInp.value)) {
        alert('Complete los campos obligatorios (Calidad, Producto, Lote y Cantidad).');
        return;
    }

    if (!parseFloat(precioInp.value) && familiaSel.selectedIndex > 0) {
        actualizarPrecioDesdeFamilia();
    }

    const precioActual = parseFloat(precioInp.value) || 0;
    if (precioActual <= 0) {
        const nombreCalidad = familiaSel.options[familiaSel.selectedIndex] ? familiaSel.options[familiaSel.selectedIndex].text.trim() : 'seleccionada';
        alert("No se puede agregar al detalle: la calidad '" + nombreCalidad + "' no tiene un precio asignado (precio de lista o especial es 0 o nulo).");
        return;
    }

    const round4 = v => Math.round((parseFloat(v) || 0) * 10000) / 10000;
    const factorProducto = parseFloat(productoSel.options[productoSel.selectedIndex].getAttribute('data-factor')) || 0;
    const tolMtsProducto = round4(productoSel.options[productoSel.selectedIndex].getAttribute('data-tolerancia'));
    const codigoFamilia = familiaSel.options[familiaSel.selectedIndex].getAttribute('data-codigo') || familiaSel.value;
    const codigoProducto = productoSel.options[productoSel.selectedIndex].getAttribute('data-codigo') || productoSel.value;

    let piezasToAdd = [];
    let cantidadMetros = round4(cantidadInp.value);
    let modoCortes = cantidadCortes > 0;
    let isAutoMode = (piezaSel.selectedIndex === 0 || !piezaSel.value);
    
    // 1. Preparar lista de piezas disponibles (restando metros netos + merma que ya están en la tabla)
    let availablePieces = [];
    
    if (isAutoMode) {
        // Modo Auto: usar todas las piezas del lote
        for (let i = 1; i < piezaSel.options.length; i++) {
            let opt = piezaSel.options[i];
            let usedMetros = round4(
                detalles
                    .filter(d => d.id_pieza == opt.value)
                    .reduce((sum, d) => sum + (parseFloat(d.cantidad_metros) || 0) + (parseFloat(d.merma_mts) || 0), 0)
            );
            let available = round4((parseFloat(opt.getAttribute('data-metros')) || 0) - usedMetros);
            
            if (available > 0) {
                availablePieces.push({
                    id: opt.value,
                    label: opt.text.split(' — ')[0],
                    available: available
                });
            }
        }
    } else {
        // Modo Manual: solo usar la pieza específica que seleccionó el usuario
        let opt = piezaSel.options[piezaSel.selectedIndex];
        let usedMetros = round4(
            detalles
                .filter(d => d.id_pieza == opt.value)
                .reduce((sum, d) => sum + (parseFloat(d.cantidad_metros) || 0) + (parseFloat(d.merma_mts) || 0), 0)
        );
        let available = round4((parseFloat(opt.getAttribute('data-metros')) || 0) - usedMetros);
        
        if (available > 0) {
            availablePieces.push({
                id: opt.value,
                label: opt.text.split(' — ')[0],
                available: available
            });
        } else {
            alert('La pieza seleccionada ya no tiene metros disponibles (ya se ocuparon en la tabla).');
            return;
        }
    }

    if (availablePieces.length === 0) {
        alert('No hay piezas con metros disponibles en este lote para agregar.');
        return;
    }

    // 2. Aplicar la lógica según la intención del usuario
    if (modoCortes) {
        // MODO CORTES MÚLTIPLES: Queremos `cantidadCortes` cortes, cada uno de `cantidadMetros`
        let cortesFaltantes = cantidadCortes;
        
        for (let p of availablePieces) {
            // Mientras esta pieza tenga suficiente para al menos 1 corte más
            // (si el último corte cabe exacto en el sobrante, entra con merma 0 o parcial)
            while (cortesFaltantes > 0 && round4(p.available) >= cantidadMetros) {
                piezasToAdd.push({ id: p.id, label: p.label, dispatch: cantidadMetros });
                let consumoReal = Math.min(round4(p.available), round4(cantidadMetros + tolMtsProducto));
                p.available = round4(p.available - consumoReal);
                cortesFaltantes--;
            }
            if (cortesFaltantes === 0) break;
        }
        
        if (cortesFaltantes > 0) {
            alert(`ATENCIÓN: Solo se pudieron obtener ${cantidadCortes - cortesFaltantes} cortes de ${cantidadMetros}m. No hay piezas suficientes para los ${cantidadCortes} cortes solicitados.`);
            if (piezasToAdd.length === 0) return;
        }
    } else {
        // MODO ALCANZAR TOTAL: Queremos un total general de `cantidadMetros`
        let metrosFaltantes = cantidadMetros;
        
        for (let p of availablePieces) {
            if (metrosFaltantes <= 0) break;
            
            let dispatchMetros = round4(Math.min(metrosFaltantes, p.available));
            piezasToAdd.push({ id: p.id, label: p.label, dispatch: dispatchMetros });
            let consumoReal = Math.min(round4(p.available), round4(dispatchMetros + tolMtsProducto));
            p.available = round4(p.available - consumoReal);
            metrosFaltantes = round4(metrosFaltantes - dispatchMetros);
        }
        
        if (metrosFaltantes > 0.01) {
            let cubiertos = cantidadMetros - metrosFaltantes;
            alert(`ATENCIÓN: Con las piezas disponibles solo se alcanzan a cubrir ${cubiertos.toFixed(4)} metros de los ${cantidadMetros} solicitados.`);
            if (piezasToAdd.length === 0) return;
        }
    }

    // Agregar todas las piezas recolectadas al detalle recalculando peso y mermas por cada porción
    piezasToAdd.forEach(piezaObj => {
        let dMetros = round4(piezaObj.dispatch);
        let dTolMts = tolMtsProducto;
        
        // Obtener lo disponible de la pieza restando lo que ya estaba en la tabla (metros + merma)
        let optOriginal = Array.from(piezaSel.options).find(o => o.value == piezaObj.id);
        let disponibleOriginal = optOriginal ? round4(optOriginal.getAttribute('data-metros')) : 0;
        let usedMetros = round4(
            detalles
                .filter(d => d.id_pieza == piezaObj.id)
                .reduce((sum, d) => sum + (parseFloat(d.cantidad_metros) || 0) + (parseFloat(d.merma_mts) || 0), 0)
        );
        let disponibleActual = round4(disponibleOriginal - usedMetros);
        
        // Lógica idéntica a la del controlador para anular/reducir la tolerancia si es completo
        let cantidadTotalSalida = round4(dMetros + dTolMts);
        if (cantidadTotalSalida > disponibleActual) {
            cantidadTotalSalida = disponibleActual;
            dTolMts = round4(cantidadTotalSalida - dMetros);
            if (dTolMts < 0) dTolMts = 0;
        }

        let dTolLbs = dTolMts * factorProducto;
        let dPeso = dMetros * factorProducto;

        let loteVal = loteSel.value;
        if (!loteVal && optOriginal && optOriginal.getAttribute('data-lote')) {
            loteVal = optOriginal.getAttribute('data-lote');
        }

        detalles.push({
            id_familia: familiaSel.value,
            codigo_familia: codigoFamilia,
            id_producto: productoSel.value,
            codigo_producto: codigoProducto,
            id_lote: loteVal,
            id_pieza: piezaObj.id,
            codigo_pieza: piezaObj.label, // Para mostrarlo bonito en la tabla
            medida_solicitada: medidaSolicitadaInp.value,
            cantidad_metros: dMetros,
            merma_mts: dTolMts,
            merma_lbs: dTolLbs,
            cantidad_libras: dPeso,
            precio_venta_sin_iva: parseFloat(precioInp.value) || 0,
            tipo_precio: tipoPrecioInp.value
        });
    });

    renderTabla();
    cantidadInp.value = ''; pesoInp.value = ''; medidaSolicitadaInp.value = '';
    const cantAuxInp = document.getElementById('cant_aux');
    if (cantAuxInp) cantAuxInp.value = '';
    document.getElementById('cantidad_piezas_auto').value = '';
    if(tolMtsVis) tolMtsVis.value = '';
    if(tolLbsVis) tolLbsVis.value = '';
    
    // Restaurar los campos de precio especial a su valor por defecto y recargar el precio de la calidad seleccionada
    document.getElementById('tipo_precio').value = 'lista';
    document.getElementById('div_motivo_precio').style.display = 'none';
    document.getElementById('motivo_precio').value = '';
    actualizarPrecioDesdeFamilia();
    actualizarHintExtraccion();
});

function renderTabla() {
    const tbody = document.querySelector('#tablaDetalle tbody');
    tbody.innerHTML = '';
    detalles.forEach((d, i) => {
        tbody.innerHTML += `
            <tr>
                <td>${d.codigo_familia ? d.codigo_familia : d.id_familia}</td>
                <td>${d.codigo_producto ? d.codigo_producto : d.id_producto}</td>
                <td style="color: #60a5fa; font-style: italic;">${d.medida_solicitada ? d.medida_solicitada : '-'}</td>
                <td>${d.id_lote}</td>
                <td>${d.codigo_pieza ? d.codigo_pieza : d.id_pieza}</td>
                <td style="text-align:right;">${d.cantidad_metros.toFixed(4)}</td>
                <td style="text-align:right; color: #ffc107;">+ ${d.merma_mts.toFixed(4)}</td>
                <td style="text-align:right; color: #ffc107;">+ ${d.merma_lbs.toFixed(4)}</td>
                <td style="text-align:right;"><strong>${d.cantidad_libras.toFixed(2)}</strong></td>
                <td style="text-align:right;">$${d.precio_venta_sin_iva.toFixed(2)}</td>
                <td><button type="button" onclick="eliminarDetalle(${i})">Quitar</button></td>
            </tr>`;
    });
    document.getElementById('detalles').value = JSON.stringify(detalles);
}

function eliminarDetalle(index) {
    detalles.splice(index, 1);
    renderTabla();
}

// 5. Cálculos y Conversiones
function calcularPeso() {
    const cantidadInp = document.getElementById('cantidad');
    const pesoInp = document.getElementById('peso');
    const productoSel = document.getElementById('producto');
    const tolMtsVis = document.getElementById('tolerancia_visual');
    const tolLbsVis = document.getElementById('tolerancia_lbs_visual');

    const cantidad = parseFloat(cantidadInp.value) || 0;
    const opt = productoSel.options[productoSel.selectedIndex];

    if (opt && cantidad > 0) {
        const factor = parseFloat(opt.getAttribute('data-factor')) || 0;
        const tolMts = parseFloat(opt.getAttribute('data-tolerancia')) || 0;
        const tolLbs = tolMts * factor;
        const netoLbs = cantidad * factor;

        if(tolMtsVis) tolMtsVis.value = tolMts.toFixed(4);
        if(tolLbsVis) tolLbsVis.value = tolLbs.toFixed(4);
        pesoInp.value = netoLbs.toFixed(2);
    }
}

document.getElementById('cantidad').addEventListener('input', calcularPeso);

// Hint dinámico para el modo de extracción
function actualizarHintExtraccion() {
    const cantCortesStr = document.getElementById('cantidad_piezas_auto').value;
    const cantCortes = parseInt(cantCortesStr) || 0;
    const cantMetros = parseFloat(document.getElementById('cantidad').value) || 0;
    const hintDiv = document.getElementById('hint_extraccion');
    const piezaSel = document.getElementById('pieza');
    
    if (cantMetros <= 0) {
        hintDiv.innerText = '';
        return;
    }

    let textoPieza = (piezaSel.selectedIndex > 0 && piezaSel.value) ? 'de la pieza seleccionada' : 'de las piezas disponibles';

    if (cantCortes > 0) {
        let total = (cantCortes * cantMetros).toFixed(4);
        hintDiv.innerHTML = `<span style="color: #ffc107;">Modo Cortes:</span> Se extraerán <b>${cantCortes} cortes</b> de ${cantMetros}m c/u (Total: ${total}m) ${textoPieza}.`;
    } else {
        hintDiv.innerHTML = `<span style="color: #4ade80;">Modo Alcanzar Total:</span> Se buscarán <b>${cantMetros}m en total</b> usando las piezas necesarias.`;
    }
}

document.getElementById('cantidad_piezas_auto').addEventListener('input', actualizarHintExtraccion);
document.getElementById('cantidad').addEventListener('input', actualizarHintExtraccion);
document.getElementById('pieza').addEventListener('change', actualizarHintExtraccion);

// Conversor
document.addEventListener('DOMContentLoaded', function() {
    const cantAux = document.getElementById('cant_aux');
    const unidAux = document.getElementById('unid_aux');
    const cantMts = document.getElementById('cantidad');
    const FACTORES = { 'mts':1, 'plg':0.0254, 'ft':0.3048, 'cm':0.01, 'mm':0.001 };

    function ejecutarConversion() {
        const valor = parseFloat(cantAux.value) || 0;
        const factor = FACTORES[unidAux.value] || 1;
        if (valor > 0) {
            cantMts.value = (valor * factor).toFixed(4);
            cantMts.dispatchEvent(new Event('input'));
        } else {
            cantMts.value = '';
        }
    }
    cantAux.addEventListener('input', ejecutarConversion);
    unidAux.addEventListener('change', ejecutarConversion);
});

// Prevenir que Enter envíe el formulario accidentalmente
document.getElementById('formDespacho').addEventListener('keydown', function(e) {
    if (e.key === 'Enter') {
        e.preventDefault(); // Evitar el submit por defecto
        
        // Si están en un input del área de detalle, que actúe como hacer clic en "Agregar línea"
        const targetId = e.target.id;
        const inputsDetalle = [
            'familia', 'producto', 'lote', 'pieza', 'cantidad_piezas_auto', 
            'cantidad', 'cant_aux', 'unid_aux', 'medida_solicitada', 'tipo_precio', 'motivo_precio'
        ];
        
        if (inputsDetalle.includes(targetId) || e.target.tagName.toLowerCase() === 'input') {
            // Solo disparar si la cantidad de piezas/metros no está vacía (para evitar spam)
            if (document.getElementById('cantidad').value !== '' || document.getElementById('cantidad_piezas_auto').value !== '') {
                document.getElementById('agregarDetalle').click();
            }
        }
    }
});

document.getElementById('formDespacho').addEventListener('submit', function(e) {
    e.preventDefault();

    if (!detalles || detalles.length === 0) {
        alert('Debe agregar al menos una línea de detalle a la orden de despacho.');
        return;
    }

    // Validar que ninguna línea tenga precio 0 o nulo
    for (let i = 0; i < detalles.length; i++) {
        const p = parseFloat(detalles[i].precio_venta_sin_iva) || 0;
        if (p <= 0) {
            alert("Error: La línea #" + (i + 1) + " no tiene precio de venta válido asignado. La calidad debe tener precio de lista o especial antes de despachar.");
            return;
        }
    }

    const btnCot = document.getElementById('btnCotizacion');
    const btnDesp = document.getElementById('btnDespacho');
    if (btnCot) btnCot.disabled = true;
    if (btnDesp) btnDesp.disabled = true;

    fetch(this.action, {
        method: 'POST',
        body: new FormData(this),
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(res => res.json())
    .then(data => {
        if (data.status === 'success') {
            window.location.href = "{{ route('inventario.despacho.index') }}";
        } else {
            alert(data.message);
            if (btnCot) btnCot.disabled = false;
            if (btnDesp) btnDesp.disabled = false;
        }
    })
    .catch(() => { 
        if (btnCot) btnCot.disabled = false;
        if (btnDesp) btnDesp.disabled = false;
    });
});

function enviarFormulario(tipo) {
    document.getElementById('tipo_guardado').value = tipo;
    const form = document.getElementById('formDespacho');
    if (typeof form.requestSubmit === 'function') {
        form.requestSubmit();
    } else {
        form.dispatchEvent(new Event('submit', { cancelable: true }));
    }
}

function verificarCreditoClienteDespacho(idCliente) {
    const esSuperAdmin = @json(auth()->check() && (int)auth()->user()->id_rol === 4);
    const box = document.getElementById('alertaCreditoDespacho');
    if (!box) return;
    if (!esSuperAdmin || !idCliente) {
        box.style.display = 'none';
        box.innerHTML = '';
        return;
    }

    fetch(`/cxc/ajax/credito-cliente/${idCliente}`, {
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(r => r.json())
    .then(res => {
        if (!res || res.status !== 'success' || !res.data) {
            box.style.display = 'none';
            return;
        }
        const c = res.data;
        let bg = '#064e3b', bd = '#10b981', tx = '#d1fae5', icon = 'fa-circle-check';
        if (c.nivel_alerta === 'CRITICO') {
            bg = '#7f1d1d'; bd = '#ef4444'; tx = '#fee2e2'; icon = 'fa-triangle-exclamation';
        } else if (c.nivel_alerta === 'ADVERTENCIA') {
            bg = '#78350f'; bd = '#f59e0b'; tx = '#fef3c7'; icon = 'fa-circle-exclamation';
        }

        box.style.display = 'block';
        box.style.background = bg;
        box.style.border = `1px solid ${bd}`;
        box.style.color = tx;
        box.innerHTML = `
            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px;">
                <div>
                    <strong><i class="fa-solid ${icon}"></i> Estado Crediticio:</strong>
                    ${c.mensaje_resumen}
                </div>
                <div style="font-size:12px;">
                    Límite: <strong>$${Number(c.limite_credito).toFixed(2)}</strong> |
                    Saldo: <strong>$${Number(c.saldo_total).toFixed(2)}</strong> |
                    Vencido: <strong>$${Number(c.saldo_vencido).toFixed(2)}</strong>
                    &nbsp;<a href="/cxc/estado-cuenta/${c.id_cliente}" target="_blank" style="color:#93c5fd; font-weight:700; text-decoration:underline;">Ver Estado Cta.</a>
                </div>
            </div>
        `;
    })
    .catch(() => {
        box.style.display = 'none';
    });
}

$(document).ready(function() {
    $('select[name="id_cliente"]').select2({
        placeholder: '-- Buscar cliente por nombre --',
        allowClear: true
    });
    $('select[name="id_cliente"]').on('change', function() {
        verificarCreditoClienteDespacho(this.value);
    });
    actualizarSelect2Producto();
});
</script>

@endsection
