@extends('layouts.app')

@section('content')
<div class="consulta-container">

<style>
    .consulta-container {
        width: 100%;
        padding: 5px 0 20px 0;
    }

    .erp-pagination {
        margin-top: 25px;
        display: flex;
        justify-content: center;
    }
    .erp-pagination nav {
        display: flex;
        flex-direction: column;
        align-items: center;
    }
    .erp-pagination .pagination {
        display: flex;
        list-style: none;
        gap: 6px;
        padding: 0;
        margin: 0;
        align-items: center;
    }
    .erp-pagination .page-item {
        display: inline-block;
    }
    .erp-pagination .page-link {
        background-color: #1e293b !important;
        border: 1px solid #334155 !important;
        color: #e2e8f0 !important;
        padding: 7px 13px;
        border-radius: 6px;
        text-decoration: none;
        font-size: 0.88rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        transition: all 0.2s ease;
    }
    .erp-pagination .page-item.active .page-link {
        background-color: #3b82f6 !important;
        border-color: #3b82f6 !important;
        color: #ffffff !important;
        font-weight: 700;
        box-shadow: 0 0 10px rgba(59, 130, 246, 0.4);
    }
    .erp-pagination .page-item.disabled .page-link {
        background-color: #0f172a !important;
        border-color: #1e293b !important;
        color: #475569 !important;
        cursor: not-allowed;
        opacity: 0.6;
    }
    .erp-pagination .page-link:hover:not(.disabled) {
        background-color: #334155 !important;
        color: #38bdf8 !important;
        border-color: #38bdf8 !important;
    }
    .erp-pagination .text-muted,
    .erp-pagination p {
        color: #94a3b8 !important;
        font-size: 0.85em;
        margin-bottom: 12px !important;
    }
    .erp-pagination svg {
        width: 16px;
        height: 16px;
    }

    .consulta-header {
        margin-bottom: 20px;
    }

    .consulta-filter-card {
        background: #1e293b;
        border: 1px solid #334155;
        border-radius: 12px;
        padding: 20px 24px;
        margin-bottom: 25px;
        box-shadow: 0 4px 14px rgba(0, 0, 0, 0.2);
    }

    .consulta-filter-grid {
        display: grid;
        grid-template-columns: 1fr 1.3fr 1fr auto;
        gap: 16px;
        align-items: flex-end;
    }

    @media (max-width: 1024px) {
        .consulta-filter-grid {
            grid-template-columns: 1fr 1fr;
        }
    }

    @media (max-width: 640px) {
        .consulta-filter-grid {
            grid-template-columns: 1fr;
        }
    }

    .consulta-col {
        display: flex;
        flex-direction: column;
    }

    .consulta-label {
        color: #38bdf8 !important; /* Celeste vibrante de alta legibilidad en fondo oscuro */
        font-size: 12px !important;
        font-weight: 700 !important;
        letter-spacing: 0.5px;
        margin-bottom: 6px !important;
        display: flex !important;
        align-items: center;
        gap: 6px;
        text-transform: uppercase;
    }

    .consulta-select {
        width: 100%;
        height: 42px;
        background-color: #0f172a !important;
        border: 1px solid #475569 !important;
        border-radius: 8px !important;
        color: #f8fafc !important;
        padding: 8px 12px;
        font-size: 13.5px;
        font-family: Arial, Helvetica, sans-serif !important;
        outline: none;
        transition: border-color 0.2s, box-shadow 0.2s;
        cursor: pointer;
    }

    .consulta-select:focus {
        border-color: #38bdf8 !important;
        box-shadow: 0 0 0 3px rgba(56, 189, 248, 0.25) !important;
    }

    .consulta-select:disabled {
        background-color: #1e293b !important;
        color: #64748b !important;
        border-color: #334155 !important;
        cursor: not-allowed;
    }

    .consulta-select option {
        background-color: #0f172a;
        color: #f8fafc;
    }

    .consulta-btn-col {
        display: flex;
        justify-content: flex-end;
    }

    .consulta-btn {
        height: 42px;
        padding: 0 24px !important;
        background: #2563eb !important;
        color: #ffffff !important;
        border: none !important;
        border-radius: 8px !important;
        font-size: 13.5px !important;
        font-weight: 700 !important;
        letter-spacing: 0.3px;
        display: inline-flex !important;
        align-items: center;
        justify-content: center;
        gap: 8px;
        cursor: pointer;
        transition: all 0.2s ease;
        white-space: nowrap;
    }

    .consulta-btn:hover {
        background: #1d4ed8 !important;
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(37, 99, 235, 0.4);
    }

    /* ===== COMBOBOX DE MEDIDAS (estilo CRM) ===== */
    .cb-cuenta { font-size: 11px; color: #94a3b8; font-weight: 400; text-transform: none; font-family: monospace; letter-spacing: 0; }
    .cb-filtros { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin-bottom: 8px; }
    .cb-filtro { position: relative; }
    .cb-filtro span { position: absolute; left: 10px; top: 0; bottom: 0; display: flex; align-items: center; font-size: 10px; font-weight: 700; pointer-events: none; }
    .cb-mm span { color: #34d399; }
    .cb-plg span { color: #fbbf24; }
    .cb-filtro input { width: 100%; height: 34px; background: #0f172a !important; border-radius: 8px !important; color: #f8fafc !important; font-size: 12px; outline: none; padding: 4px 8px 4px 38px !important; }
    .cb-mm input { border: 1px solid #059669 !important; }
    .cb-plg input { border: 1px solid #d97706 !important; }
    .cb-filtro input:disabled { background: #1e293b !important; border-color: #334155 !important; cursor: not-allowed; }
    .cb-wrap { position: relative; }
    .cb-wrap .cb-icono { position: absolute; left: 12px; top: 14px; font-size: 12px; color: #64748b; pointer-events: none; }
    .cb-input { padding-left: 32px !important; padding-right: 58px !important; cursor: text !important; }
    .cb-input.cb-seleccionado { border-color: #38bdf8 !important; font-weight: 700; }
    .cb-btn-icono { position: absolute; top: 0; height: 42px; width: 26px; background: transparent !important; border: none !important; color: #94a3b8; cursor: pointer; padding: 0 !important; }
    .cb-btn-icono:hover { color: #f8fafc; }
    #cbLimpiar { right: 30px; }
    #cbToggle { right: 4px; }
    #cbChevron { font-size: 12px; transition: transform .15s; }
    #cbChevron.abierto { transform: rotate(180deg); color: #38bdf8; }
    .cb-lista { position: absolute; left: 0; right: 0; top: 46px; background: #fff; border: 1px solid #cbd5e1; border-radius: 12px; box-shadow: 0 18px 40px rgba(0,0,0,.45); z-index: 1000; max-height: 280px; overflow-y: auto; min-width: 340px; }
    .cb-item { display: flex; align-items: center; justify-content: space-between; gap: 8px; width: 100%; text-align: left; padding: 9px 14px; background: #fff !important; border: none !important; border-bottom: 1px solid #f1f5f9 !important; cursor: pointer; color: #1e293b !important; border-radius: 0 !important; }
    .cb-item.sel { background: #eff6ff !important; }
    .cb-item.hl { background: #2563eb !important; color: #fff !important; }
    .cb-item-titulo { font-size: 12.5px; font-weight: 700; }
    .cb-item-sub { font-size: 11px; margin-top: 2px; color: #64748b; }
    .cb-item.hl .cb-item-sub { color: #dbeafe; }
    .cb-badge { flex-shrink: 0; padding: 2px 9px; border-radius: 999px; font-size: 10px; font-weight: 700; font-family: monospace; background: #d1fae5; color: #065f46; border: 1px solid #a7f3d0; }
    .cb-badge.sin { background: #ffe4e6; color: #be123c; border-color: #fecdd3; font-family: Arial, sans-serif; }
    .cb-item.hl .cb-badge { background: #34d399; color: #022c22; border-color: #34d399; }
    .cb-item.hl .cb-badge.sin { background: #f43f5e; color: #fff; border-color: #f43f5e; }
    .cb-vacio { padding: 16px; text-align: center; font-size: 12px; color: #64748b; }
</style>

    {{-- =========================
         TÍTULO Y ENCABEZADO
    ========================== --}}
    <div class="consulta-header">
        <h2 class="erp-title" style="margin-bottom: 6px;">
            <i class="fa-solid fa-boxes-stacked"></i> Consulta de Inventario
        </h2>
        <p style="color: #64748b; font-size: 14px; margin: 0;">
            Seleccione una calidad o producto para consultar existencias, lotes y piezas disponibles.
        </p>
    </div>

    {{-- =========================
         FILTROS DE BÚSQUEDA
    ========================== --}}
    <div class="consulta-filter-card">
        {{-- BUSCADOR RÁPIDO POR CÓDIGO, DESCRIPCIÓN O MEDIDA --}}
        <div style="margin-bottom: 14px; display: flex; gap: 10px; align-items: flex-end; flex-wrap: wrap;">
            <div style="flex: 1; min-width: 260px;">
                <label class="consulta-label" style="color: #38bdf8;">
                    <i class="fa-solid fa-magnifying-glass"></i> BUSCADOR RÁPIDO (CÓDIGO, DESCRIPCIÓN O MEDIDA mm / plg)
                </label>
                <input type="text"
                       id="inputBusquedaRapida"
                       class="consulta-select"
                       placeholder="Ej: 1110003, VCN 150, 130, 5/8, 1 1/4..."
                       onkeydown="if(event.key === 'Enter'){ event.preventDefault(); realizarConsulta(); }">
            </div>
            <button type="button" class="btn-secondary consulta-btn" style="background: #334155; color: #e2e8f0; border: 1px solid #475569;" onclick="limpiarFiltrosConsulta()">
                <i class="fa-solid fa-eraser"></i> LIMPIAR
            </button>
        </div>

        <div class="consulta-filter-grid">
            <div class="consulta-col">
                <label class="consulta-label">
                    <i class="fa-solid fa-sitemap"></i> 1. FAMILIA / CALIDAD
                </label>
                <select id="selectFamilia" class="consulta-select" onchange="cargarProductos(this.value)">
                    <option value="">-- Seleccione Calidad --</option>
                    @foreach($familias as $f)
                        <option value="{{ $f->id_familia }}">{{ $f->nombre }}</option>
                    @endforeach
                </select>
            </div>

            <div class="consulta-col">
                <label class="consulta-label" style="justify-content: space-between;">
                    <span><i class="fa-solid fa-box"></i> 2. MEDIDA / PRODUCTO</span>
                    <span id="cbCuenta" class="cb-cuenta"></span>
                </label>

                <div class="cb-filtros">
                    <div class="cb-filtro cb-mm">
                        <span>MM</span>
                        <input type="text" id="cbFiltroMm" disabled placeholder="Filtrar mm (ej. 25, 50)" autocomplete="off">
                    </div>
                    <div class="cb-filtro cb-plg">
                        <span>PLG</span>
                        <input type="text" id="cbFiltroPlg" disabled placeholder="Filtrar plg (ej. 1, 1 1/2)" autocomplete="off">
                    </div>
                </div>

                <div class="cb-wrap" id="cbWrap">
                    <i class="fa-solid fa-magnifying-glass cb-icono"></i>
                    <input type="text" id="cbBuscar" class="consulta-select cb-input" disabled autocomplete="off"
                           placeholder="-- Primero elija familia --">
                    <button type="button" id="cbLimpiar" class="cb-btn-icono" style="display:none;" title="Limpiar medida">
                        <i class="fa-solid fa-circle-xmark"></i>
                    </button>
                    <button type="button" id="cbToggle" class="cb-btn-icono" title="Mostrar medidas">
                        <i class="fa-solid fa-chevron-down" id="cbChevron"></i>
                    </button>

                    <div id="cbLista" class="cb-lista" style="display:none;"></div>
                </div>

                {{-- Valor real del producto elegido (lo consume realizarConsulta) --}}
                <input type="hidden" id="selectProducto" value="">
            </div>

            <div class="consulta-col">
                <label class="consulta-label">
                    <i class="fa-solid fa-barcode"></i> 3. PIEZA (OPCIONAL)
                </label>
                <select id="selectPieza" class="consulta-select" disabled>
                    <option value="">-- Todas las piezas --</option>
                </select>
            </div>

            <div class="consulta-col consulta-btn-col">
                <button type="button" class="btn-primary consulta-btn" onclick="realizarConsulta()">
                    <i class="fa-solid fa-magnifying-glass"></i> CONSULTAR
                </button>
            </div>
        </div>
    </div>

    <div style="display: flex; justify-content: flex-end; margin-bottom: 12px;">
        <span style="color: #94a3b8; font-size: 0.9rem;">
            Total Productos: <strong id="contadorProductos" style="color: #38bdf8;">{{ $productos instanceof \Illuminate\Pagination\LengthAwarePaginator ? $productos->total() : $productos->count() }}</strong>
        </span>
    </div>

    {{-- =========================
         LISTA DE PRODUCTOS
    ========================== --}}
    <table class="table table-bordered table-hover table-sm">
        <thead class="table-light">
            <tr>
                <th style="width: 15%">Código</th>
                <th>Descripción</th>
                <th style="width: 15%">Unidad</th>
                <th style="width: 15%">Metros disponibles</th>
                <th style="width: 15%">libras disponibles</th>
                <th style="width: 15%">Acción</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($productos as $producto)
                {{-- 🟢 LÓGICA DE MEDIDAS --}}
                @php
                    $mm   = floatval($producto->milimetros ?? 0);
                    $plg  = $producto->pulgadas;
                    $textoMedidas = "";

                    if ($mm > 0 || ($plg && $plg != '-')) {
                        $txtMM  = $mm > 0 ? "$mm mm" : '';
                        $txtPLG = ($plg && $plg != '-') ? "$plg plg" : '';
                        $sep    = ($txtMM && $txtPLG) ? ' / ' : '';

                        $textoMedidas = "($txtMM $sep $txtPLG)";
                    }
                @endphp

                <tr>
                    <td style="font-weight: bold;">{{ $producto->codigo }}</td>

                    <td>
                        {{ $producto->descripcion }}

                        {{-- Muestra las medidas si existen --}}
                        @if($textoMedidas)
                            <span style="color: #d97706; font-weight: bold; font-size: 0.9em; margin-left: 5px;">
                                {{ $textoMedidas }}
                            </span>
                        @endif
                    </td>

                    <td>{{ $producto->unidad_medida_longitud }}</td>
                    <td>
                        {{ number_format($producto->stock_metros, 4) }}
                    </td>

                    <td>
                        {{-- OJO: Aquí dice 'Metros disponibles' en el encabezado,
                             pero estás mostrando 'peso_total_libras'.
                             Si quisieras metros sería: $producto->stock_metros --}}
                        {{ number_format($producto->peso_total_libras, 2) }}
                    </td>

                    <td class="text-center">
                        <a href="{{ route('inventario.inventario.producto', $producto->id_producto) }}"
                           class="btn btn-sm btn-primary">
                            <i class="fas fa-eye"></i> Ver lotes
                        </a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center text-muted py-4">
                        Seleccione los filtros en la parte superior y presione <strong>CONSULTAR</strong> para mostrar el inventario.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    {{-- PAGINACIÓN --}}
    @if($productos instanceof \Illuminate\Pagination\LengthAwarePaginator)
        <div class="erp-pagination">
            {{ $productos->withQueryString()->onEachSide(1)->links('pagination::bootstrap-5') }}
        </div>
    @endif

</div>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    $(document).ready(function() {
    // Inicializamos Select2 para que se vea pro
    $('.select2-filtro').select2({
        theme: 'bootstrap-5',
        width: '100%'
    });
});

// =====================================================================
// COMBOBOX DE MEDIDAS / PRODUCTO (buscador con filtros MM / PLG y stock)
// =====================================================================
const CB = {
    raw: [],
    cargando: false,
    abierto: false,
    editando: false,   // true mientras el usuario escribe en el buscador
    idx: 0,
    seleccionado: null,
    visibles: []
};

const cbEl = {
    buscar: () => document.getElementById('cbBuscar'),
    mm: () => document.getElementById('cbFiltroMm'),
    plg: () => document.getElementById('cbFiltroPlg'),
    lista: () => document.getElementById('cbLista'),
    limpiar: () => document.getElementById('cbLimpiar'),
    chevron: () => document.getElementById('cbChevron'),
    cuenta: () => document.getElementById('cbCuenta'),
    hidden: () => document.getElementById('selectProducto')
};

function cbNorm(s) {
    return String(s ?? '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/\s+/g, ' ').trim();
}
function cbCompact(s) {
    return cbNorm(s).replace(/[^a-z0-9]/g, '');
}
function cbEsc(s) {
    return String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
}

function cbFormatear(p) {
    let mm = '';
    if (p.milimetros && String(p.milimetros) !== '0') {
        const s = String(p.milimetros).trim();
        mm = /mm/i.test(s) ? s : s + ' mm';
    }
    let plg = '';
    if (p.pulgadas && String(p.pulgadas) !== '-') {
        const s = String(p.pulgadas).trim();
        plg = /plg|pulg/i.test(s) ? s : s + ' plg';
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

function cbFiltrar() {
    const valMM = cbNorm(cbEl.mm().value);
    const valPLG = cbNorm(cbEl.plg().value);
    const cleanMM = valMM.replace(/\s*mm/g, '').trim();
    const cleanPLG = valPLG.replace(/\s*(plg|pulg|")/g, '').trim();
    const textoRaw = CB.editando ? cbEl.buscar().value : '';
    const valCod = cbNorm(textoRaw);
    const valCodComp = cbCompact(textoRaw);

    const res = CB.raw.filter(p => {
        const sMM = cbNorm(p.milimetros);
        const okMM = valMM === '' || sMM.includes(valMM) || (cleanMM !== '' && sMM.includes(cleanMM));
        const sPLG = cbNorm(p.pulgadas);
        const okPLG = valPLG === '' || sPLG.includes(valPLG) || (cleanPLG !== '' && sPLG.includes(cleanPLG));
        const base = `${p.codigo || ''} ${p.descripcion || ''} ${p.milimetros || ''} ${p.pulgadas || ''}`;
        const okCod = valCod === '' || cbNorm(base).includes(valCod) || (valCodComp.length >= 2 && cbCompact(base).includes(valCodComp));
        return okMM && okPLG && okCod;
    }).map(cbFormatear);

    res.sort((a, b) => a.texto.localeCompare(b.texto, 'es', { numeric: true, sensitivity: 'base' }));
    return res;
}

function cbRender() {
    const lista = cbEl.lista();
    CB.visibles = cbFiltrar();
    if (CB.idx >= CB.visibles.length) CB.idx = Math.max(0, CB.visibles.length - 1);

    cbEl.cuenta().textContent = CB.raw.length ? `${CB.visibles.length} medida(s) disponible(s)` : '';

    if (!CB.visibles.length) {
        lista.innerHTML = '<div class="cb-vacio"><i class="fa-solid fa-box-open"></i><br>No se encontraron medidas con los filtros actuales.</div>';
        return;
    }

    const idSel = cbEl.hidden().value;
    lista.innerHTML = CB.visibles.map((it, i) => {
        const clases = ['cb-item'];
        if (i === CB.idx) clases.push('hl');
        else if (String(it.p.id_producto) === String(idSel)) clases.push('sel');
        const badge = it.tieneStock
            ? `<span class="cb-badge">Stock: ${it.metros.toFixed(2)} m</span>`
            : `<span class="cb-badge sin">SIN INVENTARIO</span>`;
        const sub = [it.p.codigo ? 'Cód: ' + cbEsc(it.p.codigo) : '', cbEsc(it.p.descripcion || '')].filter(Boolean).join(' &nbsp; ');
        return `<button type="button" class="${clases.join(' ')}" data-i="${i}">
                    <div style="min-width:0; flex:1;">
                        <div class="cb-item-titulo">${cbEsc(it.texto)}</div>
                        <div class="cb-item-sub">${sub}</div>
                    </div>
                    ${badge}
                </button>`;
    }).join('');

    const hl = lista.querySelector('.cb-item.hl');
    if (hl) hl.scrollIntoView({ block: 'nearest' });
}

function cbAbrir(mostrarTodos = false) {
    if (!CB.raw.length || CB.cargando) return;
    if (mostrarTodos) CB.editando = false;
    CB.abierto = true;
    CB.idx = 0;
    cbEl.lista().style.display = 'block';
    cbEl.chevron().classList.add('abierto');
    cbRender();
}

function cbCerrar() {
    CB.abierto = false;
    CB.editando = false;
    cbEl.lista().style.display = 'none';
    cbEl.chevron().classList.remove('abierto');
    // Si hay una medida elegida, mostrar su texto en el buscador
    const buscar = cbEl.buscar();
    if (CB.seleccionado) buscar.value = CB.seleccionado.texto;
}

function cbElegir(it) {
    if (!it) return;
    CB.seleccionado = it;
    cbEl.hidden().value = it.p.id_producto;
    const buscar = cbEl.buscar();
    buscar.value = it.texto;
    buscar.classList.add('cb-seleccionado');
    cbEl.limpiar().style.display = 'block';
    cbCerrar();
    cargarPiezas(String(it.p.id_producto));
}

function cbLimpiarProducto() {
    CB.seleccionado = null;
    CB.editando = false;
    cbEl.hidden().value = '';
    const buscar = cbEl.buscar();
    buscar.value = '';
    buscar.classList.remove('cb-seleccionado');
    cbEl.mm().value = '';
    cbEl.plg().value = '';
    cbEl.limpiar().style.display = 'none';
    cargarPiezas('');
    if (CB.raw.length) cbAbrir(true);
}

function cbReset(textoPlaceholder, habilitar) {
    CB.raw = [];
    CB.seleccionado = null;
    CB.editando = false;
    CB.abierto = false;
    cbEl.hidden().value = '';
    const buscar = cbEl.buscar();
    buscar.value = '';
    buscar.classList.remove('cb-seleccionado');
    buscar.disabled = !habilitar;
    buscar.placeholder = textoPlaceholder;
    cbEl.mm().value = '';
    cbEl.plg().value = '';
    cbEl.mm().disabled = !habilitar;
    cbEl.plg().disabled = !habilitar;
    cbEl.limpiar().style.display = 'none';
    cbEl.lista().style.display = 'none';
    cbEl.chevron().classList.remove('abierto');
    cbEl.cuenta().textContent = '';
}

function cbInicializar() {
    const buscar = cbEl.buscar();
    if (!buscar || buscar.dataset.init) return;
    buscar.dataset.init = '1';

    buscar.addEventListener('focus', () => cbAbrir());
    buscar.addEventListener('click', () => { if (!CB.abierto) cbAbrir(); });
    buscar.addEventListener('input', () => {
        // Al escribir se invalida la selección previa y se busca en vivo
        if (CB.seleccionado) {
            CB.seleccionado = null;
            cbEl.hidden().value = '';
            buscar.classList.remove('cb-seleccionado');
            cargarPiezas('');
        }
        CB.editando = true;
        cbEl.limpiar().style.display = buscar.value ? 'block' : 'none';
        if (!CB.abierto) cbAbrir(); else { CB.idx = 0; cbRender(); }
    });
    buscar.addEventListener('keydown', (e) => {
        if (e.key === 'ArrowDown') {
            e.preventDefault();
            if (!CB.abierto) cbAbrir(); else { CB.idx = Math.min(CB.idx + 1, CB.visibles.length - 1); cbRender(); }
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            CB.idx = Math.max(CB.idx - 1, 0); cbRender();
        } else if (e.key === 'Enter') {
            e.preventDefault();
            if (CB.abierto && CB.visibles[CB.idx]) cbElegir(CB.visibles[CB.idx]);
        } else if (e.key === 'Escape') {
            e.preventDefault();
            cbCerrar();
        }
    });

    [cbEl.mm(), cbEl.plg()].forEach(inp => {
        inp.addEventListener('focus', () => cbAbrir());
        inp.addEventListener('input', () => { if (!CB.abierto) cbAbrir(); else { CB.idx = 0; cbRender(); } });
        inp.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') { e.preventDefault(); if (CB.visibles[CB.idx]) cbElegir(CB.visibles[CB.idx]); }
            else if (e.key === 'ArrowDown') { e.preventDefault(); CB.idx = Math.min(CB.idx + 1, CB.visibles.length - 1); cbRender(); }
            else if (e.key === 'ArrowUp') { e.preventDefault(); CB.idx = Math.max(CB.idx - 1, 0); cbRender(); }
            else if (e.key === 'Escape') { cbCerrar(); }
        });
    });

    cbEl.lista().addEventListener('mousedown', (e) => {
        const btn = e.target.closest('.cb-item');
        if (!btn) return;
        e.preventDefault();
        cbElegir(CB.visibles[parseInt(btn.dataset.i, 10)]);
    });
    cbEl.lista().addEventListener('mousemove', (e) => {
        const btn = e.target.closest('.cb-item');
        if (!btn) return;
        const i = parseInt(btn.dataset.i, 10);
        if (i !== CB.idx) {
            CB.idx = i;
            cbEl.lista().querySelectorAll('.cb-item').forEach((el, k) => {
                el.classList.toggle('hl', k === i);
            });
        }
    });

    document.getElementById('cbToggle').addEventListener('click', () => {
        if (buscar.disabled) return;
        CB.abierto ? cbCerrar() : cbAbrir(true);
    });
    cbEl.limpiar().addEventListener('click', cbLimpiarProducto);

    document.addEventListener('click', (e) => {
        if (CB.abierto && !e.target.closest('#cbWrap') && !e.target.closest('.cb-filtros')) cbCerrar();
    });
}

document.addEventListener('DOMContentLoaded', cbInicializar);

function cargarProductos(idFamilia) {
    cbInicializar();
    const selPieza = document.getElementById('selectPieza');

    if (selPieza) {
        selPieza.innerHTML = '<option value="">-- Todas las piezas --</option>';
        selPieza.disabled = true;
    }

    if (!idFamilia) {
        cbReset('-- Primero elija familia --', false);
        return;
    }

    cbReset('Cargando medidas...', false);
    CB.cargando = true;

    fetch("{{ route('inventario.productos.familia', ['id_familia' => ':id']) }}".replace(':id', idFamilia))
        .then(res => res.json())
        .then(data => {
            CB.cargando = false;
            CB.raw = Array.isArray(data) ? data : [];
            const buscar = cbEl.buscar();
            buscar.disabled = false;
            cbEl.mm().disabled = false;
            cbEl.plg().disabled = false;
            buscar.placeholder = 'Buscar y seleccionar medida, código o descripción...';
            cbEl.cuenta().textContent = `${CB.raw.length} medida(s) disponible(s)`;
        })
        .catch(() => {
            CB.cargando = false;
            cbReset('Error al cargar medidas', false);
        });
}

// FUNCIÓN A: Cargar el selector de piezas (Selector #3)
function cargarPiezas(idProducto) {
    const selPieza = document.getElementById('selectPieza');
    selPieza.innerHTML = '<option value="">⏳ Cargando...</option>';
    selPieza.disabled = true;

    if (!idProducto) {
        selPieza.innerHTML = '<option value="">-- Todas las piezas --</option>';
        return;
    }

    const url = "{{ route('consulta.piezas.medidas', ['id_producto' => ':id']) }}".replace(':id', idProducto);
    fetch(url)
        .then(res => res.json())
        .then(data => {
            selPieza.innerHTML = '<option value="">-- Todas las piezas --</option>';
            data.forEach(p => {
                const mm = p.milimetros ? parseFloat(p.milimetros).toFixed(2) + ' mm' : '0.00 mm';
                const pulg = p.pulgadas ? p.pulgadas + '"' : '0"';

                // ✨ Ahora usamos los nombres exactos: p.id_pieza, p.codigo y p.cantidad_metros_actual
                selPieza.innerHTML += `<option value="${p.id_pieza}">${p.codigo} [${p.cantidad_metros_actual} mts] (${mm} / ${pulg})</option>`;
            });
            selPieza.disabled = false;
        });
}

function limpiarFiltrosConsulta() {
    const inp = document.getElementById('inputBusquedaRapida');
    if (inp) inp.value = '';
    document.getElementById('selectFamilia').value = '';
    cargarProductos('');
}


// FUNCIÓN B: El botón CONSULTAR (Muestra el resumen)
function realizarConsulta() {
    const idFam = document.getElementById('selectFamilia').value;
    const idProd = document.getElementById('selectProducto').value;
    const busqueda = (document.getElementById('inputBusquedaRapida')?.value || '').trim();
    const tablaBody = document.querySelector('table tbody');
    const contador = document.getElementById('contadorProductos');

    if (!idFam && !idProd && !busqueda) {
        if (contador) contador.innerText = '0';
        tablaBody.innerHTML = '<tr><td colspan="6" class="text-center text-muted py-4">Ingrese un código/descripción/medida o seleccione una Familia / Calidad para realizar la consulta.</td></tr>';
        return;
    }

    tablaBody.innerHTML = '<tr><td colspan="6" class="text-center">🔍 Consultando inventario...</td></tr>';

    const params = new URLSearchParams();
    if (idFam) params.append('id_familia', idFam);
    if (idProd) params.append('id_producto', idProd);
    if (busqueda) params.append('busqueda', busqueda);

    const url = `{{ route('inventario.filtrar') }}?${params.toString()}`;

    fetch(url)
        .then(res => res.json())
        .then(data => {
            tablaBody.innerHTML = '';
            if (contador) contador.innerText = data.length;

            if (data.length === 0) {
                tablaBody.innerHTML = '<tr><td colspan="6" class="text-center">No hay productos con esos filtros.</td></tr>';
                return;
            }

            data.forEach(p => {
                // Lógica de medidas idéntica a tu @php del Blade
                let mm = parseFloat(p.milimetros || 0);
                let plg = p.pulgadas;
                let textoMedidas = "";
                if (mm > 0 || (plg && plg !== '-')) {
                    let txtMM = mm > 0 ? `${mm} mm` : '';
                    let txtPLG = (plg && plg !== '-') ? `${plg} plg` : '';
                    let sep = (txtMM && txtPLG) ? ' / ' : '';
                    textoMedidas = `<span style="color: #d97706; font-weight: bold; font-size: 0.9em; margin-left: 5px;">(${txtMM}${sep}${txtPLG})</span>`;
                }

                // Generamos la URL del botón "Ver lotes" dinámicamente
                const urlVer = `{{ url('/inventario/producto') }}/${p.id_producto}`;

                tablaBody.innerHTML += `
                    <tr>
                        <td class="fw-bold">${p.codigo}</td>
                        <td>${p.descripcion} ${textoMedidas}</td>
                        <td>${p.unidad_medida_longitud}</td>
                        <td class="text-end">${parseFloat(p.stock_metros).toFixed(4)}</td>
                        <td class="text-end">${parseFloat(p.peso_total_libras).toFixed(2)}</td>
                        <td class="text-center">
                            <a href="${urlVer}" class="btn btn-sm btn-primary">
                                <i class="fas fa-eye"></i> Ver lotes
                            </a>
                        </td>
                    </tr>`;
            });
        })
        .catch(err => {
            console.error(err);
            tablaBody.innerHTML = '<tr><td colspan="6" class="text-center text-danger">Error al conectar con el servidor.</td></tr>';
        });
}


function verLotesIndividuales(id, nombre) {
    const tablaBody = document.querySelector('table tbody');
    tablaBody.innerHTML = `<tr><td colspan="6" class="text-center">📂 Desglosando lotes de: ${nombre}...</td></tr>`;

    // Usamos el ID del producto para traer sus piezas
    fetch(`{{ url('/inventario/consulta/lotes') }}/${id}`)
        .then(res => res.json())
        .then(data => {
            tablaBody.innerHTML = '';
            data.forEach(p => {
                tablaBody.innerHTML += `
                    <tr class="table-info">
                        <td>${p.codigo}</td>
                        <td colspan="2"><i class="fa fa-arrow-right"></i> Lote individual</td>
                        <td class="text-end">${parseFloat(p.m).toFixed(2)}</td>
                        <td class="text-end">${parseFloat(p.lb).toFixed(2)}</td>
                        <td class="text-center"><span class="badge badge-success">Disponible</span></td>
                    </tr>`;
            });
            tablaBody.innerHTML += `<tr><td colspan="6" class="text-center"><button class="btn btn-secondary btn-sm" onclick="realizarConsulta()">⬅ Volver al Resumen</button></td></tr>`;
        });
}

function verDetalleLotes(id, nombreProducto) {
    const tablaBody = document.querySelector('table tbody');
    tablaBody.innerHTML = `<tr><td colspan="6" class="text-center">📂 Desglosando lotes de: ${nombreProducto}...</td></tr>`;

    // Ruta hacia tu método de detalles
    fetch(`{{ url('/inventario/consulta/lotes') }}/${id}`)
        .then(res => res.json())
        .then(data => {
            tablaBody.innerHTML = '';

            if (data.length === 0) {
                tablaBody.innerHTML = '<tr><td colspan="6" class="text-center">No hay lotes activos para este producto.</td></tr>';
            } else {
                data.forEach(p => {
                    tablaBody.innerHTML += `
                        <tr class="table-info">
                            <td>${p.codigo_lote}</td>
                            <td>
                                <strong>${p.descripcion}</strong><br>
                                <small class="text-warning">(${p.milimetros} mm / ${p.pulgadas})</small>
                            </td>
                            <td>${p.unidad}</td>
                            <td class="text-end">${parseFloat(p.m).toFixed(2)}</td>
                            <td class="text-end">${parseFloat(p.lb).toFixed(2)}</td>
                            <td class="text-center"><span class="badge badge-success">Disponible</span></td>
                        </tr>`;
                });
            }
            // Botón para volver al resumen sumado
            tablaBody.innerHTML += `<tr><td colspan="6" class="text-center"><button class="btn btn-dark btn-sm" onclick="realizarConsulta()">⬅ VOLVER AL RESUMEN</button></td></tr>`;
        });
}

function verDetalleEnOtraPagina(idProducto) {
    const tablaBody = document.querySelector('table tbody');
    tablaBody.innerHTML = '<tr><td colspan="6" class="text-center">📂 Cargando piezas detalladas...</td></tr>';

    fetch("{{ url('/inventario/consulta/lotes') }}/" + idProducto)
        .then(res => res.json())
        .then(data => {
            tablaBody.innerHTML = '';
            data.forEach(p => {
                // Ahora usamos los datos reales del JOIN
                const metros = parseFloat(p.m).toFixed(2);
                const libras = parseFloat(p.lb).toFixed(2);

                tablaBody.innerHTML += `
                    <tr class="table-info">
                        <td>${p.codigo}</td>
                        <td>
                            <strong>${p.descripcion}</strong><br>
                            <span style="color: #f59e0b; font-weight: bold; font-size: 0.85em;">
                                (${p.milimetros} mm / ${p.pulgadas})
                            </span>
                        </td>
                        <td>${p.unidad}</td>
                        <td class="text-end">${metros}</td>
                        <td class="text-end">${libras}</td>
                        <td class="text-center">
                            <span class="badge badge-success">Disponible</span>
                        </td>
                    </tr>`;
            });
            // Botón para regresar al resumen (el que ya te funciona)
            tablaBody.innerHTML += `<tr><td colspan="6" class="text-center"><button class="btn btn-dark btn-sm" onclick="realizarConsulta()">⬅ VOLVER AL RESUMEN</button></td></tr>`;
        })
        .catch(err => {
            tablaBody.innerHTML = '<tr><td colspan="6" class="text-center text-danger">Error al cargar piezas.</td></tr>';
        });
}
</script>
@endsection
