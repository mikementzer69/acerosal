@extends('layouts.app')

<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
@section('content')
<style>
    /* Aplicamos el mismo ancho a ambos contenedores para que luzcan alineados */
    .ajuste-wrapper,
    .card-detalle-pieza {
        background: #1f2a3a;
        padding: 25px;
        border-radius: 12px;
        box-shadow: 0 8px 20px rgba(0,0,0,0.4);
        color: #e8edf5;
        margin-bottom: 30px;

        /* AJUSTE DE ANCHO: 1300px lo hace "menos angosto" y más imponente */
        max-width: 1300px;
        margin-left: auto !important;
        margin-right: auto !important;
    }

    .card-detalle-pieza {
        background: #27354a;
        border: 1px solid #3b4b61;
        display: none; /* Se activa por JS */
    }

    .input-dark {
        background: #2d3a4f !important;
        border: 1px solid #3b82f6 !important;
        color: white !important;
        padding: 12px 15px !important; /* Un poco más de aire interno */
        border-radius: 8px !important;
        width: 100%;
        height: 48px; /* Altura más profesional */
    }

    .input-dark:focus {
        border-color: #60a5fa !important;
        box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.4) !important;
    }
/* Ajuste de Select2 para el tema oscuro de Acerosal */
.select2-container--default .select2-selection--single {
    background-color: #2d3a4f !important;
    border: 1px solid #3b82f6 !important;
    height: 48px !important;
    color: white !important;
}

.select2-container--default .select2-selection--single .select2-selection__rendered {
    color: white !important;
    line-height: 48px !important;
}

.select2-container--default .select2-selection--single .select2-selection__arrow {
    height: 46px !important;
}

.select2-dropdown {
    background-color: #2d3a4f !important;
    border: 1px solid #3b82f6 !important;
    color: white !important;
}

.select2-search__field {
    background-color: #1f2a3a !important;
    color: white !important;
    border: 1px solid #3b4b61 !important;
}

