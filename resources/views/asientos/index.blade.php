@extends('layouts.app')

@section('content')

<div class="erp-section">

    <h2 class="erp-title">
        <i class="fa-solid fa-book"></i> Asientos Contables
    </h2>

    {{-- ALERTAS --}}
    @if(session('msg'))
        <div class="form-alert">{{ session('msg') }}</div>
    @endif
    @if(session('error'))
        <div class="form-alert" style="background:#ffdddd; color:#a20000;">{{ session('error') }}</div>
    @endif

    {{-- FILTROS --}}
    <div class="filter-box" style="margin-bottom:14px;">
        <form method="GET" action="{{ route('asientos.index') }}" style="display:flex; flex-wrap:wrap; gap:10px; align-items:flex-end;">
            <div>
                <label style="display:block; font-size:0.82rem; font-weight:600;">Tipo</label>
                <select name="tipo_partida" class="search-input" style="min-width:150px;">
                    <option value="">Todos</option>
                    @foreach(\App\Models\Asiento::TIPOS_PARTIDA as $cod => $lbl)
                        <option value="{{ $cod }}" {{ ($tipoPartida ?? '') === $cod ? 'selected' : '' }}>
                            {{ $cod }} — {{ $lbl }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label style="display:block; font-size:0.82rem; font-weight:600;">Estado</label>
                <select name="estado" class="search-input" style="min-width:140px;">
                    <option value="">Todos</option>
                    <option value="borrador" {{ ($estado ?? '') === 'borrador' ? 'selected' : '' }}>Borrador</option>
                    <option value="aprobado" {{ ($estado ?? '') === 'aprobado' ? 'selected' : '' }}>Aprobado</option>
                    <option value="anulado"  {{ ($estado ?? '') === 'anulado' ? 'selected' : '' }}>Anulado</option>
                </select>
            </div>
            <div>
                <label style="display:block; font-size:0.82rem; font-weight:600;">Origen</label>
                <select name="origen_modulo" class="search-input" style="min-width:160px;">
                    <option value="">Todos</option>
                    <option value="MANUAL"         {{ ($origenModulo ?? '') === 'MANUAL' ? 'selected' : '' }}>Manual</option>
                    <option value="CXC_PAGO"       {{ ($origenModulo ?? '') === 'CXC_PAGO' ? 'selected' : '' }}>CxC Pagos</option>
                    <option value="CXP_PAGO"       {{ ($origenModulo ?? '') === 'CXP_PAGO' ? 'selected' : '' }}>CxP Pagos</option>
                    <option value="BANCO_MOV"      {{ ($origenModulo ?? '') === 'BANCO_MOV' ? 'selected' : '' }}>Banco Mov.</option>
                    <option value="BANCO_TRASPASO" {{ ($origenModulo ?? '') === 'BANCO_TRASPASO' ? 'selected' : '' }}>Traspasos</option>
                </select>
            </div>
            <button type="submit" class="btn-primary" style="padding:7px 14px;">
                <i class="fa-solid fa-magnifying-glass"></i> Filtrar
            </button>
            <a href="{{ route('asientos.index') }}" class="btn-secondary" style="padding:7px 14px;">Limpiar</a>
        </form>
    </div>

    {{-- ACCIONES --}}
    <div class="erp-actions" style="display:flex; flex-wrap:wrap; gap:10px; align-items:center;">
        <a class="btn-primary" href="{{ route('asientos.create') }}">
            ➕ Nuevo Asiento
        </a>
        <a class="btn-secondary" href="{{ route('mayorizacion.index') }}" style="display:inline-flex; align-items:center; gap:6px;">
            <i class="fa-solid fa-calculator"></i> Mayorizar Mes
        </a>
        <a class="btn-secondary" href="{{ route('contabilidad.config.index') }}" style="display:inline-flex; align-items:center; gap:6px;">
            <i class="fa-solid fa-sliders"></i> Matriz Contable
        </a>
        @if(($totalBorrador ?? 0) > 0)
            <span style="font-size:0.86rem; color:#b45309; font-weight:600; margin-left:auto;">
                <i class="fa-solid fa-clock"></i> {{ $totalBorrador }} partida(s) en borrador pendiente(s) de aprobación
            </span>
        @endif
    </div>

    <p class="erp-total">Resultados: {{ $asientos->total() }}</p>

    {{-- FORMULARIO APROBACIÓN POR LOTE --}}
    <form method="POST" action="{{ route('asientos.aprobar_lote') }}" id="formAprobarLote">
        @csrf
        <div style="margin-bottom:10px; display:flex; align-items:center; gap:10px;">
            <button type="submit" class="btn-primary" style="padding:6px 14px; font-size:0.86rem;"
                    onclick="return confirm('¿Aprobar las partidas en borrador seleccionadas?');">
                <i class="fa-solid fa-check-double"></i> Aprobar seleccionadas
            </button>
            <span style="font-size:0.8rem; color:#627d98;">Solo las partidas <strong>Aprobadas</strong> afectan saldos al mayorizar.</span>
        </div>

        {{-- TABLA --}}
        <div class="erp-table-container">
            <table class="erp-table">
                <thead>
                    <tr>
                        <th style="width:32px; text-align:center;">
                            <input type="checkbox" id="chkAllBorrador" title="Seleccionar borradores">
                        </th>
                        <th>Partida</th>
                        <th>Tipo</th>
                        <th>Fecha</th>
                        <th>Descripción</th>
                        <th>Origen</th>
                        <th>Total Debe</th>
                        <th>Total Haber</th>
                        <th>Estado</th>
                        <th style="width:170px; text-align:center;">Acciones</th>
                    </tr>
                </thead>

                <tbody>
                @forelse($asientos as $a)
                    @php $est = $a->estado ?: ($a->activo ? 'borrador' : 'anulado'); @endphp
                    <tr>
                        <td style="text-align:center;">
                            @if($est === 'borrador')
                                <input type="checkbox" name="ids[]" value="{{ $a->id }}" class="chk-borrador">
                            @endif
                        </td>
                        <td><strong>{{ $a->numero_partida ?: ('#' . $a->id) }}</strong></td>
                        <td>{{ $a->tipo_partida ?: 'D' }}</td>
                        <td>{{ $a->fecha ? \Carbon\Carbon::parse($a->fecha)->format('Y-m-d') : '' }}</td>
                        <td>{{ $a->descripcion }}</td>
                        <td>{{ $a->origen_modulo ?: 'MANUAL' }}</td>
                        <td>${{ number_format($a->total_debe, 2) }}</td>
                        <td>${{ number_format($a->total_haber, 2) }}</td>
                        <td>
                            @if($est === 'aprobado')
                                <span style="color:#15803d; font-weight:600;">Aprobado</span>
                            @elseif($est === 'anulado')
                                <span style="color:#b91c1c; font-weight:600;">Anulado</span>
                            @else
                                <span style="color:#b45309; font-weight:600;">Borrador</span>
                            @endif
                        </td>

                        <td class="erp-actions-cell">
                            {{-- VER --}}
                            <a href="{{ route('asientos.show', $a->id) }}"
                               class="btn-table btn-edit"
                               title="Ver">
                                <i class="fa-solid fa-eye"></i>
                            </a>

                            @if($est === 'borrador')
                                {{-- APROBAR INDIVIDUAL --}}
                                <button type="submit"
                                        formaction="{{ route('asientos.aprobar', $a->id) }}"
                                        formmethod="POST"
                                        class="btn-table"
                                        style="background:#15803d; color:#fff;"
                                        title="Aprobar partida"
                                        onclick="return confirm('¿Aprobar esta partida?');">
                                    <i class="fa-solid fa-check"></i>
                                </button>

                                {{-- EDITAR --}}
                                <a href="{{ route('asientos.edit', $a->id) }}"
                                   class="btn-table btn-edit"
                                   title="Editar">
                                    <i class="fa-solid fa-pen-to-square"></i>
                                </a>

                                {{-- ELIMINAR --}}
                                <button type="submit"
                                        formaction="{{ route('asientos.destroy', $a->id) }}"
                                        formmethod="POST"
                                        class="btn-table btn-delete"
                                        title="Eliminar borrador"
                                        onclick="if(confirm('¿Seguro que deseas eliminar esta partida en borrador?')){ this.form.querySelector('.js-method-override').value='DELETE'; return true; } return false;">
                                    <i class="fa-solid fa-trash"></i>
                                </button>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" class="no-results">
                            No hay asientos registrados.
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <input type="hidden" name="_method" value="POST" class="js-method-override">
    </form>

    {{-- PAGINACIÓN --}}
    <div class="erp-pagination">
        {{ $asientos->links() }}
    </div>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const chkAll = document.getElementById('chkAllBorrador');
    if (chkAll) {
        chkAll.addEventListener('change', function () {
            document.querySelectorAll('.chk-borrador').forEach(cb => cb.checked = chkAll.checked);
        });
    }
});
</script>

@endsection
