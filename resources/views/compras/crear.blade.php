@extends('layouts.app')

@section('content')

{{-- Usamos la clase form-container para limitar el ancho y centrarlo --}}
<div class="form-container">
    <style>
        /* Aplicar a inputs, selects y áreas de texto dentro del contenedor del formulario */
        .form-container input,
        .form-container select,
        .form-container textarea,
        .form-control {
            background-color: #1f2937 !important;
            color: #ffffff !important;
            border: 1px solid #374151 !important;
        }

        /* Estilo para las opciones dentro de los select (muy importante en Chrome/Edge) */
        .form-container select option {
            background-color: #1f2937 !important;
            color: white !important;
        }

        /* Quitar el fondo blanco que pone el navegador al autocompletar */
        input:-webkit-autofill,
        input:-webkit-autofill:hover,
        input:-webkit-autofill:focus {
            -webkit-text-fill-color: white !important;
            -webkit-box-shadow: 0 0 0px 1000px #1f2937 inset !important;
            transition: background-color 5000s ease-in-out 0s;
        }
    </style>
    <h2 class="form-title">
        <i class="fa-solid fa-cart-shopping"></i> Registrar Nueva Compra
    </h2>

    @if(session('error'))
        <div class="form-alert form-error">
            {{ session('error') }}
        </div>
    @endif

    {{-- Variables JS necesarias --}}
    <script>
        window.urlProductosPorFamilia = "{{ url('productos/por-familia') }}";
        window.serverDraftJson = {!! $draftJson ? $draftJson : 'null' !!};
        window.csrfToken = "{{ csrf_token() }}";
    </script>

    <form action="{{ route('compras.store') }}" method="POST" id="formCompra" class="erp-form">
        @csrf
        <input type="hidden" name="id_borrador" id="id_borrador" value="{{ $idBorrador ?? '' }}">

        {{-- ============================================================
             SECCIÓN 1: DATOS GENERALES
            ============================================================ --}}
        <h5 style="color: #aaa; border-bottom: 1px solid #444; margin-bottom: 20px; padding-bottom: 5px; font-size: 0.9rem; text-transform: uppercase; letter-spacing: 1px;">
            Datos Generales
        </h5>

        {{-- EMPRESA (Solo lectura) --}}
        <div style="margin-bottom: 20px;">
            <label style="display:block; margin-bottom: 8px; color: #ddd;">Empresa</label>
            <input type="text" value="{{ session('nombreEmpresa') }}" readonly
                   style="width: 100%; padding: 10px; background-color: #4a5568 !important; color: #fff !important; font-weight: bold; border: 1px solid #2d3748; border-radius: 4px;">
        </div>

        {{-- ✨ SELECTOR DE TIPO DE FACTURA ✨ --}}
        <div style="margin-bottom: 20px; background: #1f2937; padding: 15px; border-radius: 8px; border: 1px solid #3b82f6;">
            <label style="display:block; margin-bottom: 10px; color: #60a5fa; font-weight: bold;">Tipo de Facturación</label>
            <div style="display: flex; gap: 20px;">
                <label style="color: #fff; cursor: pointer;">
                    <input type="radio" name="tipo_facturacion" value="unica" checked onchange="gestionarTipoFactura(this.value)">
                    Factura Única (Global)
                </label>
                <label style="color: #fff; cursor: pointer;">
                    <input type="radio" name="tipo_facturacion" value="multiple" onchange="gestionarTipoFactura(this.value)">
                    Facturas Múltiples (Por Calidad)
                </label>
            </div>
        </div>

        {{-- FILA 1: PROVEEDOR | FACTURA --}}
        <div style="display: flex; gap: 30px; margin-bottom: 20px; flex-wrap: wrap;">
            <div style="flex: 1; min-width: 250px;">
                <label for="id_proveedor" style="display:block; margin-bottom: 8px; color: #ddd;">Proveedor *</label>
                <select name="id_proveedor" id="id_proveedor" required
                        style="width: 100%; height: 45px; padding: 5px 10px; background-color: #111; color: #fff; border: 1px solid #444; border-radius: 4px;">
                    <option value="">Seleccione proveedor</option>
                    @foreach($proveedores as $prov)
                        <option value="{{ $prov->id_proveedor }}">{{ $prov->nombre }}</option>
                    @endforeach
                </select>
            </div>

            <div id="contenedor_factura_general" style="flex: 1; min-width: 250px;">
                <label for="numero_factura" style="display:block; margin-bottom: 8px; color: #ddd;">Número de factura *</label>
                <input type="text" name="numero_factura" id="numero_factura" required
                       style="width: 100%; padding: 10px; background-color: #111; color: #fff; border: 1px solid #444; border-radius: 4px;">
            </div>
        </div>

        {{-- FILA 2: FECHA INGRESO | FECHA EMISIÓN | MONEDA | TASA --}}
        <div style="display: flex; gap: 20px; margin-bottom: 20px; flex-wrap: wrap;">
            <div style="flex: 1; min-width: 150px;">
                <label for="fecha_ingreso" style="display:block; margin-bottom: 8px; color: #ddd;">Fecha Ingreso *</label>
                <input type="date" name="fecha_ingreso" id="fecha_ingreso" value="{{ date('Y-m-d') }}" required
                    style="width: 100%; padding: 10px; background-color: #111; color: #fff; border: 1px solid #444; border-radius: 4px;">
            </div>

            <div style="flex: 1; min-width: 150px;">
                <label for="fecha_emision_factura" style="display:block; margin-bottom: 8px; color: #ddd;">Fecha Emisión *</label>
                <input type="date" name="fecha_emision_factura" id="fecha_emision_factura" required
                    style="width: 100%; padding: 10px; background-color: #111; color: #fff; border: 1px solid #444; border-radius: 4px;">
            </div>

            <div style="flex: 1; min-width: 180px;">
                <label style="display:block; margin-bottom: 8px; color: #ddd;">Moneda Factura</label>
                <div style="display: flex; gap: 15px; background: #111; padding: 10px; border: 1px solid #444; border-radius: 4px; height: 45px; align-items: center;">
                    <label style="color: #fff; cursor: pointer; font-size: 0.9em;">
                        <input type="radio" name="moneda" value="EUR" onchange="gestionarMoneda(this.value)"> EUR
                    </label>
                    <label style="color: #fff; cursor: pointer; font-size: 0.9em;">
                        <input type="radio" name="moneda" value="USD" checked onchange="gestionarMoneda(this.value)"> USD
                    </label>
                </div>
            </div>

            <div style="flex: 1; min-width: 100px;">
                <label for="tasa_cambio" style="display:block; margin-bottom: 8px; color: #ddd;">Tasa Cambio *</label>
                <input type="number" step="0.0001" value="1.0000" name="tasa_cambio" id="tasa_cambio" readonly
                    style="width: 100%; padding: 10px; background-color: #333; color: #aaa; border: 1px solid #444; border-radius: 4px; font-weight: bold;">
            </div>
        </div>

        {{-- SECCIÓN 2: COSTOS ADICIONALES --}}
        <h5 style="color: #aaa; border-bottom: 1px solid #444; margin: 30px 0 20px 0; padding-bottom: 5px; font-size: 0.9rem; text-transform: uppercase; letter-spacing: 1px;">
            Costos Adicionales
        </h5>

        <div style="overflow-x: auto;">
            <table id="tablaCostos" class="erp-table" style="width: 100%; margin-bottom: 15px; border-collapse: collapse;">
                <thead>
                    <tr>
                        <th style="color:#fff; width: 40%;">Costo</th>
                        <th style="color:#fff; width: 25%;">Valor USD</th>
                        <th style="color:#fff; width: 10%; text-align: center;">Acción</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>

        <button type="button" id="btnAgregarCosto" class="btn-primary" style="padding: 5px 15px; font-size: 0.9em;">
            <i class="fa-solid fa-plus"></i> Agregar costo
        </button>

        {{-- SECCIÓN 3: FAMILIAS Y PRODUCTOS --}}
        <h5 style="color: #aaa; border-bottom: 1px solid #444; margin: 30px 0 20px 0; padding-bottom: 5px; font-size: 0.9rem; text-transform: uppercase; letter-spacing: 1px;">
            Calidad y Productos
        </h5>

        <div style="display: flex; gap: 15px; align-items: flex-end; margin-bottom: 20px;">
            <div style="flex-grow: 1;">
                <label for="selectFamilia" style="display:block; margin-bottom: 8px; color: #ddd;">Seleccionar Calidad</label>
                <select id="selectFamilia" style="width: 100%; height: 45px; padding: 5px 10px; background-color: #111; color: #fff; border: 1px solid #444; border-radius: 4px;">
                    <option value="">-- Seleccione --</option>
                    @foreach($familias as $f)
                        <option value="{{ $f->id_familia }}">{{ $f->nombre }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <button type="button" id="btnAgregarFamilia" class="btn-primary" style="height: 45px;">
                    <i class="fa-solid fa-layer-group"></i> Agregar
                </button>
            </div>
        </div>

        <div id="contenedorFamilias"></div>

        {{-- SECCIÓN 4: RESUMEN Y TOTALES --}}
        <h5 style="color: #aaa; border-bottom: 1px solid #444; margin: 30px 0 20px 0; padding-bottom: 5px; font-size: 0.9rem; text-transform: uppercase; letter-spacing: 1px;">
            Resumen de Factura
        </h5>

        <div style="overflow-x: auto; margin-bottom: 30px;">
            <table id="tablaResumenFamilias" class="erp-table" style="width: 100%;">
                <thead>
                    <tr>
                        <th style="color:#fff;">Calidad</th>
                        <th style="color:#fff;">Total KG</th>
                        <th style="color:#fff;">Total LB</th>
                        <th style="color:#fff;">Importe EUR</th>
                        <th style="color:#fff;">Importe USD</th>
                        <th style="color:#fff;">Precio CIF</th>
                        <th style="color:#fff;">Precio Bodega</th>
                        <th style="color:#fff;">Total (USD)</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>

        <div style="background-color: #222; padding: 20px; border-radius: 8px; border: 1px solid #444;">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px;">
                <div>
                    <label style="color: #aaa; font-size: 0.85em;">Peso Total (KG)</label>
                    <div id="lblTotalKG" style="color: #fff; font-size: 1.2em; font-weight: bold;">0.0000</div>
                </div>
                <div>
                    <label style="color: #aaa; font-size: 0.85em;">Peso Total (LB)</label>
                    <div id="lblTotalLB" style="color: #fff; font-size: 1.2em; font-weight: bold;">0.0000</div>
                </div>
                <div>
                    <label style="color: #aaa; font-size: 0.85em;">Importe Prod. (USD)</label>
                    <div id="lblTotalUSD" style="color: #4ade80; font-size: 1.2em; font-weight: bold;">0.00</div>
                </div>
                <div>
                    <label style="color: #aaa; font-size: 0.85em;">Costos Adic. (USD)</label>
                    <div id="lblCostosUSD" style="color: #f87171; font-size: 1.2em; font-weight: bold;">0.00</div>
                </div>
                <div>
                    <label style="color: #aaa; font-size: 0.85em;">Costo/Libra (USD)</label>
                    <div id="lblCostoPorLibra" style="color: #fbbf24; font-size: 1.2em; font-weight: bold;">0.0000</div>
                </div>
                <div>
                    <label style="color: #aaa; font-size: 0.85em;">TOTAL FACTURA</label>
                    <div id="lblTotalFactura" style="color: #60a5fa; font-size: 1.4em; font-weight: bold;">0.00</div>
                </div>
            </div>
        </div>

        <div class="erp-actions" style="margin-top: 40px; text-align: center;">
            <button type="button" id="btnRefrescarPesos" class="btn-secondary" title="Consultar peso por metro actualizado de la tabla de productos y recalcular cantidades" style="padding: 12px 18px; font-size: 1rem; cursor: pointer; margin-right: 12px; background-color: #0d9488; color: white; border: none; border-radius: 4px;">
                <i class="fa-solid fa-scale-balanced"></i> Refrescar Pesos
            </button>
            <button type="button" id="btnGuardarBorrador" class="btn-secondary" style="padding: 12px 20px; font-size: 1rem; cursor: pointer; margin-right: 15px; background-color: #4b5563; color: white; border: none; border-radius: 4px;">
                <i class="fa-solid fa-file-lines"></i> Guardar Borrador
            </button>
            <button type="submit" class="btn-primary" style="padding: 12px 30px; font-size: 1rem; cursor: pointer;">
                <i class="fa-solid fa-save"></i> Guardar Compra
            </button>
            <button type="button" id="btnRestaurarBorrador" class="btn-info" style="display: none; padding: 12px 20px; font-size: 1rem; cursor: pointer; margin-left: 15px; background-color: #0ea5e9; color: white; border: none; border-radius: 4px;">
                <i class="fa-solid fa-clock-rotate-left"></i> Restaurar Borrador
            </button>
            <a href="{{ route('compras.index') }}" class="btn-secondary" style="padding: 12px 30px; font-size: 1rem; text-decoration: none; margin-left: 15px; cursor: pointer;">
                Cancelar
            </a>
        </div>

        <script>
            window.costosOptions = `
                @foreach($costos as $c)
                    <option value="{{ $c->id_costo }}">{{ $c->nombre }}</option>
                @endforeach
            `;
        </script>
    </form>
</div>

@vite(['resources/js/app.js'])

<style>
    #contenedorFamilias > div {
        max-width: 100% !important;
        overflow-x: auto !important;
        background-color: #fff;
        border-radius: 8px;
        padding: 15px;
        margin-bottom: 20px;
        box-shadow: 0 4px 6px rgba(0,0,0,0.3);
    }
    #contenedorFamilias table {
        width: 100%;
        min-width: 900px;
        border-collapse: collapse;
    }
    #contenedorFamilias input,
    #contenedorFamilias select {
        border: 1px solid #ccc;
        border-radius: 4px;
        padding: 5px;
    }
    #tablaCostos input, #tablaCostos select {
        width: 100%; box-sizing: border-box; padding: 8px;
        background-color: #fff; border: 1px solid #ccc; border-radius: 4px;
    }
