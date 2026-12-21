@extends('layouts.app')

@section('content')
<style>
    /* Contenedor Principal */
    .kardex-master-panel {
        background: #1e293b;
        padding: 20px 24px;
        border-radius: 12px;
        border: 1px solid #334155;
        box-shadow: 0 4px 14px rgba(0, 0, 0, 0.2);
        margin-bottom: 20px;
    }

    .kardex-master-panel,
    .kardex-master-panel *,
    .kardex-master-panel *::before,
    .kardex-master-panel *::after {
        box-sizing: border-box !important;
    }

    .kardex-row-top {
        display: grid;
        grid-template-columns: minmax(0, 1fr) minmax(0, 1.35fr);
        gap: 16px;
        align-items: flex-end;
        margin-bottom: 16px;
    }

    .kardex-row-bottom {
        display: grid;
        grid-template-columns: minmax(0, 1.4fr) minmax(0, 1fr) minmax(0, 1fr) auto;
        gap: 16px;
        align-items: flex-end;
    }

    @media (max-width: 992px) {
        .kardex-row-top,
        .kardex-row-bottom {
            grid-template-columns: minmax(0, 1fr);
        }
    }

    .kardex-input-group {
        display: flex;
        flex-direction: column;
        min-width: 0;
    }

    .lbl-kardex {
        font-size: 11.5px !important;
        font-weight: 700 !important;
        color: #38bdf8 !important;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 6px !important;
        display: flex !important;
        align-items: center;
        justify-content: space-between;
        gap: 6px;
    }

    /* Selectores / Inputs */
    .select-acerosal {
        width: 100%;
        min-width: 0;
        height: 42px;
        padding: 8px 12px;
        border: 1px solid #475569 !important;
        border-radius: 8px !important;
        font-size: 13.5px;
        background-color: #0f172a !important;
        color: #f8fafc !important;
        outline: none;
        transition: border-color 0.2s, box-shadow 0.2s;
    }

    .select-acerosal:focus {
        border-color: #38bdf8 !important;
        box-shadow: 0 0 0 3px rgba(56, 189, 248, 0.25) !important;
    }

    .select-acerosal:disabled {
        background-color: #1e293b !important;
        color: #64748b !important;
        border-color: #334155 !important;
        cursor: not-allowed;
    }

    .select-acerosal option {
        background-color: #0f172a;
        color: #f8fafc;
    }

    /* Botones */
    .kardex-actions {
        display: flex;
        gap: 10px;
    }

    .btn-acerosal {
        height: 42px;
        padding: 0 20px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        border-radius: 8px;
        font-weight: 700;
        font-size: 13px;
        text-decoration: none !important;
        border: none;
        color: white !important;
        cursor: pointer;
        white-space: nowrap;
        transition: all 0.15s ease;
    }

    .btn-blue { background: #2563eb; }
    .btn-blue:hover { background: #1d4ed8; }

    .btn-red { background: #dc2626; }
    .btn-red:hover { background: #b91c1c; }

    .btn-acerosal:active { transform: scale(0.97); }

    /* ===== COMBOBOX ESTILO CRM ===== */
    .cb-cuenta { font-size: 11px; color: #94a3b8; font-weight: 400; text-transform: none; font-family: monospace; letter-spacing: 0; white-space: nowrap; }
    .cb-filtros { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); gap: 8px; margin-bottom: 8px; min-width: 0; }
    .cb-filtro { position: relative; min-width: 0; }
    .cb-filtro span { position: absolute; left: 10px; top: 0; bottom: 0; display: flex; align-items: center; font-size: 10px; font-weight: 700; pointer-events: none; z-index: 1; }
    .cb-mm span { color: #34d399; }
    .cb-plg span { color: #fbbf24; }
    .cb-filtro input { width: 100%; min-width: 0; height: 34px; background: #0f172a !important; border-radius: 8px !important; color: #f8fafc !important; font-size: 12px; outline: none; padding: 4px 8px 4px 36px !important; }
    .cb-mm input { border: 1px solid #059669 !important; }
    .cb-plg input { border: 1px solid #d97706 !important; }
    .cb-filtro input:disabled { background: #1e293b !important; border-color: #334155 !important; cursor: not-allowed; }
    .cb-wrap { position: relative; min-width: 0; width: 100%; }
    .cb-wrap .cb-icono { position: absolute; left: 12px; top: 0; height: 42px; display: flex; align-items: center; font-size: 12px; color: #64748b; pointer-events: none; z-index: 1; }
    .cb-input { width: 100% !important; min-width: 0 !important; padding-left: 32px !important; padding-right: 58px !important; cursor: text !important; }
    .cb-input.cb-seleccionado { border-color: #38bdf8 !important; font-weight: 700; }
    .cb-btn-icono { position: absolute; top: 0; height: 42px; width: 26px; display: flex; align-items: center; justify-content: center; background: transparent !important; border: none !important; color: #94a3b8; cursor: pointer; padding: 0 !important; z-index: 2; }
    .cb-btn-icono:hover { color: #f8fafc; }
    #kfLimpiar, #kpLimpiar { right: 30px; }
    #kfToggle, #kpToggle { right: 4px; }
    #kfChevron, #kpChevron { font-size: 12px; transition: transform .15s; }
    #kfChevron.abierto, #kpChevron.abierto { transform: rotate(180deg); color: #38bdf8; }
    .cb-color-dot { width: 10px; height: 10px; border-radius: 999px; border: 1px solid rgba(0,0,0,.18); flex-shrink: 0; display: inline-block; }
    .cb-code-pill { font-family: monospace; font-size: 10px; padding: 1px 6px; border-radius: 4px; background: #f1f5f9; color: #475569; margin-left: 6px; }
    .cb-item.hl .cb-code-pill { background: rgba(255,255,255,.22); color: #fff; }
    .cb-lista { position: absolute; left: 0; right: 0; top: 46px; background: #fff; border: 1px solid #cbd5e1; border-radius: 12px; box-shadow: 0 18px 40px rgba(0,0,0,.45); z-index: 1000; max-height: 280px; overflow-y: auto; min-width: 100%; }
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
    input[type="date"].select-acerosal::-webkit-calendar-picker-indicator { filter: invert(1); cursor: pointer; }
</style>

<div class="kardex-master-panel">
    <form action="{{ route('inventario.ajuste.kardex') }}" method="GET" id="formKardex">
        {{-- FILA 1: Calidad y Medida/Producto con buscador estilo CRM --}}
        <div class="kardex-row-top">
            <div class="kardex-input-group">
                <label class="lbl-kardex">
                    <span><i class="fa-solid fa-sitemap"></i> 1. Calidad / Familia</span>
                    <span id="kfCuenta" class="cb-cuenta">{{ $familias->count() }} calidad(es)</span>
                </label>

                <div class="cb-wrap" id="kfWrap">
                    <i class="fa-solid fa-magnifying-glass cb-icono"></i>
                    <input type="text" id="kfBuscar" class="select-acerosal cb-input" autocomplete="off"
                           placeholder="Buscar calidad (ej. K-500, 4140, 1045, Inox)...">
                    <button type="button" id="kfLimpiar" class="cb-btn-icono" style="display:none;" title="Limpiar calidad">
                        <i class="fa-solid fa-circle-xmark"></i>
                    </button>
                    <button type="button" id="kfToggle" class="cb-btn-icono" title="Mostrar calidades">
                        <i class="fa-solid fa-chevron-down" id="kfChevron"></i>
                    </button>

                    <div id="kfLista" class="cb-lista" style="display:none;"></div>
                </div>
                <input type="hidden" id="sel-familia-kardex" name="id_familia" value="{{ request('id_familia') }}">
            </div>

            <div class="kardex-input-group">
                <label class="lbl-kardex">
                    <span><i class="fa-solid fa-box"></i> 2. Medida / Producto</span>
                    <span id="kpCuenta" class="cb-cuenta"></span>
                </label>

                <div class="cb-filtros">
                    <div class="cb-filtro cb-mm">
                        <span>MM</span>
                        <input type="text" id="kpFiltroMm" {{ request()->filled('id_familia') ? '' : 'disabled' }} placeholder="Filtrar mm (ej. 25, 50)" autocomplete="off">
                    </div>
                    <div class="cb-filtro cb-plg">
                        <span>PLG</span>
                        <input type="text" id="kpFiltroPlg" {{ request()->filled('id_familia') ? '' : 'disabled' }} placeholder="Filtrar plg (ej. 1, 1 1/2)" autocomplete="off">
                    </div>
                </div>

                <div class="cb-wrap" id="kpWrap">
                    <i class="fa-solid fa-magnifying-glass cb-icono"></i>
                    <input type="text" id="kpBuscar" class="select-acerosal cb-input" {{ request()->filled('id_familia') ? '' : 'disabled' }} autocomplete="off"
                           placeholder="{{ request()->filled('id_familia') ? 'Buscar y seleccionar medida, código o descripción...' : '-- Primero elija calidad --' }}">
                    <button type="button" id="kpLimpiar" class="cb-btn-icono" style="display:none;" title="Limpiar medida">
                        <i class="fa-solid fa-circle-xmark"></i>
                    </button>
                    <button type="button" id="kpToggle" class="cb-btn-icono" title="Mostrar medidas">
                        <i class="fa-solid fa-chevron-down" id="kpChevron"></i>
                    </button>

                    <div id="kpLista" class="cb-lista" style="display:none;"></div>
                </div>
                <input type="hidden" id="sel-producto-kardex" name="id_producto" value="{{ request('id_producto') }}">
            </div>
        </div>

        {{-- FILA 2: Pieza, Fechas y Acciones --}}
        <div class="kardex-row-bottom">
            <div class="kardex-input-group">
                <label class="lbl-kardex"><span><i class="fa-solid fa-barcode"></i> 3. Pieza (Opcional)</span></label>
                <select id="sel-pieza-kardex" name="id_pieza" class="select-acerosal" {{ request()->filled('id_producto') ? '' : 'disabled' }}>
                    <option value="">-- Todas --</option>
                </select>
            </div>

            <div class="kardex-input-group">
                <label class="lbl-kardex"><span><i class="fa-regular fa-calendar"></i> 4. Desde</span></label>
                <input type="date" name="fecha_inicio" class="select-acerosal" value="{{ request('fecha_inicio') }}">
            </div>

            <div class="kardex-input-group">
                <label class="lbl-kardex"><span><i class="fa-regular fa-calendar"></i> 5. Hasta</span></label>
                <input type="date" name="fecha_fin" class="select-acerosal" value="{{ request('fecha_fin') }}">
            </div>

            <div class="kardex-actions">
                <button type="submit" class="btn-acerosal btn-blue">
                    <i class="fas fa-search"></i> CONSULTAR
                </button>
                <a href="{{ route('inventario.ajuste.exportar_pdf', request()->all()) }}" class="btn-acerosal btn-red">
                    <i class="fas fa-file-pdf"></i> PDF
                </a>
            </div>
        </div>
    </form>
</div>

    @if(!$hayConsulta)
    <div class="kardex-master-panel" style="text-align: center; padding: 50px 20px;">
        <i class="fa-solid fa-filter" style="font-size: 40px; color: #94a3b8; margin-bottom: 12px;"></i>
        <h5 style="color: #475569; font-weight: 700; margin-bottom: 6px;">Seleccione los filtros para consultar el Kardex</h5>
        <p style="color: #64748b; margin: 0;">Elija la <strong>Calidad</strong> y el <strong>Producto</strong> (y opcionalmente un rango de fechas) y presione <strong>CONSULTAR</strong>.</p>
    </div>
    @else
    <div class="card-detalle-pieza">
        <h4 style="color: #60a5fa;"><i class="fa-solid fa-history"></i> Movimientos Registrados</h4>
        <table class="table table-dark table-hover mb-0">
        <thead>
            <tr class="text-uppercase small" style="letter-spacing: 1px;">
                <th class="py-3">Fecha / Hora</th>
                <th class="py-3">Descripcion</th>
                <th class="py-3 text-center">Pieza</th>
                <th class="py-3">Tipo / Origen</th>
                <th class="py-3 text-end">Metros (Neto)</th>
                <th class="py-3 text-end text-warning">Tolerancia (mts)</th>
                <th class="py-3 text-end text-info">Peso (lbs)</th>
                <th class="py-3 text-end">Total Salida (mts)</th>
                <th class="py-3 text-end">Saldo Global</th>
                <th>Observaciones</th>
            </tr>
        </thead>
    <tbody>
        @if(request('fecha_inicio') && $movimientos->onFirstPage())
        <tr>
            <td colspan="8" class="text-end fw-bold text-uppercase small">
                Saldo inicial al {{ date('d/m/Y', strtotime(request('fecha_inicio'))) }}
            </td>
            <td class="text-end" style="color: #fbbf24; font-weight: bold;">{{ number_format($saldoInicial, 4) }} mts</td>
            <td></td>
        </tr>
        @endif
        @forelse($movimientos as $m)
        <tr>
            <td class="text-muted small">
                {{ date('d/m/Y H:i', strtotime($m->fecha)) }}
            </td>
<td>
            <div class="fw-bold text-dark" style="font-size: 0.9rem;">
                {{ $m->producto_nombre }}
            </div>

            {{-- Lógica de medidas en naranja --}}
            @php
                $mm = floatval($m->milimetros ?? 0);
                $plg = $m->pulgadas ?? '-';
            @endphp
            @if($mm > 0 || ($plg && $plg != '-'))
                <span style="color: #d97706; font-weight: bold; font-size: 0.85em;">
                    ({{ $mm > 0 ? $mm.' mm' : '' }} {{ ($mm > 0 && $plg != '-') ? '/' : '' }} {{ $plg != '-' ? $plg.' plg' : '' }})
                </span>
            @endif
        </td>

            <td class="text-center small fw-semibold" style="white-space: nowrap;">
                @if(!empty($m->pieza_codigo))
                    {{ $m->pieza_codigo }} - {{ number_format($m->pieza_longitud_mostrar ?? 0, 4) }} m
                @else
                    -
                @endif
            </td>

            <td>
                <span class="badge {{ str_contains(strtolower($m->tipo), 'entrada') ? 'bg-success' : 'bg-danger' }} py-1 px-2 mb-1" style="font-size: 9px;">
                    {{ strtoupper(str_replace('_', ' ', $m->tipo)) }}
                </span><br>
                <small class="fw-bold text-uppercase text-secondary">{{ $m->origen ?? 'N/A' }}</small>
            </td>

            {{-- Metros Netos (Lo que pidió el cliente) --}}
<td class="text-end fw-bold">
    @php
        // 🔮 MAGIA: Si la retirada tiene datos (>0), la usamos.
        // Si es 0, usamos la cantidad original.
        $valorReal = ($m->cantidad_total_retirada > 0)
            ? $m->cantidad_total_retirada
            : $m->cantidad;
    @endphp
    {{ number_format($valorReal, 4) }}
</td>

            {{-- Merma en Metros (Tolerancia) --}}
            <td class="text-end text-warning">
                {{ number_format($m->tolerancia_aplicada ?? 0, 4) }}
            </td>

            {{-- Peso Neto en Libras (El 15.60 o 10.40) --}}
            <td class="text-end text-info fw-bold">
            @php $pesoReal = floatval($m->peso_neto_libras) > 0 ? $m->peso_neto_libras : $m->peso; @endphp
            {{ number_format($pesoReal + ($m->merma_libras_grabada ?? 0), 2) }}
            </td>

            {{-- Total Retirado (Metros + Merma) --}}
{{-- Columna Total Salida --}}
        <td class="text-end">
            {{-- 🔮 MAGIA: Sin condiciones. Si en la DB hay 300, aquí pone 300. --}}
            {{ number_format($m->cantidad_total_retirada, 4) }}
        </td>

            {{-- Saldo Dinámico --}}
            <td class="text-end" style="color: #fbbf24; font-weight: bold;">
                {{ number_format($m->saldo_dinamico_global, 4) }} mts
            </td>

                <td style="max-width: 200px; font-size: 0.85rem;">
        {{ $m->comentario }}
    </td>
            </tr>
        @empty
            <tr>
                <td colspan="10" class="text-center py-4 text-muted">No hay movimientos para este producto en el periodo seleccionado.</td>
            </tr>
        @endforelse
    </tbody>



<tfoot style="border-top: 3px solid #3b82f6; background-color: rgba(15, 23, 42, 0.8);">
    <tr class="fw-bold text-white">
        <td colspan="7" class="text-end py-3 text-uppercase small">Resumen del Periodo (Mts):</td>
        <td class="text-end py-2">
            <div class="text-success small">
                <i class="fas fa-arrow-up"></i> +{{ number_format($totalEntradas, 4) }}
            </div>
            <div class="text-danger small">
                <i class="fas fa-arrow-down"></i> -{{ number_format($totalSalidas, 4) }}
            </div>
        </td>
        <td class="text-end py-3" style="background-color: rgba(251, 191, 36, 0.1);">
            <span class="text-warning h5 mb-0">{{ number_format($saldoFinal, 4) }} mts</span>
        </td>
        <td></td>
    </tr>
</tfoot>
</table>
    </div>

    {{-- Paginación Automática --}}
    <div class="d-flex justify-content-center mt-4">
        {{ $movimientos->links('pagination::bootstrap-5') }}
    </div>
    @endif
</div>

@php
    $familiasKardexJson = collect($familias ?? [])->map(function ($f) {
        return [
            'id_familia' => (int) $f->id_familia,
            'nombre' => (string) ($f->nombre ?? ''),
            'codigo' => (string) ($f->codigo ?? ''),
            'descripcion' => (string) ($f->descripcion ?? ''),
            'detalle_color' => (string) ($f->detalle_color ?? ''),
        ];
    })->values();

    $productosKardexJson = collect($productos ?? [])->map(function ($p) {
        return [
            'id_producto' => (int) $p->id_producto,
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
document.addEventListener('DOMContentLoaded', function() {
    const selFam = document.getElementById('sel-familia-kardex');
    const selProd = document.getElementById('sel-producto-kardex');
    const selPieza = document.getElementById('sel-pieza-kardex');
    const urlProductosFamilia = "{{ route('inventario.productos.familia', ['id_familia' => ':id']) }}";
    const piezaInicial = @json((string) request('id_pieza', ''));

    function kNorm(s) {
        return String(s ?? '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/\s+/g, ' ').trim();
    }
    function kCompact(s) {
        return kNorm(s).replace(/[^a-z0-9]/g, '');
    }
    function kEsc(s) {
        return String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    }

    // ===== NIVEL 3: Cargar piezas de un producto =====
    function cargarPiezasKardex(idProducto, idPiezaPreselect = '') {
        if (!idProducto) {
            selPieza.innerHTML = '<option value="">-- Todas --</option>';
            selPieza.disabled = true;
            return;
        }

        selPieza.innerHTML = '<option value="">⏳ Cargando piezas...</option>';
        selPieza.disabled = true;

        fetch(`/inventario/ajustes/lotes/${idProducto}`)
            .then(res => res.json())
            .then(async lotes => {
                selPieza.innerHTML = '<option value="">-- Todas --</option>';
                for (const lote of (Array.isArray(lotes) ? lotes : [])) {
                    try {
                        const r = await fetch(`/inventario/ajustes/piezas/${lote.id_lote}`);
                        const piezas = await r.json();
                        (Array.isArray(piezas) ? piezas : []).forEach(pieza => {
                            const mts = pieza.cantidad_metros_actual || 0;
                            const cod = pieza.codigo || pieza.id_pieza;
                            const selected = String(idPiezaPreselect) === String(pieza.id_pieza) ? ' selected' : '';
                            selPieza.innerHTML += `<option value="${pieza.id_pieza}"${selected}>Pieza: ${kEsc(cod)} (${mts} mts)</option>`;
                        });
                    } catch (e) {}
                }
                selPieza.disabled = false;
            })
            .catch(() => {
                selPieza.innerHTML = '<option value="">-- Todas --</option>';
                selPieza.disabled = true;
            });
    }

    // ===== COMBOBOX 2: MEDIDA / PRODUCTO =====
    const KP = {
        raw: @json($productosKardexJson),
        cargando: false,
        abierto: false,
        editando: false,
        idx: 0,
        seleccionado: null,
        visibles: []
    };

    const kpEl = {
        buscar: document.getElementById('kpBuscar'),
        mm: document.getElementById('kpFiltroMm'),
        plg: document.getElementById('kpFiltroPlg'),
        lista: document.getElementById('kpLista'),
        limpiar: document.getElementById('kpLimpiar'),
        toggle: document.getElementById('kpToggle'),
        chevron: document.getElementById('kpChevron'),
        cuenta: document.getElementById('kpCuenta')
    };

    function kpFormatear(p) {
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

    function kpFiltrar() {
        const valMM = kNorm(kpEl.mm.value);
        const valPLG = kNorm(kpEl.plg.value);
        const cleanMM = valMM.replace(/\s*mm/g, '').trim();
        const cleanPLG = valPLG.replace(/\s*(plg|pulg|")/g, '').trim();
        const rawTxt = KP.editando ? kpEl.buscar.value : '';
        const q = kNorm(rawTxt);
        const qc = kCompact(rawTxt);

        const res = KP.raw.filter(p => {
            const sMM = kNorm(p.milimetros);
            const okMM = valMM === '' || sMM.includes(valMM) || (cleanMM !== '' && sMM.includes(cleanMM));
            const sPLG = kNorm(p.pulgadas);
            const okPLG = valPLG === '' || sPLG.includes(valPLG) || (cleanPLG !== '' && sPLG.includes(cleanPLG));
            const base = `${p.codigo || ''} ${p.descripcion || ''} ${p.milimetros || ''} ${p.pulgadas || ''}`;
            const okQ = q === '' || kNorm(base).includes(q) || (qc.length >= 2 && kCompact(base).includes(qc));
            return okMM && okPLG && okQ;
        }).map(kpFormatear);

        res.sort((a, b) => a.texto.localeCompare(b.texto, 'es', { numeric: true, sensitivity: 'base' }));
        return res;
    }

    function kpRender() {
        KP.visibles = kpFiltrar();
        if (KP.idx >= KP.visibles.length) KP.idx = Math.max(0, KP.visibles.length - 1);
        kpEl.cuenta.textContent = KP.raw.length ? `${KP.visibles.length} medida(s) disponible(s)` : '';

        if (!KP.visibles.length) {
            kpEl.lista.innerHTML = '<div class="cb-vacio"><i class="fa-solid fa-box-open"></i><br>No se encontraron medidas con los filtros actuales.</div>';
            return;
        }

        kpEl.lista.innerHTML = KP.visibles.map((it, i) => {
            const clases = ['cb-item'];
            if (i === KP.idx) clases.push('hl');
            else if (String(it.p.id_producto) === String(selProd.value)) clases.push('sel');
            const badge = it.tieneStock
                ? `<span class="cb-badge">Stock: ${it.metros.toFixed(2)} m</span>`
                : `<span class="cb-badge sin">SIN INVENTARIO</span>`;
            const sub = [it.p.codigo ? 'Cód: ' + kEsc(it.p.codigo) : '', kEsc(it.p.descripcion || '')].filter(Boolean).join(' &nbsp; ');
            return `<button type="button" class="${clases.join(' ')}" data-i="${i}">
                        <div style="min-width:0; flex:1;">
                            <div class="cb-item-titulo">${kEsc(it.texto)}</div>
                            <div class="cb-item-sub">${sub}</div>
                        </div>
                        ${badge}
                    </button>`;
        }).join('');

        const hl = kpEl.lista.querySelector('.cb-item.hl');
        if (hl) hl.scrollIntoView({ block: 'nearest' });
    }

    function kpAbrir(mostrarTodos = false) {
        if (!KP.raw.length || KP.cargando) return;
        if (mostrarTodos) KP.editando = false;
        KP.abierto = true;
        KP.idx = 0;
        kpEl.lista.style.display = 'block';
        kpEl.chevron.classList.add('abierto');
        kpRender();
    }

    function kpCerrar() {
        KP.abierto = false;
        KP.editando = false;
        kpEl.lista.style.display = 'none';
        kpEl.chevron.classList.remove('abierto');
        if (KP.seleccionado) kpEl.buscar.value = KP.seleccionado.texto;
    }

    function kpElegir(it) {
        if (!it) return;
        KP.seleccionado = it;
        selProd.value = it.p.id_producto;
        kpEl.buscar.value = it.texto;
        kpEl.buscar.classList.add('cb-seleccionado');
        kpEl.limpiar.style.display = 'flex';
        kpCerrar();
        cargarPiezasKardex(String(it.p.id_producto));
    }

    function kpReset(placeholder, habilitar) {
        KP.raw = [];
        KP.seleccionado = null;
        KP.editando = false;
        KP.abierto = false;
        selProd.value = '';
        kpEl.buscar.value = '';
        kpEl.buscar.classList.remove('cb-seleccionado');
        kpEl.buscar.disabled = !habilitar;
        kpEl.buscar.placeholder = placeholder;
        kpEl.mm.value = '';
        kpEl.plg.value = '';
        kpEl.mm.disabled = !habilitar;
        kpEl.plg.disabled = !habilitar;
        kpEl.limpiar.style.display = 'none';
        kpEl.lista.style.display = 'none';
        kpEl.chevron.classList.remove('abierto');
        kpEl.cuenta.textContent = '';
    }

    function cargarProductosKardex(familiaId) {
        cargarPiezasKardex('');
        if (!familiaId) {
            kpReset('-- Primero elija calidad --', false);
            return;
        }
        kpReset('Cargando medidas...', false);
        KP.cargando = true;

        fetch(urlProductosFamilia.replace(':id', familiaId))
            .then(res => res.json())
            .then(data => {
                KP.cargando = false;
                KP.raw = Array.isArray(data) ? data : [];
                kpEl.buscar.disabled = false;
                kpEl.mm.disabled = false;
                kpEl.plg.disabled = false;
                kpEl.buscar.placeholder = 'Buscar y seleccionar medida, código o descripción...';
                kpEl.cuenta.textContent = `${KP.raw.length} medida(s) disponible(s)`;
            })
            .catch(() => {
                KP.cargando = false;
                kpReset('Error al cargar medidas', false);
            });
    }

    kpEl.buscar.addEventListener('focus', () => kpAbrir());
    kpEl.buscar.addEventListener('click', () => { if (!KP.abierto) kpAbrir(); });
    kpEl.buscar.addEventListener('input', () => {
        if (KP.seleccionado) {
            KP.seleccionado = null;
            selProd.value = '';
            kpEl.buscar.classList.remove('cb-seleccionado');
            cargarPiezasKardex('');
        }
        KP.editando = true;
        kpEl.limpiar.style.display = kpEl.buscar.value ? 'flex' : 'none';
        if (!KP.abierto) kpAbrir(); else { KP.idx = 0; kpRender(); }
    });
    kpEl.buscar.addEventListener('keydown', (e) => {
        if (e.key === 'ArrowDown') {
            e.preventDefault();
            if (!KP.abierto) kpAbrir(); else { KP.idx = Math.min(KP.idx + 1, KP.visibles.length - 1); kpRender(); }
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            KP.idx = Math.max(KP.idx - 1, 0); kpRender();
        } else if (e.key === 'Enter') {
            if (KP.abierto && KP.visibles[KP.idx]) { e.preventDefault(); kpElegir(KP.visibles[KP.idx]); }
        } else if (e.key === 'Escape') {
            e.preventDefault(); kpCerrar();
        }
    });
    [kpEl.mm, kpEl.plg].forEach(inp => {
        inp.addEventListener('focus', () => kpAbrir());
        inp.addEventListener('input', () => { if (!KP.abierto) kpAbrir(); else { KP.idx = 0; kpRender(); } });
        inp.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') { e.preventDefault(); if (KP.visibles[KP.idx]) kpElegir(KP.visibles[KP.idx]); }
            else if (e.key === 'ArrowDown') { e.preventDefault(); KP.idx = Math.min(KP.idx + 1, KP.visibles.length - 1); kpRender(); }
            else if (e.key === 'ArrowUp') { e.preventDefault(); KP.idx = Math.max(KP.idx - 1, 0); kpRender(); }
            else if (e.key === 'Escape') { kpCerrar(); }
        });
    });
    kpEl.lista.addEventListener('mousedown', (e) => {
        const btn = e.target.closest('.cb-item');
        if (!btn) return;
        e.preventDefault();
        kpElegir(KP.visibles[parseInt(btn.dataset.i, 10)]);
    });
    kpEl.lista.addEventListener('mousemove', (e) => {
        const btn = e.target.closest('.cb-item');
        if (!btn) return;
        const i = parseInt(btn.dataset.i, 10);
        if (i !== KP.idx) {
            KP.idx = i;
            kpEl.lista.querySelectorAll('.cb-item').forEach((el, k) => el.classList.toggle('hl', k === i));
        }
    });
    kpEl.toggle.addEventListener('click', () => { if (!kpEl.buscar.disabled) (KP.abierto ? kpCerrar() : kpAbrir(true)); });
    kpEl.limpiar.addEventListener('click', () => {
        KP.seleccionado = null;
        KP.editando = false;
        selProd.value = '';
        kpEl.buscar.value = '';
        kpEl.buscar.classList.remove('cb-seleccionado');
        kpEl.mm.value = '';
        kpEl.plg.value = '';
        kpEl.limpiar.style.display = 'none';
        cargarPiezasKardex('');
        if (KP.raw.length) kpAbrir(true);
    });

    // ===== COMBOBOX 1: CALIDAD / FAMILIA =====
    const KF = {
        raw: @json($familiasKardexJson),
        abierto: false,
        editando: false,
        idx: 0,
        seleccionado: null,
        visibles: []
    };

    const kfEl = {
        buscar: document.getElementById('kfBuscar'),
        lista: document.getElementById('kfLista'),
        limpiar: document.getElementById('kfLimpiar'),
        toggle: document.getElementById('kfToggle'),
        chevron: document.getElementById('kfChevron'),
        cuenta: document.getElementById('kfCuenta')
    };

    function kfFiltrar() {
        const rawTxt = KF.editando ? kfEl.buscar.value : '';
        const q = kNorm(rawTxt);
        const qc = kCompact(rawTxt);
        const res = KF.raw.filter(f => {
            if (!q) return true;
            const base = `${f.nombre || ''} ${f.codigo || ''} ${f.descripcion || ''}`;
            return kNorm(base).includes(q) || (qc.length >= 2 && kCompact(base).includes(qc));
        });
        res.sort((a, b) => a.nombre.localeCompare(b.nombre, 'es', { numeric: true, sensitivity: 'base' }));
        return res;
    }

    function kfRender() {
        KF.visibles = kfFiltrar();
        if (KF.idx >= KF.visibles.length) KF.idx = Math.max(0, KF.visibles.length - 1);
        kfEl.cuenta.textContent = `${KF.visibles.length} calidad(es)`;

        if (!KF.visibles.length) {
            kfEl.lista.innerHTML = `<div class="cb-vacio"><i class="fa-solid fa-magnifying-glass-minus"></i><br>No se encontró ninguna calidad con "<strong>${kEsc(kfEl.buscar.value)}</strong>".</div>`;
            return;
        }

        kfEl.lista.innerHTML = KF.visibles.map((f, i) => {
            const clases = ['cb-item'];
            if (i === KF.idx) clases.push('hl');
            else if (String(f.id_familia) === String(selFam.value)) clases.push('sel');
            const dot = f.detalle_color ? `<span class="cb-color-dot" style="background-color:${kEsc(f.detalle_color)};"></span>` : '';
            const cod = (f.codigo && f.codigo !== f.nombre) ? `<span class="cb-code-pill">${kEsc(f.codigo)}</span>` : '';
            const desc = f.descripcion ? `<div class="cb-item-sub">${kEsc(f.descripcion)}</div>` : '';
            return `<button type="button" class="${clases.join(' ')}" data-i="${i}">
                        <div style="min-width:0; flex:1;">
                            <div class="cb-item-titulo" style="display:flex; align-items:center; gap:6px; flex-wrap:wrap;">${dot}<span>${kEsc(f.nombre)}</span>${cod}</div>
                            ${desc}
                        </div>
                    </button>`;
        }).join('');

        const hl = kfEl.lista.querySelector('.cb-item.hl');
        if (hl) hl.scrollIntoView({ block: 'nearest' });
    }

    function kfAbrir(mostrarTodos = false) {
        if (mostrarTodos) KF.editando = false;
        KF.abierto = true;
        KF.idx = 0;
        kfEl.lista.style.display = 'block';
        kfEl.chevron.classList.add('abierto');
        kfRender();
    }

    function kfCerrar() {
        KF.abierto = false;
        KF.editando = false;
        kfEl.lista.style.display = 'none';
        kfEl.chevron.classList.remove('abierto');
        if (KF.seleccionado) kfEl.buscar.value = KF.seleccionado.nombre;
    }

    function kfElegir(f) {
        if (!f) return;
        KF.seleccionado = f;
        selFam.value = f.id_familia;
        kfEl.buscar.value = f.nombre;
        kfEl.buscar.classList.add('cb-seleccionado');
        kfEl.limpiar.style.display = 'flex';
        kfCerrar();
        cargarProductosKardex(String(f.id_familia));
    }

    kfEl.buscar.addEventListener('focus', () => kfAbrir());
    kfEl.buscar.addEventListener('click', () => { if (!KF.abierto) kfAbrir(); });
    kfEl.buscar.addEventListener('input', () => {
        if (KF.seleccionado) {
            KF.seleccionado = null;
            selFam.value = '';
            kfEl.buscar.classList.remove('cb-seleccionado');
            cargarProductosKardex('');
        }
        KF.editando = true;
        kfEl.limpiar.style.display = kfEl.buscar.value ? 'flex' : 'none';
        if (!KF.abierto) kfAbrir(); else { KF.idx = 0; kfRender(); }
    });
    kfEl.buscar.addEventListener('keydown', (e) => {
        if (e.key === 'ArrowDown') {
            e.preventDefault();
            if (!KF.abierto) kfAbrir(); else { KF.idx = Math.min(KF.idx + 1, KF.visibles.length - 1); kfRender(); }
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            KF.idx = Math.max(KF.idx - 1, 0); kfRender();
        } else if (e.key === 'Enter') {
            if (KF.abierto && KF.visibles[KF.idx]) { e.preventDefault(); kfElegir(KF.visibles[KF.idx]); }
        } else if (e.key === 'Escape') {
            e.preventDefault(); kfCerrar();
        }
    });
    kfEl.lista.addEventListener('mousedown', (e) => {
        const btn = e.target.closest('.cb-item');
        if (!btn) return;
        e.preventDefault();
        kfElegir(KF.visibles[parseInt(btn.dataset.i, 10)]);
    });
    kfEl.lista.addEventListener('mousemove', (e) => {
        const btn = e.target.closest('.cb-item');
        if (!btn) return;
        const i = parseInt(btn.dataset.i, 10);
        if (i !== KF.idx) {
            KF.idx = i;
            kfEl.lista.querySelectorAll('.cb-item').forEach((el, k) => el.classList.toggle('hl', k === i));
        }
    });
    kfEl.toggle.addEventListener('click', () => (KF.abierto ? kfCerrar() : kfAbrir(true)));
    kfEl.limpiar.addEventListener('click', () => {
        KF.seleccionado = null;
        KF.editando = false;
        selFam.value = '';
        kfEl.buscar.value = '';
        kfEl.buscar.classList.remove('cb-seleccionado');
        kfEl.limpiar.style.display = 'none';
        cargarProductosKardex('');
        kfAbrir(true);
        kfEl.buscar.focus();
    });

    document.addEventListener('click', (e) => {
        if (KF.abierto && !e.target.closest('#kfWrap')) kfCerrar();
        if (KP.abierto && !e.target.closest('#kpWrap') && !e.target.closest('.cb-filtros')) kpCerrar();
    });

    // ===== RESTAURAR SELECCIÓN ACTUAL TRAS CONSULTAR =====
    if (selFam.value) {
        const famActual = KF.raw.find(f => String(f.id_familia) === String(selFam.value));
        if (famActual) {
            KF.seleccionado = famActual;
            kfEl.buscar.value = famActual.nombre;
            kfEl.buscar.classList.add('cb-seleccionado');
            kfEl.limpiar.style.display = 'flex';
        }
        kpEl.cuenta.textContent = `${KP.raw.length} medida(s) disponible(s)`;
    }
    if (selProd.value) {
        const prodRaw = KP.raw.find(p => String(p.id_producto) === String(selProd.value));
        if (prodRaw) {
            const it = kpFormatear(prodRaw);
            KP.seleccionado = it;
            kpEl.buscar.value = it.texto;
            kpEl.buscar.classList.add('cb-seleccionado');
            kpEl.limpiar.style.display = 'flex';
        }
        cargarPiezasKardex(selProd.value, piezaInicial);
    }
});
</script>

@endsection
