@extends('layouts.app')

@section('content')
<style>
    .btn-eliminar-lote-erp {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        background-color: #dc2626;
        color: #ffffff !important;
        border: 1px solid #b91c1c;
        border-radius: 5px;
        padding: 4px 10px;
        font-size: 11.5px;
        font-weight: 700;
        cursor: pointer;
        text-decoration: none !important;
        box-shadow: 0 1px 2px rgba(0, 0, 0, 0.14);
        transition: background-color 0.15s ease, transform 0.1s ease;
        margin-left: 6px;
    }
    .btn-eliminar-lote-erp:hover {
        background-color: #b91c1c;
    }
    .btn-bitacora-lotes-erp {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background-color: #334155;
        color: #ffffff !important;
        border: 1px solid #1e293b;
        border-radius: 6px;
        padding: 7px 13px;
        font-size: 12.5px;
        font-weight: 700;
        cursor: pointer;
        text-decoration: none !important;
        margin-right: 6px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.15);
    }
    .btn-bitacora-lotes-erp:hover {
        background-color: #1e293b;
    }
    .bitacora-modal-overlay {
        display: none;
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, 0.65);
        z-index: 9999;
        align-items: center;
        justify-content: center;
        padding: 20px;
    }
    .bitacora-modal-box {
        background: #ffffff;
        color: #0f172a;
        width: 100%;
        max-width: 920px;
        max-height: 85vh;
        border-radius: 10px;
        box-shadow: 0 15px 35px rgba(0, 0, 0, 0.3);
        display: flex;
        flex-direction: column;
        overflow: hidden;
    }
    .bitacora-modal-header {
        background: #0f172a;
        color: #ffffff;
        padding: 14px 20px;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .bitacora-modal-body {
        padding: 18px 20px;
        overflow-y: auto;
    }
    .bitacora-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 12.5px;
    }
    .bitacora-table th {
        background: #f1f5f9;
        color: #334155;
        text-transform: uppercase;
        font-size: 11px;
        padding: 9px 10px;
        border: 1px solid #cbd5e1;
        text-align: left;
    }
    .bitacora-table td {
        padding: 9px 10px;
        border: 1px solid #e2e8f0;
        vertical-align: top;
        color: #1e293b;
    }