</style>

<script>
// --- FUNCIONES GLOBALES ---
function gestionarTipoFactura(tipo) {
    const contenedorFactura = document.getElementById('contenedor_factura_general');
    const inputFactura = document.getElementById('numero_factura');
    if (tipo === 'unica') {
        contenedorFactura.style.display = 'block';
        inputFactura.required = true;
    } else {
        contenedorFactura.style.display = 'none';
        inputFactura.required = false;
        inputFactura.value = '';
    }
    document.dispatchEvent(new CustomEvent('tipoFacturaCambiado', { detail: tipo }));
}

function gestionarMoneda(moneda) {
    const inputTasa = document.getElementById('tasa_cambio');
    if (moneda === 'EUR') {
        inputTasa.readOnly = false;
        inputTasa.style.backgroundColor = "#2d3748";
        inputTasa.style.color = "#4ade80";
        inputTasa.focus();
    } else {
        inputTasa.readOnly = true;
        inputTasa.value = "1.0000";
        inputTasa.style.backgroundColor = "#111";
        inputTasa.style.color = "#aaa";
    }
    if (typeof recalcularTotales === 'function') recalcularTotales();
}

function cancelarCompra() {
    window.location.href = "{{ url('/compras') }}";
}

// ============================================================
// BLOQUE ÚNICO DE CONTROL DE FORMULARIO
// ============================================================
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('formCompra');
    if (!form) return;

    // 1. Bloquear ENTER accidental
    form.addEventListener('keydown', function(e) {
        if (e.key === 'Enter' || e.keyCode === 13) {
            if (e.target.type !== 'submit' && e.target.tagName !== 'BUTTON') {
                e.preventDefault();
                return false;
            }
        }
    });

    // 2. LÓGICA DE GUARDADO UNIFICADA
    form.addEventListener('submit', function(e) {
        // ✨ LO PRIMERO: Detener el envío salvaje
        e.preventDefault();
        console.log("¡BOTÓN PRESIONADO!");

        // A. Validar productos mínimos y que estén seleccionados
        const filasProductos = document.querySelectorAll('#contenedorFamilias table tbody tr');
        if (filasProductos.length === 0) {
            Swal.fire({
                icon: 'error',
                title: 'Formulario Incompleto',
                text: 'Debes agregar al menos un producto a la compra.',
                background: '#1f2937', color: '#fff'
            });
            return;
        }

        let productoFaltante = false;
        filasProductos.forEach(tr => {
            const selectProd = tr.querySelector('.producto-select');
            if (selectProd && selectProd.value === '') {
                productoFaltante = true;
                selectProd.style.border = "2px solid #f87171";
            } else if (selectProd) {
                selectProd.style.border = "1px solid #ccc";
            }
        });

        if (productoFaltante) {
            Swal.fire({
                icon: 'warning',
                title: 'Producto no seleccionado',
                text: 'Asegúrate de haber seleccionado un producto válido en todas las filas. Si la lista está vacía, debes crear productos para esta empresa primero.',
                confirmButtonText: 'Revisar', confirmButtonColor: '#f59e0b',
                background: '#1f2937', color: '#fff'
            });
            return;
        }

        // B. Validar facturas múltiples si aplica
        const tipoFacturacion = document.querySelector('input[name="tipo_facturacion"]:checked').value;
        if(tipoFacturacion === 'multiple') {
             const facturasMultiples = document.querySelectorAll('.input-factura-familia');
             let faltaFactura = false;
             facturasMultiples.forEach(input => {
                 if(input.value.trim() === '') {
                     faltaFactura = true;
                     input.style.border = "2px solid #f87171";
                 } else {
                     input.style.border = "1px solid #ccc";
                 }
             });

             if(faltaFactura) {
                 Swal.fire({
                    icon: 'warning',
                    title: 'Faltan Facturas',
                    text: `Has seleccionado Facturación Múltiple. Debes colocar el número de factura en cada Calidad.`,
                    confirmButtonText: 'Revisar', confirmButtonColor: '#f59e0b',
                    background: '#1f2937', color: '#fff'
                });
                return;
             }
        }

        // C. Validar precios según moneda
        const moneda = document.querySelector('input[name="moneda"]:checked').value;
        const nombreCampo = (moneda === 'EUR') ? 'precio_kg_eur[]' : 'precio_kg_usd[]';
        const campos = document.getElementsByName(nombreCampo);
        let incompleto = false;

        for (let i = 0; i < campos.length; i++) {
            let valor = parseFloat(campos[i].value) || 0;
            if (valor <= 0) {
                incompleto = true;
                campos[i].style.border = "2px solid #f87171";
                campos[i].style.backgroundColor = "#fee2e2";
            } else {
                campos[i].style.border = "";
                campos[i].style.backgroundColor = "";
            }
        }

        if (incompleto) {
            Swal.fire({
                icon: 'warning',
                title: 'Precios Requeridos',
                text: `Faltan precios en ${moneda}. Por favor, revísalos antes de grabar.`,
                confirmButtonText: 'Revisar Datos', confirmButtonColor: '#f59e0b',
                background: '#1f2937', color: '#fff'
            });
            return;
        }

        // D. Confirmación Final
        Swal.fire({
            title: '¿Registrar Compra?',
            text: "Se afectará el inventario de Acerosal.",
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Sí, guardar',
            cancelButtonText: 'Revisar datos',
            confirmButtonColor: '#2563eb',
            background: '#1f2937', color: '#fff'
        }).then((result) => {
            if (result.isConfirmed) {
                // Deshabilitar botón para evitar doble clic
                const btnSubmit = form.querySelector('button[type="submit"]');
                btnSubmit.disabled = true;
                btnSubmit.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Procesando...';

                // ✨ ENVÍO FINAL
                form.submit();
            }
        });
    });

    // ==========================================================
    // 🔄 REFRESCAR PESO POR METRO DESDE TABLA DE PRODUCTOS
    // ==========================================================
    const urlPesosProductos = "{{ route('compras.productos.pesos') }}";
    const btnRefrescarPesos = document.getElementById('btnRefrescarPesos');

    window.refrescarPesosProductos = async function({ silencioso = false } = {}) {
        const filas = Array.from(document.querySelectorAll('#contenedorFamilias .bloque-familia tbody tr'));
        const ids = [];

        filas.forEach(tr => {
            const sel = tr.querySelector('.producto-select');
            if (sel && sel.value) {
                ids.push(sel.value);
            }
        });

        if (ids.length === 0) {
            if (!silencioso) {
                Swal.fire({
                    icon: 'info',
                    title: 'Sin productos',
                    text: 'Agrega al menos un producto para refrescar los pesos.',
                    timer: 2000,
                    showConfirmButton: false,
                    background: '#1f2937', color: '#fff'
                });
            }
            return;
        }

        const textoOriginal = btnRefrescarPesos ? btnRefrescarPesos.innerHTML : '';
        if (btnRefrescarPesos) {
            btnRefrescarPesos.disabled = true;
            btnRefrescarPesos.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Actualizando...';
        }

        try {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
                || document.querySelector('input[name="_token"]')?.value
                || '';

            const resp = await fetch(urlPesosProductos, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({ ids: [...new Set(ids)] })
            });

            if (!resp.ok) throw new Error('HTTP ' + resp.status);
            const data = await resp.json();
            const catalogo = data.productos || {};

            const cambios = [];

            filas.forEach(tr => {
                const selectP = tr.querySelector('.producto-select');
                const inputCant = tr.querySelector('[name="cantidad[]"]');
                const inputKG = tr.querySelector('[name="peso_kg[]"]');
                if (!selectP || !selectP.value || !inputCant || !inputKG) return;

                const prod = catalogo[selectP.value];
                if (!prod) return;

                const nuevoPesoLbM = parseFloat(prod.peso_lb_mts) || 0;
                const opt = selectP.options[selectP.selectedIndex];
                const pesoAnterior = opt ? parseFloat(opt.getAttribute('data-relacion') || 0) : 0;

                // Actualizar data-relacion y medidas en el <option> y fila
                if (opt) {
                    opt.setAttribute('data-relacion', nuevoPesoLbM);
                    if (prod.milimetros !== undefined) opt.setAttribute('data-mm', prod.milimetros ?? '');
                    if (prod.pulgadas !== undefined) opt.setAttribute('data-plg', prod.pulgadas ?? '');
                }
                const tdMm = tr.querySelector('.mm');
                const tdPlg = tr.querySelector('.plg');
                if (tdMm && prod.milimetros !== undefined) tdMm.value = prod.milimetros ?? '';
                if (tdPlg && prod.pulgadas !== undefined) tdPlg.value = prod.pulgadas ?? '';

                const pesoKG = parseFloat(inputKG.value) || 0;
                const cantActual = parseFloat(inputCant.value) || 0;

                if (pesoKG > 0 && nuevoPesoLbM > 0) {
                    const nuevosMetros = Math.round(((pesoKG * 2.20462262) / nuevoPesoLbM) * 10000) / 10000;
                    if (Math.abs(nuevosMetros - cantActual) > 0.0001) {
                        inputCant.value = nuevosMetros.toFixed(4);
                        inputCant.classList.add('is-auto');
                        inputCant.style.color = '#2563eb';
                        inputCant.style.backgroundColor = '#dcfce7';
                        setTimeout(() => { inputCant.style.backgroundColor = ''; }, 3000);

                        cambios.push({
                            descripcion: prod.descripcion || (opt ? opt.textContent.trim() : 'Producto #' + selectP.value),
                            cantAntes: cantActual.toFixed(4),
                            cantDespues: nuevosMetros.toFixed(4),
                            pesoAnterior: pesoAnterior.toFixed(4),
                            pesoNuevo: nuevoPesoLbM.toFixed(4)
                        });
                    }
                }
            });

            // Disparar recálculo general de compras.js
            const tasaInput = document.getElementById('tasa_cambio');
            if (tasaInput) {
                tasaInput.dispatchEvent(new Event('input', { bubbles: true }));
            }

            if (cambios.length > 0) {
                const listaHtml = cambios.map(c =>
                    `<li style="margin-bottom:6px; text-align:left;">
                        <strong>${c.descripcion}</strong><br>
                        <span style="color:#94a3b8; font-size:0.85em;">
                            Metros: <del>${c.cantAntes}</del> &rarr; <strong style="color:#4ade80;">${c.cantDespues}</strong>
                            &nbsp;|&nbsp; Peso/m: <strong>${c.pesoNuevo} lb/m</strong>
                        </span>
                    </li>`
                ).join('');

                Swal.fire({
                    icon: 'success',
                    title: `${cambios.length} ${cambios.length === 1 ? 'producto actualizado' : 'productos actualizados'}`,
                    html: `<p style="font-size:0.9em; color:#cbd5e1; margin-bottom:10px;">
                               Se recalcularon los metros con el peso por metro vigente en Productos:
                           </p>
                           <ul style="max-height:220px; overflow-y:auto; padding-left:18px; margin:0 0 10px 0;">${listaHtml}</ul>
                           <p style="font-size:0.8em; color:#fbbf24; margin:0;">
                               Recuerda presionar <strong>Guardar Borrador</strong> o <strong>Guardar Compra</strong> para conservar los cambios.
                           </p>`,
                    confirmButtonText: 'Entendido',
                    confirmButtonColor: '#0d9488',
                    background: '#1f2937', color: '#fff'
                });
            } else if (!silencioso) {
                Swal.fire({
                    icon: 'info',
                    title: 'Pesos al día',
                    text: 'Todos los productos ya coinciden con el peso por metro actual de la tabla de productos.',
                    timer: 2400,
                    showConfirmButton: false,
                    background: '#1f2937', color: '#fff'
                });
            }
        } catch (err) {
            console.error('Error refrescando pesos:', err);
            if (!silencioso) {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'No se pudieron consultar los pesos actualizados.',
                    background: '#1f2937', color: '#fff'
                });
            }
        } finally {
            if (btnRefrescarPesos) {
                btnRefrescarPesos.disabled = false;
                btnRefrescarPesos.innerHTML = textoOriginal;
            }
        }
    };

    if (btnRefrescarPesos) {
        btnRefrescarPesos.addEventListener('click', () => {
            window.refrescarPesosProductos({ silencioso: false });
        });
    }

    // Al retomar un borrador, verificar automáticamente si algún producto cambió de peso_lb_mts
    if (window.serverDraftJson && document.getElementById('id_borrador')?.value) {
        let intentos = 0;
        const esperarRestauracion = setInterval(() => {
            intentos++;
            const btnRestaurar = document.getElementById('btnRestaurarBorrador');
            const hayFilas = document.querySelectorAll('#contenedorFamilias .bloque-familia tbody tr').length > 0;

            if (hayFilas && (!btnRestaurar || !btnRestaurar.disabled)) {
                clearInterval(esperarRestauracion);
                setTimeout(() => {
                    window.refrescarPesosProductos({ silencioso: true });
                }, 400);
            } else if (intentos > 40) {
                clearInterval(esperarRestauracion);
            }
        }, 250);
    }
});
</script>
@endsection