/* ===== COMBOBOX ESTILO CRM (Ajuste de Inventario) ===== */
.aj-cb-grid {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 1.4fr);
    gap: 16px;
    align-items: flex-end;
    margin-bottom: 16px;
}
.aj-cb-grid-bottom {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
    gap: 16px;
    align-items: flex-end;
}
@media (max-width: 900px) {
    .aj-cb-grid, .aj-cb-grid-bottom {
        grid-template-columns: minmax(0, 1fr);
    }
}
.aj-cb-box,
.aj-cb-box *,
.aj-cb-box *::before,
.aj-cb-box *::after {
    box-sizing: border-box !important;
}
.aj-cb-col {
    display: flex;
    flex-direction: column;
    min-width: 0;
}
.aj-cb-lbl {
    display: flex !important;
    align-items: center;
    justify-content: space-between;
    gap: 6px;
    margin-bottom: 6px !important;
    color: #38bdf8 !important;
    font-size: 12px !important;
    font-weight: 700 !important;
    text-transform: uppercase;
    letter-spacing: 0.4px;
}
.aj-cb-cuenta {
    font-size: 11px;
    color: #94a3b8;
    font-weight: 400;
    font-family: monospace;
    text-transform: none;
    white-space: nowrap;
}
.aj-cb-filtros {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
    gap: 8px;
    margin-bottom: 8px;
    min-width: 0;
}
.aj-cb-filtro {
    position: relative;
    min-width: 0;
}
.aj-cb-filtro span {
    position: absolute;
    left: 10px;
    top: 0;
    bottom: 0;
    display: flex;
    align-items: center;
    font-size: 10px;
    font-weight: 700;
    pointer-events: none;
    z-index: 1;
}
.aj-cb-mm span { color: #34d399; }
.aj-cb-plg span { color: #fbbf24; }
.aj-cb-filtro input {
    width: 100%;
    min-width: 0;
    height: 36px;
    background: #0f172a !important;
    border-radius: 8px !important;
    color: #f8fafc !important;
    font-size: 12px;
    outline: none;
    padding: 4px 8px 4px 36px !important;
}
.aj-cb-mm input { border: 1px solid #059669 !important; }
.aj-cb-plg input { border: 1px solid #d97706 !important; }
.aj-cb-wrap {
    position: relative;
    width: 100%;
    min-width: 0;
}
.aj-cb-icono {
    position: absolute;
    left: 12px;
    top: 0;
    height: 46px;
    display: flex;
    align-items: center;
    font-size: 12px;
    color: #64748b;
    pointer-events: none;
    z-index: 1;
}
.aj-cb-input {
    width: 100% !important;
    min-width: 0 !important;
    height: 46px !important;
    padding: 8px 58px 8px 34px !important;
    background: #0f172a !important;
    border: 1px solid #475569 !important;
    border-radius: 8px !important;
    color: #f8fafc !important;
    font-size: 13.5px !important;
    outline: none;
    cursor: text;
    transition: border-color .2s, box-shadow .2s;
}
.aj-cb-input:focus {
    border-color: #38bdf8 !important;
    box-shadow: 0 0 0 3px rgba(56, 189, 248, 0.25) !important;
}
.aj-cb-input.aj-cb-sel {
    border-color: #38bdf8 !important;
    font-weight: 700;
}
.aj-cb-btn {
    position: absolute;
    top: 0;
    height: 46px;
    width: 26px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: transparent !important;
    border: none !important;
    color: #94a3b8;
    cursor: pointer;
    padding: 0 !important;
    z-index: 2;
}
.aj-cb-btn:hover { color: #f8fafc; }
.aj-cb-limpiar { right: 30px; }
.aj-cb-toggle { right: 4px; }
.aj-cb-chevron { font-size: 12px; transition: transform .15s; }
.aj-cb-chevron.abierto { transform: rotate(180deg); color: #38bdf8; }
.aj-cb-lista {
    position: absolute;
    left: 0;
    right: 0;
    top: 50px;
    background: #fff;
    border: 1px solid #cbd5e1;
    border-radius: 12px;
    box-shadow: 0 18px 40px rgba(0, 0, 0, .45);
    z-index: 1050;
    max-height: 290px;
    overflow-y: auto;
    min-width: 100%;
}
.aj-cb-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    width: 100%;
    text-align: left;
    padding: 9px 14px;
    background: #fff !important;
    border: none !important;
    border-bottom: 1px solid #f1f5f9 !important;
    cursor: pointer;
    color: #1e293b !important;
    border-radius: 0 !important;
}
.aj-cb-item.sel { background: #eff6ff !important; }
.aj-cb-item.hl { background: #2563eb !important; color: #fff !important; }
.aj-cb-item-titulo { font-size: 12.5px; font-weight: 700; }
.aj-cb-item-sub { font-size: 11px; margin-top: 2px; color: #64748b; }
.aj-cb-item.hl .aj-cb-item-sub { color: #dbeafe; }
.aj-cb-code-pill {
    font-family: monospace;
    font-size: 10px;
    padding: 1px 6px;
    border-radius: 4px;
    background: #f1f5f9;
    color: #475569;
    margin-left: 6px;
}
.aj-cb-item.hl .aj-cb-code-pill { background: rgba(255,255,255,.22); color: #fff; }
.aj-cb-color-dot { width: 10px; height: 10px; border-radius: 999px; border: 1px solid rgba(0,0,0,.18); flex-shrink: 0; display: inline-block; }
.aj-cb-badge {
    flex-shrink: 0;
    padding: 2px 9px;
    border-radius: 999px;
    font-size: 10px;
    font-weight: 700;
    font-family: monospace;
    background: #d1fae5;
    color: #065f46;
    border: 1px solid #a7f3d0;
    white-space: nowrap;
}
.aj-cb-badge.sin {
    background: #ffe4e6;
    color: #be123c;
    border-color: #fecdd3;
    font-family: Arial, sans-serif;
}
.aj-cb-item.hl .aj-cb-badge { background: #34d399; color: #022c22; border-color: #34d399; }
.aj-cb-item.hl .aj-cb-badge.sin { background: #f43f5e; color: #fff; border-color: #f43f5e; }
.aj-cb-vacio { padding: 16px; text-align: center; font-size: 12px; color: #64748b; }

</style>


<div class="container-fluid">
    <div class="ajuste-wrapper">
        <h3><i class="fa-solid fa-layer-group"></i> Localizador de Inventario</h3>
        <p class="text-muted"><i class="fa-solid fa-circle-info"></i> Selecciona la pieza navegando por la jerarquía o escanea el código.</p>

        {{-- 1. BUSCADOR JERÁRQUICO ESTILO CRM --}}
        <div class="aj-cb-box">
            <div class="aj-cb-grid">
                <div class="aj-cb-col">
                    <label class="aj-cb-lbl">
                        <span><i class="fa-solid fa-sitemap"></i> 1. Calidad / Familia (Opcional)</span>
                        <span id="afCuenta" class="aj-cb-cuenta">{{ count($familias ?? []) }} calidad(es)</span>
                    </label>
                    <div class="aj-cb-wrap" id="afWrap">
                        <i class="fa-solid fa-magnifying-glass aj-cb-icono"></i>
                        <input type="text" id="afBuscar" class="aj-cb-input" autocomplete="off"
                               placeholder="Filtrar por calidad (ej. K-500, 4140, 1045)...">
                        <button type="button" id="afLimpiar" class="aj-cb-btn aj-cb-limpiar" style="display:none;" title="Limpiar calidad">
                            <i class="fa-solid fa-circle-xmark"></i>
                        </button>
                        <button type="button" id="afToggle" class="aj-cb-btn aj-cb-toggle" title="Mostrar calidades">
                            <i class="fa-solid fa-chevron-down aj-cb-chevron" id="afChevron"></i>
                        </button>
                        <div id="afLista" class="aj-cb-lista" style="display:none;"></div>
                    </div>
                    <input type="hidden" id="ajFamiliaId" value="">
                </div>

                <div class="aj-cb-col">
                    <label class="aj-cb-lbl">
                        <span><i class="fa-solid fa-box"></i> 2. Medida / Producto</span>
                        <span id="apCuenta" class="aj-cb-cuenta">{{ count($productos) }} medida(s)</span>
                    </label>
                    <div class="aj-cb-filtros">
                        <div class="aj-cb-filtro aj-cb-mm">
                            <span>MM</span>
                            <input type="text" id="apFiltroMm" placeholder="Filtrar mm (ej. 25, 50)" autocomplete="off">
                        </div>
                        <div class="aj-cb-filtro aj-cb-plg">
                            <span>PLG</span>
                            <input type="text" id="apFiltroPlg" placeholder="Filtrar plg (ej. 1, 1 1/2)" autocomplete="off">
                        </div>
                    </div>
                    <div class="aj-cb-wrap" id="apWrap">
                        <i class="fa-solid fa-magnifying-glass aj-cb-icono"></i>
                        <input type="text" id="apBuscar" class="aj-cb-input" autocomplete="off"
                               placeholder="Buscar y seleccionar medida, código o descripción...">
                        <button type="button" id="apLimpiar" class="aj-cb-btn aj-cb-limpiar" style="display:none;" title="Limpiar producto">
                            <i class="fa-solid fa-circle-xmark"></i>
                        </button>
                        <button type="button" id="apToggle" class="aj-cb-btn aj-cb-toggle" title="Mostrar productos">
                            <i class="fa-solid fa-chevron-down aj-cb-chevron" id="apChevron"></i>
                        </button>
                        <div id="apLista" class="aj-cb-lista" style="display:none;"></div>
                    </div>

                    {{-- Select original oculto e intacto para compatibilidad 100% con toda la lógica interna --}}
                    <select id="selectProducto" style="display:none;" onchange="cargarLotes(this.value)">
                        <option value="">-- Buscar Producto --</option>
                        @foreach($productos as $p)
                            <option value="{{ $p->id_producto }}" data-factor="{{ $p->peso_lb_mts ?? 0 }}">
                                {{ $p->codigo }} - {{ $p->descripcion }}
                                ({{ number_format((float)($p->milimetros ?? 0), 2) }}mm / {{ number_format((float)($p->pulgadas ?? 0), 3) }}" )
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="aj-cb-grid-bottom">
                <div class="aj-cb-col">
                    <label class="aj-cb-lbl"><span><i class="fa-solid fa-boxes-stacked"></i> 3. Lote</span></label>
                    <select id="selectLote" class="input-dark" onchange="cargarPiezas(this.value)" disabled>
                        <option value="">-- Seleccione Producto --</option>
                    </select>
                </div>
                <div class="aj-cb-col">
                    <label class="aj-cb-lbl"><span><i class="fa-solid fa-barcode"></i> 4. Pieza</span></label>
                    <select id="selectPieza" class="input-dark" onchange="obtenerDetallePieza(this.value)" disabled>
                        <option value="">-- Seleccione Lote --</option>
                    </select>
                </div>
            </div>
        </div>

        <div class="row mt-4 pt-3" style="border-top: 1px solid #2d3a4f;">
            <div class="col-md-12 text-center">
                <span>O escanea directamente:</span>
                <input type="text" id="codigoBusqueda" class="input-dark" style="width: 250px; display: inline-block; margin: 0 10px;" placeholder="Código de pieza...">
                <button type="button" class="btn-ajuste-pro" onclick="buscarPieza()"><i class="fa-solid fa-search"></i> BUSCAR</button>
            </div>
        </div>
    </div>

    {{-- 2. FORMULARIO DE AJUSTE (ÚNICO Y CONSOLIDADO) --}}
  {{-- CARD DE AJUSTE RECONFIGURADO --}}

<div id="cardDetalle" class="card-detalle-pieza" style="display:none; background: #27354a; border: 1px solid #3b4b61; border-radius: 12px; padding: 30px; margin-top: 25px; box-shadow: 0 10px 25px rgba(0,0,0,0.3);">
    <div style="border-bottom: 2px solid #3b4b61; padding-bottom: 15px; margin-bottom: 25px; display: flex; justify-content: space-between; align-items: center; gap: 16px; flex-wrap: wrap;">
        <div>
            <h4 id="txtProducto" style="color: #60a5fa; margin: 0; font-weight: bold; font-size: 1.4rem;">---</h4>
            <small id="txtCodigo" style="color: #94a3b8; font-size: 0.9rem;">Pieza: ---</small>
        </div>
        <div style="display: flex; gap: 12px;">
            <div style="background: #1e3a8a; padding: 10px 20px; border-radius: 10px; border: 1px solid #3b82f6; text-align: center;">
                <span style="display: block; font-size: 0.75rem; color: #bfdbfe; text-transform: uppercase; letter-spacing: 1px;">Stock Actual</span>
                <strong style="font-size: 1.4rem; color: #fff;"><span id="valStockActual">0.0000</span> <small>mts</small></strong>
            </div>
            <div style="background: #1e293b; padding: 10px 20px; border-radius: 10px; border: 1px solid #475569; text-align: center;">
                <span style="display: block; font-size: 0.75rem; color: #cbd5e1; text-transform: uppercase; letter-spacing: 1px;">Peso Actual</span>
                <strong style="font-size: 1.4rem; color: #e2e8f0;"><span id="valPesoActual">0.0000</span> <small>lbs</small></strong>
            </div>
        </div>
    </div>

 <form id="formAjusteActual" style="max-width: 850px; margin: 0 auto;">
    @csrf
    <input type="hidden" name="id_pieza" id="id_pieza_hidden">
    <input type="hidden" name="id_lote" id="id_lote_hidden">
    <input type="hidden" id="factor_peso_hidden" value="0">
    <input type="hidden" id="stock_actual_exacto_hidden" value="0">
    <input type="hidden" id="peso_actual_exacto_hidden" value="0">
    <input type="hidden" id="codigo_pieza_hidden" value="">

    <div id="bannerModoAjuste" style="display:none; padding: 12px 16px; border-radius: 8px; margin-bottom: 20px; font-size: 0.9rem; line-height: 1.45;"></div>

    <div style="display: grid; grid-template-columns: 1fr 240px; gap: 40px; margin-bottom: 25px;">
        <div>
            <label style="color: #94a3b8; font-weight: 600; margin-bottom: 8px; display: block;">Tipo de Ajuste</label>
            <select name="tipo_ajuste" id="tipo_ajuste" class="input-dark" style="height: 50px;" onchange="actualizarModoAjuste()">
                <option value="REAJUSTE_MEDIDA" style="color: #38bdf8; font-weight: bold;">REAJUSTE DE MEDIDA (Corregir tamaño real / Entrada o Salida)</option>
                <option value="REINGRESO" style="color: #fbbf24; font-weight: bold;">REINGRESO (Crear pieza nueva / Sobrante de corte)</option>
                <option value="ELIMINAR_PIEZA" style="color: #f87171; font-weight: bold;">ELIMINAR PIEZA COMPLETA (Borrar pieza y descontar stock)</option>
            </select>

            <div id="boxCorregirInicial" style="margin-top: 15px; padding: 12px 14px; background: #1e293b; border: 1px solid #38bdf8; border-radius: 8px;">
                <label style="display: flex; align-items: flex-start; gap: 10px; cursor: pointer; margin: 0; color: #e0f2fe; font-size: 0.9rem;">
                    <input type="checkbox" name="corregir_inicial" id="chkCorregirInicial" value="1" style="margin-top: 3px; width: 18px; height: 18px; accent-color: #38bdf8; flex-shrink: 0;">
                    <span>
                        <strong>Corregir medida inicial de ingreso (Compra)</strong><br>
                        <small style="color: #94a3b8;">Marcar solo por error de digitación al ingresar la compra (actualiza también los Metros Físicos del Excel de Compras).</small>
                    </span>
                </label>
            </div>

            <div style="margin-top: 20px;">
                <label style="color: #94a3b8; font-weight: 600; margin-bottom: 8px; display: block;">Motivo del Ajuste</label>
                <textarea name="motivo" id="txtMotivo" class="input-dark"
                          style="height: 125px; resize: none;"
                          required placeholder="Describa el motivo (mínimo 10 caracteres)..."></textarea>
            </div>
        </div>

        <div style="display: flex; flex-direction: column; gap: 20px;">
            <div>
                <label id="lblMetrosAjuste" style="color: #fbbf24; font-weight: 600; margin-bottom: 8px; display: block;">Nueva medida real (mts)</label>
                <input type="number" name="cantidad" id="in_metros" step="0.0001" min="0" class="input-dark"
                       style="text-align: right; font-weight: bold; font-size: 1.2rem; border-color: #fbbf24 !important;"
                       placeholder="0.0000" required oninput="calcularPesoAutomatico()">
                <div id="resumenDiferencia" style="display:none; margin-top: 8px; font-size: 0.85rem; padding: 8px 10px; border-radius: 6px; background: #1e293b; border: 1px solid #38bdf8; color: #e0f2fe;"></div>
            </div>

            <div style="background: #1e3a8a33; padding: 15px; border-radius: 10px; border: 1px dashed #3b82f6;">
                <label id="lblPesoAjuste" style="color: #60a5fa; font-weight: 600; margin-bottom: 8px; display: block; font-size: 0.85rem;">Peso Proyectado (lbs)</label>
                <input type="text" id="in_peso_ajuste" class="input-dark"
                       style="background: #1a2533; border: none !important; text-align: right; font-weight: bold; font-size: 1.2rem; padding: 0 !important; height: auto !important;"
                       readonly value="0.0000">
            </div>
        </div>
    </div>

    <div style="border-top: 1px solid #3b4b61; margin-top: 20px; padding-top: 25px; text-align: center;">
        <button type="submit" id="btnGuardarAjuste" class="btn-ajuste-pro"
                style="width: 100%; max-width: 420px; padding: 15px; background: #059669; border-radius: 10px; font-size: 1.1rem; color: #fff; border: none; cursor: pointer; font-weight: 700;">
            <i class="fa-solid fa-shield-check"></i> GUARDAR AJUSTE DE STOCK
        </button>
    </div>
</form>
</div>
</div>

{{-- SCRIPTS CONSOLIDADOS SIN DUPLICADOS --}}
<script>

function llenarCardAjuste(p) {
    document.getElementById('cardDetalle').style.display = 'block';
    document.getElementById('id_lote_hidden').value = p.id_lote || '';
    document.getElementById('id_pieza_hidden').value = p.id_pieza || '';
    document.getElementById('codigo_pieza_hidden').value = p.codigo || '';

    let factorRecibido = p.peso_lb_mts ? parseFloat(p.peso_lb_mts) : 0;
    if (factorRecibido <= 0 && p.relacion_cantidad_peso) {
        factorRecibido = parseFloat(p.relacion_cantidad_peso) || 0;
    }
    document.getElementById('factor_peso_hidden').value = factorRecibido;

    const stockActual = parseFloat(p.cantidad_metros_actual) || 0;
    const pesoActual = parseFloat(p.peso_libras_actual) || 0;
    document.getElementById('stock_actual_exacto_hidden').value = stockActual;
    document.getElementById('peso_actual_exacto_hidden').value = pesoActual;

    // Datos visuales
    document.getElementById('txtProducto').innerText = p.nombre_producto || 'Producto';
    const loteTxt = p.codigo_lote ? ` | Lote: ${p.codigo_lote}` : '';
    document.getElementById('txtCodigo').innerText = `Pieza: ${p.codigo || '---'}${loteTxt} | Factor: ${factorRecibido.toFixed(4)} lb/m`;
    document.getElementById('valStockActual').innerText = stockActual.toFixed(4);
    document.getElementById('valPesoActual').innerText = pesoActual.toFixed(4);

    // Si estaba en REINGRESO al cambiar a pieza existente, volvemos a REAJUSTE_MEDIDA por defecto
    const selTipo = document.getElementById('tipo_ajuste');
    if (selTipo.value === 'REINGRESO') {
        selTipo.value = 'REAJUSTE_MEDIDA';
    }

    document.getElementById('chkCorregirInicial').checked = false;
    document.getElementById('in_metros').value = '';
    document.getElementById('in_peso_ajuste').value = '0.0000';
    actualizarModoAjuste();
}

function actualizarModoAjuste() {
    const modo = document.getElementById('tipo_ajuste').value;
    const inMetros = document.getElementById('in_metros');
    const lblMetros = document.getElementById('lblMetrosAjuste');
    const lblPeso = document.getElementById('lblPesoAjuste');
    const banner = document.getElementById('bannerModoAjuste');
    const btn = document.getElementById('btnGuardarAjuste');
    const resumenDif = document.getElementById('resumenDiferencia');
    const boxInicial = document.getElementById('boxCorregirInicial');
    const stockActual = parseFloat(document.getElementById('stock_actual_exacto_hidden').value) || 0;
    const pesoActual = parseFloat(document.getElementById('peso_actual_exacto_hidden').value) || 0;
    const codigoPieza = document.getElementById('codigo_pieza_hidden').value || 'seleccionada';

    const veniaDeEliminar = inMetros.readOnly;
    inMetros.readOnly = false;
    inMetros.required = true;
    inMetros.setAttribute('min', '0.0001');
    inMetros.style.opacity = '1';
    if (veniaDeEliminar && modo !== 'ELIMINAR_PIEZA') {
        inMetros.value = '';
    }
    resumenDif.style.display = 'none';
    banner.style.display = 'none';
    boxInicial.style.display = 'none';

    if (modo === 'REAJUSTE_MEDIDA') {
        lblMetros.innerText = 'Nueva medida real (mts)';
        lblPeso.innerText = 'Diferencia de Peso (lbs)';
        inMetros.setAttribute('min', '0');
        boxInicial.style.display = 'block';
        banner.style.display = 'block';
        banner.style.background = '#0c4a6e';
        banner.style.border = '1px solid #38bdf8';
        banner.style.color = '#e0f2fe';
        banner.innerHTML = `<i class="fa-solid fa-ruler-horizontal"></i> <strong>Reajuste de Medida:</strong> Ingresa la <strong>medida real final</strong> de la pieza <strong>${codigoPieza}</strong> (si es mayor genera entrada; si es menor genera salida; si pones <strong>0</strong> la pieza queda finalizada). No crea pieza nueva; actualiza la pieza, el lote, el producto y registra la diferencia exacta en Kardex.`;
        btn.style.background = '#0284c7';
        btn.innerHTML = '<i class="fa-solid fa-ruler-combined"></i> GUARDAR REAJUSTE DE MEDIDA';
    } else if (modo === 'ELIMINAR_PIEZA') {
        lblMetros.innerText = 'Metros a descontar (Pieza completa)';
        lblPeso.innerText = 'Peso a descontar (lbs)';
        inMetros.value = stockActual.toFixed(4);
        inMetros.readOnly = true;
        inMetros.required = false;
        inMetros.removeAttribute('min');
        inMetros.style.opacity = '0.8';
        banner.style.display = 'block';
        banner.style.background = '#7f1d1d';
        banner.style.border = '1px solid #f87171';
        banner.style.color = '#fee2e2';
        banner.innerHTML = `<i class="fa-solid fa-triangle-exclamation"></i> <strong>Eliminar Pieza Completa:</strong> Se eliminará la pieza <strong>${codigoPieza}</strong> y se descontarán <strong>${stockActual.toFixed(4)} m</strong>, <strong>${pesoActual.toFixed(4)} lb</strong> y <strong>1 pieza</strong> del lote, producto y Kardex.`;
        btn.style.background = '#dc2626';
        btn.innerHTML = '<i class="fa-solid fa-trash-can"></i> ELIMINAR PIEZA COMPLETA';
    } else if (modo === 'REINGRESO') {
        lblMetros.innerText = 'Metros de la nueva pieza';
        lblPeso.innerText = 'Peso Nueva Pieza (lbs)';
        banner.style.display = 'block';
        banner.style.background = '#78350f';
        banner.style.border = '1px solid #fbbf24';
        banner.style.color = '#fef3c7';
        banner.innerHTML = `<i class="fa-solid fa-plus-circle"></i> <strong>Reingreso:</strong> Se creará una <strong>pieza nueva</strong> dentro del lote seleccionado y se sumarán sus metros, libras y conteo de piezas.`;
        btn.style.background = '#d97706';
        btn.innerHTML = '<i class="fa-solid fa-plus"></i> REGISTRAR NUEVA PIEZA';
    }

    calcularPesoAutomatico();
}

function calcularPesoAutomatico() {
    const modo = document.getElementById('tipo_ajuste').value;
    const rawVal = document.getElementById('in_metros').value.trim();
    const metros = parseFloat(rawVal);
    const factor = parseFloat(document.getElementById('factor_peso_hidden').value) || 0;
    const stockActual = parseFloat(document.getElementById('stock_actual_exacto_hidden').value) || 0;
    const pesoActual = parseFloat(document.getElementById('peso_actual_exacto_hidden').value) || 0;
    const resumenDif = document.getElementById('resumenDiferencia');

    if (modo === 'ELIMINAR_PIEZA') {
        document.getElementById('in_peso_ajuste').value = (-pesoActual).toFixed(4);
        resumenDif.style.display = 'none';
        return;
    }

    if (modo === 'REAJUSTE_MEDIDA') {
        if (rawVal !== '' && !isNaN(metros) && metros >= 0) {
            const esCero = metros <= 0.0001;
            const nuevaMed = esCero ? 0 : metros;
            const difMetros = nuevaMed - stockActual;
            const difPeso = esCero ? -pesoActual : (difMetros * factor);
            const signo = difMetros >= 0 ? '+' : '';
            const tipoMov = difMetros > 0.0001 ? 'ENTRADA' : (difMetros < -0.0001 ? 'SALIDA' : 'SIN CAMBIO');
            const notaCero = esCero ? '<br><span style="color:#fbbf24;">La pieza se marcará como finalizada en 0.</span>' : '';
            document.getElementById('in_peso_ajuste').value = `${signo}${difPeso.toFixed(4)}`;
            resumenDif.style.display = 'block';
            resumenDif.innerHTML = `Actual: <strong>${stockActual.toFixed(4)} m</strong> &rarr; Nueva: <strong>${nuevaMed.toFixed(4)} m</strong><br>Diferencia (${tipoMov}): <strong>${signo}${difMetros.toFixed(4)} m</strong> (${signo}${difPeso.toFixed(4)} lb)${notaCero}`;
        } else {
            document.getElementById('in_peso_ajuste').value = '0.0000';
            resumenDif.style.display = 'none';
        }
        return;
    }

    const resultado = (isNaN(metros) ? 0 : metros) * factor;
    document.getElementById('in_peso_ajuste').value = resultado.toFixed(4);
    resumenDif.style.display = 'none';
}

function cargarLotes(idProducto) {
    if(!idProducto) return;
    const selLote = document.getElementById('selectLote');
    const selPieza = document.getElementById('selectPieza');
    selLote.disabled = true;
    selPieza.disabled = true;
    selPieza.innerHTML = '<option value="">-- Seleccione Lote --</option>';
    document.getElementById('cardDetalle').style.display = 'none';
    selLote.innerHTML = '<option>Cargando...</option>';

    fetch(`/inventario/ajustes/lotes/${idProducto}`)
        .then(res => res.json())
        .then(data => {
            selLote.innerHTML = '<option value="">-- Seleccione Lote --</option>';
            data.forEach(l => selLote.innerHTML += `<option value="${l.id_lote}">${l.codigo} (${l.fecha_ingreso})</option>`);
            selLote.disabled = false;
        });
}

function cargarPiezas(idLote) {
    if(!idLote) return;

    document.getElementById('id_lote_hidden').value = idLote;

    const selPieza = document.getElementById('selectPieza');
    selPieza.disabled = true;

    fetch(`/inventario/ajustes/piezas/${idLote}`)
        .then(res => res.json())
        .then(data => {
            selPieza.innerHTML = '<option value="">-- Seleccione Pieza --</option>';

            data.forEach(p => {
                selPieza.innerHTML += `<option value="${p.id_pieza}">${p.codigo} [${parseFloat(p.cantidad_metros_actual).toFixed(4)} mts]</option>`;
            });

            selPieza.innerHTML += `<option value="NUEVA" style="background: #1e3a8a; color: #fbbf24; font-weight: bold;">[+] REGISTRAR COMO PIEZA NUEVA</option>`;

            selPieza.disabled = false;
        });
}

function obtenerDetallePieza(idPieza) {
    const card = document.getElementById('cardDetalle');
    const tipoAjuste = document.getElementById('tipo_ajuste');

    if (idPieza === 'NUEVA') {
        card.style.display = 'block';
        tipoAjuste.value = 'REINGRESO';

        const prodOpt = document.querySelector('#selectProducto option:checked');
        const factorProd = prodOpt ? (parseFloat(prodOpt.dataset.factor) || 0) : 0;

        document.getElementById('id_pieza_hidden').value = '';
        document.getElementById('codigo_pieza_hidden').value = '';
        document.getElementById('stock_actual_exacto_hidden').value = '0';
        document.getElementById('peso_actual_exacto_hidden').value = '0';
        document.getElementById('txtProducto').innerText = prodOpt ? prodOpt.text.trim() : 'Producto';
        document.getElementById('txtCodigo').innerText = `GENERANDO NUEVA PIEZA... | Factor: ${factorProd.toFixed(4)} lb/m`;
        document.getElementById('valStockActual').innerText = '0.0000';
        document.getElementById('valPesoActual').innerText = '0.0000';
        document.getElementById('factor_peso_hidden').value = factorProd;
        document.getElementById('in_metros').value = '';

        actualizarModoAjuste();
        document.getElementById('in_metros').focus();
        return;
    }

    if(!idPieza) {
        card.style.display = 'none';
        return;
    }
    fetch("{{ route('inventario.ajuste.buscar') }}?id_pieza=" + encodeURIComponent(idPieza))
        .then(res => res.json())
        .then(res => res.status === 'success' ? llenarCardAjuste(res.data) : alert(res.message));
}

function buscarPieza() {
    const codigo = document.getElementById('codigoBusqueda').value.trim();
    if(!codigo) return;
    fetch("{{ route('inventario.ajuste.buscar') }}?codigo=" + encodeURIComponent(codigo))
        .then(res => res.json())
        .then(res => res.status === 'success' ? llenarCardAjuste(res.data) : alert(res.message));
}

document.getElementById('formAjusteActual').addEventListener('submit', function(e) {
    e.preventDefault();

    const btn = document.getElementById('btnGuardarAjuste');
    const tipoAjuste = document.getElementById('tipo_ajuste').value;
    const idPieza = document.getElementById('id_pieza_hidden').value;
    const idLote = document.getElementById('id_lote_hidden').value;
    const rawMetros = document.getElementById('in_metros').value.trim();
    const metrosIngresados = parseFloat(rawMetros);
    const stockActual = parseFloat(document.getElementById('stock_actual_exacto_hidden').value) || 0;
    const pesoActual = parseFloat(document.getElementById('peso_actual_exacto_hidden').value) || 0;
    const codigoPieza = document.getElementById('codigo_pieza_hidden').value || '';
    const motivo = document.getElementById('txtMotivo').value.trim();

    if (tipoAjuste === 'REINGRESO') {
        if (!idLote) {
            alert('⚠️ Debe seleccionar un lote para registrar la nueva pieza.');
            return;
        }
        if (rawMetros === '' || isNaN(metrosIngresados) || metrosIngresados <= 0) {
            alert('⚠️ Ingrese una cantidad de metros válida mayor a 0.');
            return;
        }
    } else {
        if (!idPieza) {
            alert('⚠️ Debe seleccionar una pieza existente para este tipo de ajuste.');
            return;
        }
    }

    if (tipoAjuste === 'REAJUSTE_MEDIDA') {
        if (rawMetros === '' || isNaN(metrosIngresados) || metrosIngresados < 0) {
            alert('⚠️ Ingrese la nueva medida real de la pieza (0 o mayor).');
            return;
        }
        if (Math.abs(metrosIngresados - stockActual) < 0.0001) {
            alert('⚠️ La nueva medida es igual al metraje actual de la pieza (' + stockActual.toFixed(4) + ' m).');
            return;
        }
    }

    if (motivo.length < 10) {
        alert('📝 El motivo del ajuste es muy corto. Por favor, describe mejor por qué estás realizando este cambio (mínimo 10 caracteres).');
        return;
    }

    if (tipoAjuste === 'REAJUSTE_MEDIDA' && metrosIngresados <= 0.0001) {
        const okCero = confirm(`¿Está seguro de dejar la pieza ${codigoPieza} en 0.0000 m?\n\nLa pieza se marcará como finalizada y se descontarán ${stockActual.toFixed(4)} m y ${pesoActual.toFixed(4)} lb del stock y Kardex.`);
        if (!okCero) return;
    }

    if (tipoAjuste === 'ELIMINAR_PIEZA') {
        const ok = confirm(`¿Está seguro de ELIMINAR por completo la pieza ${codigoPieza}?\n\nSe descontarán ${stockActual.toFixed(4)} m y ${pesoActual.toFixed(4)} lb del lote, del producto y se registrará la salida en Kardex.`);
        if (!ok) return;
    }

    btn.disabled = true;
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> PROCESANDO...';

    const url = (tipoAjuste === 'REINGRESO')
        ? "{{ route('inventario.reingreso.store') }}"
        : "{{ route('inventario.ajuste.store') }}";

    fetch(url, {
        method: 'POST',
        body: new FormData(this),
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(res => res.json())
    .then(data => {
        if (data.status === 'success') {
            alert('✅ ' + data.message);
            location.reload();
        } else {
            alert('❌ ' + (data.message || 'Ocurrió un error al procesar el ajuste.'));
            btn.disabled = false;
            actualizarModoAjuste();
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('❌ Error de conexión. Intenta de nuevo.');
        btn.disabled = false;
        actualizarModoAjuste();
    });
});

$(document).ready(function() {
    document.getElementById('codigoBusqueda').addEventListener('keydown', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            buscarPieza();
        }
    });
});
</script>

@php
    $familiasAjusteJson = collect($familias ?? [])->map(function ($f) {
        return [
            'id_familia' => (int) $f->id_familia,
            'nombre' => (string) ($f->nombre ?? ''),
            'codigo' => (string) ($f->codigo ?? ''),
            'descripcion' => (string) ($f->descripcion ?? ''),
            'detalle_color' => (string) ($f->detalle_color ?? ''),
        ];
    })->values();

    $productosAjusteJson = collect($productos ?? [])->map(function ($p) {
        return [
            'id_producto' => (int) $p->id_producto,
            'id_familia' => (int) ($p->id_familia ?? 0),
            'codigo' => (string) ($p->codigo ?? ''),
            'descripcion' => (string) ($p->descripcion ?? ''),
            'milimetros' => $p->milimetros ?? '',
            'pulgadas' => $p->pulgadas ?? '',
            'peso_lb_mts' => (float) ($p->peso_lb_mts ?? 0),
            'metros_disponibles' => (float) ($p->metros_disponibles ?? 0),
        ];
    })->values();
@endphp

<script>
// =====================================================================
// BUSCADOR COMBOBOX ESTILO CRM (Ajuste de Inventario — sin alterar lógica)
// =====================================================================
(function() {
    function norm(s) {
        return String(s ?? '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/\s+/g, ' ').trim();
    }
    function compact(s) {
        return norm(s).replace(/[^a-z0-9]/g, '');
    }
    function esc(s) {
        return String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    }

    document.addEventListener('DOMContentLoaded', function() {
        const prodSel = document.getElementById('selectProducto');
        const famHidden = document.getElementById('ajFamiliaId');
        const selLote = document.getElementById('selectLote');
        const selPieza = document.getElementById('selectPieza');

        // ---------- 1. COMBOBOX CALIDAD (#afWrap) ----------
        const AF = {
            raw: @json($familiasAjusteJson),
            abierto: false, editando: false, idx: 0, sel: null, visibles: [],
            buscar: document.getElementById('afBuscar'),
            lista: document.getElementById('afLista'),
            limpiar: document.getElementById('afLimpiar'),
            toggle: document.getElementById('afToggle'),
            chevron: document.getElementById('afChevron'),
            cuenta: document.getElementById('afCuenta')
        };

        // ---------- 2. COMBOBOX PRODUCTO (#apWrap) ----------
        const AP = {
            raw: @json($productosAjusteJson),
            abierto: false, editando: false, idx: 0, sel: null, visibles: [],
            buscar: document.getElementById('apBuscar'),
            mm: document.getElementById('apFiltroMm'),
            plg: document.getElementById('apFiltroPlg'),
            lista: document.getElementById('apLista'),
            limpiar: document.getElementById('apLimpiar'),
            toggle: document.getElementById('apToggle'),
            chevron: document.getElementById('apChevron'),
            cuenta: document.getElementById('apCuenta')
        };

        function limpiarLotePieza() {
            selLote.innerHTML = '<option value="">-- Seleccione Producto --</option>';
            selLote.disabled = true;
            selPieza.innerHTML = '<option value="">-- Seleccione Lote --</option>';
            selPieza.disabled = true;
            const card = document.getElementById('cardDetalle');
            if (card) card.style.display = 'none';
        }

        function afFiltrar() {
            const rawTxt = AF.editando ? AF.buscar.value : '';
            const q = norm(rawTxt), qc = compact(rawTxt);
            const res = AF.raw.filter(f => {
                if (!q) return true;
                const base = `${f.nombre || ''} ${f.codigo || ''} ${f.descripcion || ''}`;
                return norm(base).includes(q) || (qc.length >= 2 && compact(base).includes(qc));
            });
            res.sort((a, b) => a.nombre.localeCompare(b.nombre, 'es', { numeric: true, sensitivity: 'base' }));
            return res;
        }
        function afRender() {
            AF.visibles = afFiltrar();
            if (AF.idx >= AF.visibles.length) AF.idx = Math.max(0, AF.visibles.length - 1);
            AF.cuenta.textContent = `${AF.visibles.length} calidad(es)`;
            if (!AF.visibles.length) {
                AF.lista.innerHTML = `<div class="aj-cb-vacio">No se encontró calidad con "<strong>${esc(AF.buscar.value)}</strong>".</div>`;
                return;
            }
            AF.lista.innerHTML = AF.visibles.map((f, i) => {
                const cls = ['aj-cb-item'];
                if (i === AF.idx) cls.push('hl');
                else if (String(f.id_familia) === String(famHidden.value)) cls.push('sel');
                const dot = f.detalle_color ? `<span class="aj-cb-color-dot" style="background-color:${esc(f.detalle_color)};"></span>` : '';
                const cod = (f.codigo && f.codigo !== f.nombre) ? `<span class="aj-cb-code-pill">${esc(f.codigo)}</span>` : '';
                const desc = f.descripcion ? `<div class="aj-cb-item-sub">${esc(f.descripcion)}</div>` : '';
                return `<button type="button" class="${cls.join(' ')}" data-i="${i}">
                            <div style="min-width:0; flex:1;">
                                <div class="aj-cb-item-titulo" style="display:flex; align-items:center; gap:6px; flex-wrap:wrap;">${dot}<span>${esc(f.nombre)}</span>${cod}</div>
                                ${desc}
                            </div>
                        </button>`;
            }).join('');
            const hl = AF.lista.querySelector('.aj-cb-item.hl');
            if (hl) hl.scrollIntoView({ block: 'nearest' });
        }
        function afAbrir(todos = false) {
            if (todos) AF.editando = false;
            AF.abierto = true; AF.idx = 0;
            AF.lista.style.display = 'block';
            AF.chevron.classList.add('abierto');
            afRender();
        }
        function afCerrar() {
            AF.abierto = false; AF.editando = false;
            AF.lista.style.display = 'none';
            AF.chevron.classList.remove('abierto');
            if (AF.sel) AF.buscar.value = AF.sel.nombre;
        }
        function afElegir(f) {
            if (!f) return;
            AF.sel = f;
            famHidden.value = f.id_familia;
            AF.buscar.value = f.nombre;
            AF.buscar.classList.add('aj-cb-sel');
            AF.limpiar.style.display = 'flex';
            afCerrar();
            // Resetear producto seleccionado y actualizar contador filtrado
            AP.sel = null; prodSel.value = ''; AP.buscar.value = ''; AP.buscar.classList.remove('aj-cb-sel');
            AP.limpiar.style.display = 'none';
            limpiarLotePieza();
            apActualizarCuenta();
        }

        function apFormatear(p) {
            let mm = '';
            if (p.milimetros && String(p.milimetros) !== '0') {
                const s = String(p.milimetros).trim();
                mm = /mm/i.test(s) ? s : (s + ' mm');
            }
            let plg = '';
            if (p.pulgadas && String(p.pulgadas) !== '-') {
                const s = String(p.pulgadas).trim();
                plg = /plg|pulg/i.test(s) ? s : (s + ' plg');
            }
            const peso = p.peso_lb_mts && parseFloat(p.peso_lb_mts) > 0 ? Number(p.peso_lb_mts) + ' lb/mts' : '';
            const partes = [mm, plg, peso].filter(Boolean);
            const metros = parseFloat(p.metros_disponibles) || 0;
            return {
                p,
                texto: partes.length ? partes.join(' | ') : (p.descripcion || p.codigo || ('Producto #' + p.id_producto)),
                metros,
                tieneStock: metros > 0
            };
        }

        function apFiltrar() {
            const idFam = famHidden.value ? parseInt(famHidden.value, 10) : 0;
            const valMM = norm(AP.mm.value), valPLG = norm(AP.plg.value);
            const cleanMM = valMM.replace(/\s*mm/g, '').trim();
            const cleanPLG = valPLG.replace(/\s*(plg|pulg|")/g, '').trim();
            const rawTxt = AP.editando ? AP.buscar.value : '';
            const q = norm(rawTxt), qc = compact(rawTxt);

            const res = AP.raw.filter(p => {
                if (idFam > 0 && Number(p.id_familia) !== idFam) return false;
                const sMM = norm(p.milimetros);
                const okMM = valMM === '' || sMM.includes(valMM) || (cleanMM !== '' && sMM.includes(cleanMM));
                const sPLG = norm(p.pulgadas);
                const okPLG = valPLG === '' || sPLG.includes(valPLG) || (cleanPLG !== '' && sPLG.includes(cleanPLG));
                const base = `${p.codigo || ''} ${p.descripcion || ''} ${p.milimetros || ''} ${p.pulgadas || ''}`;
                const okQ = q === '' || norm(base).includes(q) || (qc.length >= 2 && compact(base).includes(qc));
                return okMM && okPLG && okQ;
            }).map(apFormatear);

            res.sort((a, b) => a.texto.localeCompare(b.texto, 'es', { numeric: true, sensitivity: 'base' }));
            return res;
        }
        function apActualizarCuenta() {
            const filtrados = apFiltrar();
            AP.cuenta.textContent = `${filtrados.length} medida(s)`;
        }
        function apRender() {
            const todos = apFiltrar();
            AP.cuenta.textContent = `${todos.length} medida(s)`;
            // Limitar render DOM a 150 ítems para máxima fluidez cuando no hay filtro
            AP.visibles = todos.slice(0, 150);
            if (AP.idx >= AP.visibles.length) AP.idx = Math.max(0, AP.visibles.length - 1);

            if (!AP.visibles.length) {
                AP.lista.innerHTML = '<div class="aj-cb-vacio">No se encontraron medidas con los filtros actuales.</div>';
                return;
            }
            let html = AP.visibles.map((it, i) => {
                const cls = ['aj-cb-item'];
                if (i === AP.idx) cls.push('hl');
                else if (String(it.p.id_producto) === String(prodSel.value)) cls.push('sel');
                const badge = it.tieneStock
                    ? `<span class="aj-cb-badge">Stock: ${it.metros.toFixed(2)} m</span>`
                    : `<span class="aj-cb-badge sin">SIN INVENTARIO</span>`;
                const sub = [it.p.codigo ? 'Cód: ' + esc(it.p.codigo) : '', esc(it.p.descripcion || '')].filter(Boolean).join(' &nbsp; ');
                return `<button type="button" class="${cls.join(' ')}" data-i="${i}">
                            <div style="min-width:0; flex:1;">
                                <div class="aj-cb-item-titulo">${esc(it.texto)}</div>
                                <div class="aj-cb-item-sub">${sub}</div>
                            </div>${badge}
                        </button>`;
            }).join('');
            if (todos.length > 150) {
                html += `<div class="aj-cb-vacio" style="font-size:11px; padding:8px;">Mostrando 150 de ${todos.length} medidas. Filtra por Calidad, MM, PLG o código para acotar.</div>`;
            }
            AP.lista.innerHTML = html;
            const hl = AP.lista.querySelector('.aj-cb-item.hl');
            if (hl) hl.scrollIntoView({ block: 'nearest' });
        }
        function apAbrir(todos = false) {
            if (todos) AP.editando = false;
            AP.abierto = true; AP.idx = 0;
            AP.lista.style.display = 'block';
            AP.chevron.classList.add('abierto');
            apRender();
        }
        function apCerrar() {
            AP.abierto = false; AP.editando = false;
            AP.lista.style.display = 'none';
            AP.chevron.classList.remove('abierto');
            if (AP.sel) AP.buscar.value = AP.sel.texto;
        }
        function apElegir(it) {
            if (!it) return;
            AP.sel = it;
            AP.buscar.value = it.texto;
            AP.buscar.classList.add('aj-cb-sel');
            AP.limpiar.style.display = 'flex';
            apCerrar();
            prodSel.value = it.p.id_producto;
            cargarLotes(it.p.id_producto);
        }

        // Eventos Calidad
        AF.buscar.addEventListener('focus', () => afAbrir());
        AF.buscar.addEventListener('click', () => { if (!AF.abierto) afAbrir(); });
        AF.buscar.addEventListener('input', () => {
            if (AF.sel) { AF.sel = null; famHidden.value = ''; AF.buscar.classList.remove('aj-cb-sel'); apActualizarCuenta(); }
            AF.editando = true;
            AF.limpiar.style.display = AF.buscar.value ? 'flex' : 'none';
            if (!AF.abierto) afAbrir(); else { AF.idx = 0; afRender(); }
        });
        AF.buscar.addEventListener('keydown', (e) => {
            if (e.key === 'ArrowDown') { e.preventDefault(); if (!AF.abierto) afAbrir(); else { AF.idx = Math.min(AF.idx + 1, AF.visibles.length - 1); afRender(); } }
            else if (e.key === 'ArrowUp') { e.preventDefault(); AF.idx = Math.max(AF.idx - 1, 0); afRender(); }
            else if (e.key === 'Enter') { if (AF.abierto && AF.visibles[AF.idx]) { e.preventDefault(); afElegir(AF.visibles[AF.idx]); } }
            else if (e.key === 'Escape') { e.preventDefault(); afCerrar(); }
        });
        AF.lista.addEventListener('mousedown', (e) => { const b = e.target.closest('.aj-cb-item'); if (!b) return; e.preventDefault(); afElegir(AF.visibles[parseInt(b.dataset.i, 10)]); });
        AF.lista.addEventListener('mousemove', (e) => {
            const b = e.target.closest('.aj-cb-item'); if (!b) return;
            const i = parseInt(b.dataset.i, 10);
            if (i !== AF.idx) { AF.idx = i; AF.lista.querySelectorAll('.aj-cb-item').forEach((el, k) => el.classList.toggle('hl', k === i)); }
        });
        AF.toggle.addEventListener('click', () => (AF.abierto ? afCerrar() : afAbrir(true)));
        AF.limpiar.addEventListener('click', () => {
            AF.sel = null; AF.editando = false; famHidden.value = ''; AF.buscar.value = '';
            AF.buscar.classList.remove('aj-cb-sel'); AF.limpiar.style.display = 'none';
            apActualizarCuenta(); afAbrir(true); AF.buscar.focus();
        });

        // Eventos Producto
        AP.buscar.addEventListener('focus', () => apAbrir());
        AP.buscar.addEventListener('click', () => { if (!AP.abierto) apAbrir(); });
        AP.buscar.addEventListener('input', () => {
            if (AP.sel) { AP.sel = null; prodSel.value = ''; AP.buscar.classList.remove('aj-cb-sel'); limpiarLotePieza(); }
            AP.editando = true;
            AP.limpiar.style.display = AP.buscar.value ? 'flex' : 'none';
            if (!AP.abierto) apAbrir(); else { AP.idx = 0; apRender(); }
        });
        AP.buscar.addEventListener('keydown', (e) => {
            if (e.key === 'ArrowDown') { e.preventDefault(); if (!AP.abierto) apAbrir(); else { AP.idx = Math.min(AP.idx + 1, AP.visibles.length - 1); apRender(); } }
            else if (e.key === 'ArrowUp') { e.preventDefault(); AP.idx = Math.max(AP.idx - 1, 0); apRender(); }
            else if (e.key === 'Enter') { if (AP.abierto && AP.visibles[AP.idx]) { e.preventDefault(); apElegir(AP.visibles[AP.idx]); } }
            else if (e.key === 'Escape') { e.preventDefault(); apCerrar(); }
        });
        [AP.mm, AP.plg].forEach(inp => {
            inp.addEventListener('focus', () => apAbrir());
            inp.addEventListener('input', () => { if (!AP.abierto) apAbrir(); else { AP.idx = 0; apRender(); } });
            inp.addEventListener('keydown', (e) => {
                if (e.key === 'Enter') { if (AP.visibles[AP.idx]) { e.preventDefault(); apElegir(AP.visibles[AP.idx]); } }
                else if (e.key === 'ArrowDown') { e.preventDefault(); AP.idx = Math.min(AP.idx + 1, AP.visibles.length - 1); apRender(); }
                else if (e.key === 'ArrowUp') { e.preventDefault(); AP.idx = Math.max(AP.idx - 1, 0); apRender(); }
                else if (e.key === 'Escape') { apCerrar(); }
            });
        });
        AP.lista.addEventListener('mousedown', (e) => { const b = e.target.closest('.aj-cb-item'); if (!b) return; e.preventDefault(); apElegir(AP.visibles[parseInt(b.dataset.i, 10)]); });
        AP.lista.addEventListener('mousemove', (e) => {
            const b = e.target.closest('.aj-cb-item'); if (!b) return;
            const i = parseInt(b.dataset.i, 10);
            if (i !== AP.idx) { AP.idx = i; AP.lista.querySelectorAll('.aj-cb-item').forEach((el, k) => el.classList.toggle('hl', k === i)); }
        });
        AP.toggle.addEventListener('click', () => (AP.abierto ? apCerrar() : apAbrir(true)));
        AP.limpiar.addEventListener('click', () => {
            AP.sel = null; AP.editando = false; prodSel.value = ''; AP.buscar.value = '';
            AP.buscar.classList.remove('aj-cb-sel'); AP.mm.value = ''; AP.plg.value = '';
            AP.limpiar.style.display = 'none'; limpiarLotePieza();
            apAbrir(true); AP.buscar.focus();
        });

        document.addEventListener('click', (e) => {
            if (AF.abierto && !e.target.closest('#afWrap')) afCerrar();
            if (AP.abierto && !e.target.closest('#apWrap') && !e.target.closest('.aj-cb-filtros')) apCerrar();
        });
    });
})();
</script>
@endsection