</style>
<div class="container">

    {{-- =========================
            ENCABEZADO
       ========================== --}}

    {{-- 🟢 LÓGICA DE MEDIDAS Y UBICACIÓN --}}
    @php
        // Validamos si existen las columnas en el objeto $producto
        $mm   = floatval($producto->milimetros ?? 0);
        $plg  = $producto->pulgadas ?? null;
        $textoMedidas = "";

        if ($mm > 0 || ($plg && $plg != '-')) {
            $txtMM  = $mm > 0 ? "$mm mm" : '';
            $txtPLG = ($plg && $plg != '-') ? "$plg plg" : '';
            $sep    = ($txtMM && $txtPLG) ? ' / ' : '';

            $textoMedidas = "($txtMM $sep $txtPLG)";
        }

        // ✨ MAGIA: Buscamos el nombre de la ubicación si no viene cargado ✨
        if (!isset($producto->nombre_ubicacion) && isset($producto->id_ubicacion)) {
            $ubiEncontrada = \DB::table('ubicaciones')
                ->where('id_ubicacion', $producto->id_ubicacion)
                ->first();
            $producto->nombre_ubicacion = $ubiEncontrada ? $ubiEncontrada->nombre : 'Sin Ubicación';
        }

        // Permiso para eliminar lotes y consultar bitácora: Administrador (1) y Superusuario (4)
        $puedeGestionarLotes = auth()->check() && in_array((int) auth()->user()->id_rol, [1, 4], true);

        $bitacoraEliminados = collect();
        if ($puedeGestionarLotes && \Illuminate\Support\Facades\Schema::hasTable('bitacora_lotes_eliminados')) {
            $bitacoraEliminados = \DB::table('bitacora_lotes_eliminados')
                ->where('id_empresa', session('idEmpresa'))
                ->where('id_producto', $producto->id_producto)
                ->orderBy('fecha_eliminacion', 'desc')
                ->get();
        }
    @endphp

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="mb-0">
                {{ $producto->descripcion }}

                {{-- ✨ AQUÍ AGREGAMOS LAS MEDIDAS EN NARANJA ✨ --}}
                @if($textoMedidas)
                    <span style="color: #d97706; font-size: 0.8em; font-weight: bold; margin: 0 5px;">
                        {{ $textoMedidas }}
                    </span>
                @endif

                <small class="text-muted" style="font-size: 0.6em;">({{ $producto->codigo }})</small>
            </h3>

            <span class="badge bg-info text-dark mt-2">
                Total Disponible: {{ number_format($producto->stock_metros, 4) }} Mts
            </span>
            <span class="badge bg-success mt-2">
                Peso Total: {{ number_format($producto->peso_total_libras, 2) }} Lbs
            </span>
            
            {{-- ✨ UBICACIÓN EN EL ENCABEZADO (CON ICONO) ✨ --}}
            <span class="badge bg-dark mt-2">
                <i class="fa-solid fa-location-dot text-warning"></i> {{ $producto->nombre_ubicacion ?? 'Sin Ubicación' }}
            </span>
        </div>

        <div>
            @if($puedeGestionarLotes && $bitacoraEliminados->count() > 0)
                <button type="button"
                        class="btn-bitacora-lotes-erp"
                        onclick="abrirModalBitacoraLotes()"
                        title="Consultar historial de lotes eliminados de este producto">
                    <i class="fa-solid fa-clock-rotate-left"></i>
                    Bitácora Eliminados ({{ $bitacoraEliminados->count() }})
                </button>
            @endif
            <a href="{{ route('inventario.etiquetas.index', ['id_familia' => $producto->id_familia, 'id_producto' => $producto->id_producto]) }}"
               class="btn btn-warning text-dark me-2 shadow-sm"
               title="Seleccionar e imprimir viñetas de este producto">
                <i class="fa-solid fa-tags me-1"></i> Imprimir Viñetas
            </a>
            <a href="{{ route('inventario.inventario.consulta') }}" class="btn btn-secondary shadow-sm">
                <i class="fa-solid fa-arrow-left me-1"></i> Volver
            </a>
        </div>
    </div>

    {{-- =========================
            LISTADO DE LOTES
       ========================== --}}
    @php
        // Solo lotes activos de la empresa actual
        $lotesReales = \App\Models\Inventario\Lote::where('id_producto', $producto->id_producto)
                        ->where('id_empresa', session('idEmpresa'))
                        ->where('eliminado', 0)
                        ->with('piezas')
                        ->orderBy('fecha_ingreso', 'desc')
                        ->orderBy('id_lote', 'desc')
                        ->get();
    @endphp
    @forelse ($lotesReales as $lote)
        @php
            $piezasActivasLote = $lote->piezas->where('eliminado', 0);
            $metrosActivosLote = (float) $piezasActivasLote->sum('cantidad_metros_actual');
            $librasActivasLote = (float) $lote->peso_total_libras;
            $esLoteDeCompra    = !empty($lote->id_compra) && (int) $lote->id_compra > 0;
        @endphp
        <div class="card mb-4 shadow-sm">
            <div class="card-header bg-light d-flex justify-content-between align-items-center">
                <div>
                    <strong>Lote:</strong> {{ $lote->codigo }}
                    <span class="mx-2">|</span>
                    <small class="text-muted">Ingreso: {{ \Carbon\Carbon::parse($lote->fecha_ingreso)->format('d/m/Y') }}</small>
                </div>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <span class="badge bg-secondary">Piezas: {{ $lote->piezas->count() }}</span>
                    <span class="badge bg-secondary">Peso Lote: {{ number_format($lote->peso_total_libras, 2) }} Lbs</span>
                    <a href="{{ route('inventario.etiquetas.imprimir', ['id_lote' => $lote->id_lote]) }}"
                       target="_blank"
                       class="btn btn-sm btn-outline-primary fw-semibold"
                       style="font-size: 11px; padding: 3px 9px;"
                       title="Imprimir Viñetas de todas las piezas de este Lote">
                        <i class="fa-solid fa-tags me-1"></i> Imprimir Viñetas
                    </a>
                    @if($puedeGestionarLotes)
                        <button type="button"
                                class="btn-eliminar-lote-erp"
                                data-id-lote="{{ $lote->id_lote }}"
                                data-codigo="{{ $lote->codigo }}"
                                data-fecha="{{ \Carbon\Carbon::parse($lote->fecha_ingreso)->format('d/m/Y') }}"
                                data-piezas="{{ $piezasActivasLote->count() }}"
                                data-metros="{{ number_format($metrosActivosLote, 4, '.', '') }}"
                                data-libras="{{ number_format($librasActivasLote, 2, '.', '') }}"
                                data-es-compra="{{ $esLoteDeCompra ? '1' : '0' }}"
                                data-id-compra="{{ $lote->id_compra ?? '' }}"
                                onclick="confirmarEliminacionLote(this)"
                                title="Eliminar este lote (solo si no tiene salidas ni pertenece a una Compra formal)">
                            <i class="fa-solid fa-trash-can"></i> Eliminar Lote
                        </button>
                    @endif
                </div>
            </div>

            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm table-striped mb-0">
                        <thead class="table-primary">
                            <tr>
                                <th style="width: 20%">Código Pieza</th>
                                <th>Estado</th>
                                <th class="text-end">Longitud Inicial</th>
                                <th class="text-end">Longitud Actual</th>
                                <th class="text-end">Peso Actual</th>
                                <th class="text-center">Ubicación</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($lote->piezas as $pieza)
                                <tr>
                                    <td class="fw-bold">{{ $pieza->codigo }}</td>
                                    <td>
                                        @if($pieza->eliminado)
                                            <span class="badge bg-danger">ANULADA</span>
                                        @elseif($pieza->cantidad_metros_actual == 0)
                                            <span class="badge bg-secondary">AGOTADA</span>
                                        @elseif($pieza->cantidad_metros_actual < $pieza->cantidad_metros_inicial)
                                            <span class="badge bg-warning text-dark">RECORTADA</span>
                                        @else
                                            <span class="badge bg-success">NUEVA</span>
                                        @endif
                                    </td>
                                    <td class="text-end">{{ number_format($pieza->cantidad_metros_inicial, 4) }} m</td>

                                    <td class="text-end {{ $pieza->cantidad_metros_actual < $pieza->cantidad_metros_inicial ? 'text-danger fw-bold' : '' }}">
                                        {{ number_format($pieza->cantidad_metros_actual, 4) }} m
                                    </td>

                                    <td class="text-end">{{ number_format($pieza->peso_libras_actual, 2) }} lb</td>
                                    
                                    {{-- ✨ AQUÍ ESTÁ EL CAMBIO DE VISIBILIDAD MÁGICA ✨ --}}
                                    <td class="text-center">
                                        {{-- Usamos un badge sólido con fondo oscuro y texto blanco para máximo contraste --}}
                                        <span class="badge bg-dark text-white fw-bold" style="font-size: 0.95em; padding: 5px 10px; border-radius: 4px;">
                                            <i class="fa-solid fa-map-pin text-warning me-1"></i> {{ $producto->nombre_ubicacion ?? 'Sin Ubicación' }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-3">
                                        No hay piezas activas en este lote.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer text-muted" style="font-size: 0.8rem;">
                Relación Peso/Longitud: {{ number_format($lote->relacion_cantidad_peso, 4) }}
            </div>
        </div>
    @empty
        <div class="alert alert-warning text-center">
            Este producto no tiene lotes activos registrados.
        </div>
    @endforelse

</div>

@if($puedeGestionarLotes)
    {{-- MODAL DE BITÁCORA DE LOTES ELIMINADOS --}}
    <div id="modalBitacoraLotes" class="bitacora-modal-overlay" onclick="if(event.target === this) cerrarModalBitacoraLotes()">
        <div class="bitacora-modal-box">
            <div class="bitacora-modal-header">
                <div style="font-weight: 700; font-size: 15px;">
                    <i class="fa-solid fa-clock-rotate-left" style="color: #38bdf8; margin-right: 6px;"></i>
                    Bitácora de Lotes Eliminados — {{ $producto->descripcion }} ({{ $producto->codigo }})
                </div>
                <button type="button"
                        onclick="cerrarModalBitacoraLotes()"
                        style="background: transparent; border: none; color: #ffffff; font-size: 18px; cursor: pointer;">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
            <div class="bitacora-modal-body">
                @if($bitacoraEliminados->isEmpty())
                    <p style="text-align: center; color: #64748b; margin: 20px 0;">No hay lotes eliminados registrados para este producto.</p>
                @else
                    <table class="bitacora-table">
                        <thead>
                            <tr>
                                <th>Fecha / Hora</th>
                                <th>Lote</th>
                                <th style="text-align: right;">Baja Aplicada</th>
                                <th>Eliminado Por</th>
                                <th>Motivo Registrado</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($bitacoraEliminados as $b)
                                @php
                                    $piezasJson = json_decode($b->detalle_piezas ?? '[]', true) ?: [];
                                @endphp
                                <tr>
                                    <td style="white-space: nowrap; font-weight: 600;">
                                        {{ \Carbon\Carbon::parse($b->fecha_eliminacion)->format('d/m/Y H:i:s') }}
                                    </td>
                                    <td>
                                        <strong style="color: #dc2626;">{{ $b->codigo_lote }}</strong>
                                        @if(!empty($b->fecha_ingreso_lote))
                                            <div style="font-size: 11px; color: #64748b;">
                                                Ingreso: {{ \Carbon\Carbon::parse($b->fecha_ingreso_lote)->format('d/m/Y') }}
                                            </div>
                                        @endif
                                    </td>
                                    <td style="text-align: right; white-space: nowrap;">
                                        <div><strong>{{ $b->total_piezas_eliminadas }}</strong> piezas</div>
                                        <div style="color: #0369a1; font-weight: 700;">-{{ number_format((float) $b->metros_eliminados, 4) }} m</div>
                                        <div style="color: #475569; font-size: 11px;">-{{ number_format((float) $b->libras_eliminadas, 2) }} lb</div>
                                    </td>
                                    <td>
                                        <div style="font-weight: 700;">{{ $b->nombre_usuario ?? ('ID ' . $b->id_usuario) }}</div>
                                        @if(!empty($b->ip_origen))
                                            <div style="font-size: 11px; color: #64748b;">IP: {{ $b->ip_origen }}</div>
                                        @endif
                                    </td>
                                    <td>
                                        <div>{{ $b->motivo }}</div>
                                        @if(count($piezasJson) > 0)
                                            <details style="margin-top: 5px; font-size: 11px; color: #475569;">
                                                <summary style="cursor: pointer; font-weight: 600; color: #2563eb;">
                                                    Ver piezas dadas de baja ({{ count($piezasJson) }})
                                                </summary>
                                                <ul style="margin: 4px 0 0 16px; padding: 0;">
                                                    @foreach($piezasJson as $pj)
                                                        <li>{{ $pj['codigo'] ?? '-' }} — {{ number_format((float) ($pj['metros_eliminados'] ?? 0), 4) }} m</li>
                                                    @endforeach
                                                </ul>
                                            </details>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        </div>
    </div>

    <script>
        function abrirModalBitacoraLotes() {
            const modal = document.getElementById('modalBitacoraLotes');
            if (modal) modal.style.display = 'flex';
        }

        function cerrarModalBitacoraLotes() {
            const modal = document.getElementById('modalBitacoraLotes');
            if (modal) modal.style.display = 'none';
        }

        function confirmarEliminacionLote(btn) {
            const idLote = btn.getAttribute('data-id-lote');
            const codigo = btn.getAttribute('data-codigo');
            const fecha = btn.getAttribute('data-fecha');
            const piezas = btn.getAttribute('data-piezas');
            const metros = btn.getAttribute('data-metros');
            const libras = btn.getAttribute('data-libras');
            const esCompra = btn.getAttribute('data-es-compra') === '1';
            const idCompra = btn.getAttribute('data-id-compra');

            if (esCompra) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Lote vinculado a Compra',
                    text: `El lote ${codigo} proviene de una Compra formal registrada (Compra #${idCompra}) y no puede eliminarse desde esta pantalla. Solo se permite eliminar lotes de Carga Inicial o Ajuste.`,
                    confirmButtonColor: '#2563eb'
                });
                return;
            }

            Swal.fire({
                icon: 'warning',
                title: `¿Eliminar Lote ${codigo}?`,
                html: `
                    <div style="text-align: left; font-size: 13.5px; color: #1e293b;">
                        <div style="background: #fef2f2; border: 1px solid #fecaca; border-radius: 8px; padding: 10px 12px; margin-bottom: 12px;">
                            <div><strong>Lote:</strong> ${codigo} <span style="color:#64748b;">(Ingreso: ${fecha})</span></div>
                            <div><strong>Piezas a dar de baja:</strong> ${piezas}</div>
                            <div><strong>Total a descontar:</strong> ${metros} m | ${libras} lb</div>
                        </div>
                        <p style="font-size: 12px; color: #475569; margin: 0 0 8px 0;">
                            Si alguna pieza ya tuvo <strong>movimientos de salida</strong>, cortes o cotizaciones activas, el sistema bloqueará la operación automáticamente.
                        </p>
                        <label for="motivo_eliminar_lote" style="display:block; font-weight:700; font-size:12.5px; color:#0f172a; margin-bottom:4px;">
                            Motivo de eliminación (obligatorio para bitácora):
                        </label>
                        <textarea id="motivo_eliminar_lote"
                                  rows="3"
                                  maxlength="500"
                                  placeholder="Ej: Lote duplicado con carga de inventario inicial, se ingresó por error como ajuste..."
                                  style="width:100%; box-sizing:border-box; border:1px solid #94a3b8; border-radius:6px; padding:8px; font-size:13px; color:#0f172a; background:#ffffff;"></textarea>
                    </div>
                `,
                showCancelButton: true,
                confirmButtonText: 'Sí, eliminar lote',
                cancelButtonText: 'Cancelar',
                confirmButtonColor: '#dc2626',
                cancelButtonColor: '#64748b',
                showLoaderOnConfirm: true,
                preConfirm: () => {
                    const txt = document.getElementById('motivo_eliminar_lote');
                    const motivo = txt ? txt.value.trim() : '';
                    if (motivo.length < 5) {
                        Swal.showValidationMessage('Debe escribir el motivo de eliminación (mínimo 5 caracteres).');
                        return false;
                    }

                    const csrfMeta = document.querySelector('meta[name="csrf-token"]');
                    const token = csrfMeta ? csrfMeta.getAttribute('content') : '{{ csrf_token() }}';

                    return fetch("{{ route('inventario.ajuste.eliminar_lote') }}", {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': token,
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: JSON.stringify({
                            id_lote: idLote,
                            motivo: motivo
                        })
                    })
                    .then(async (response) => {
                        const data = await response.json().catch(() => ({}));
                        if (!response.ok || data.status !== 'success') {
                            throw new Error(data.message || 'No se pudo eliminar el lote.');
                        }
                        return data;
                    })
                    .catch((error) => {
                        Swal.showValidationMessage(error.message);
                    });
                },
                allowOutsideClick: () => !Swal.isLoading()
            }).then((result) => {
                if (result.isConfirmed && result.value) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Lote eliminado',
                        text: result.value.message,
                        confirmButtonColor: '#16a34a'
                    }).then(() => {
                        window.location.reload();
                    });
                }
            });
        }
    </script>
@endif
@endsection