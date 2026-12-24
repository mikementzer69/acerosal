@extends('layouts.app')

@section('content')

<style>
/* --------------------------
   ESTILO PARA PANTALLA
--------------------------- */
.show-container {
    background: #0b1d38;
    padding: 25px;
    border-radius: 12px;
    color: #fff;
    max-width: 900px;
    margin: auto;
}

.show-title {
    font-size: 22px;
    font-weight: bold;
    margin-bottom: 15px;
}

.show-box {
    background: #102544;
    padding: 20px;
    border-radius: 10px;
    margin-bottom: 20px;
}

.show-table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 15px;
}

.show-table th {
    background: #17345c;
    padding: 10px;
    border-bottom: 1px solid #2d4f7c;
    text-align: left;
}

.show-table td {
    padding: 10px;
    border-bottom: 1px solid #1b3357;
}

.total-row td {
    font-weight: bold;
    background: #122b4c;
}

/* --------------------------
   ESTILO PARA IMPRESIÓN
--------------------------- */
@media print {

    body, html {
        background: white !important;
        color: black !important;
    }

    .show-container {
        background: white !important;
        color: black !important;
        box-shadow: none !important;
    }

    .show-box {
        background: white !important;
        border: 1px solid #ccc !important;
    }

    .show-table th {
        background: #eaeaea !important;
        color: #000 !important;
        border: 1px solid #999 !important;
    }

    .show-table td {
        border: 1px solid #ccc !important;
    }

    .total-row td {
        background: #f0f0f0 !important;
        font-weight: bold !important;
    }

    .btn, .erp-actions {
        display: none !important;
    }
}

</style>

<div class="show-container">

    @if(session('msg'))
        <div class="form-alert">{{ session('msg') }}</div>
    @endif
    @if(session('error'))
        <div class="form-alert" style="background:#ffdddd; color:#a20000;">{{ session('error') }}</div>
    @endif

    <h2 class="show-title">
        📘 Asiento Contable {{ $asiento->numero_partida ? $asiento->numero_partida : ('#' . $asiento->id) }}
    </h2>

    <div class="show-box">
        <p><strong>Tipo:</strong> {{ $asiento->tipo_partida ?: 'D' }} — {{ \App\Models\Asiento::TIPOS_PARTIDA[$asiento->tipo_partida ?? 'D'] ?? 'Diario' }}</p>
        <p><strong>Estado:</strong> {{ strtoupper($asiento->estado ?: ($asiento->activo ? 'borrador' : 'anulado')) }}</p>
        @if($asiento->origen_modulo)
            <p><strong>Origen automático:</strong> {{ $asiento->origen_modulo }} #{{ $asiento->origen_id }}</p>
        @endif
        <p><strong>Fecha:</strong> {{ $asiento->fecha ? \Carbon\Carbon::parse($asiento->fecha)->format('Y-m-d') : '' }}</p>
        <p><strong>Descripción:</strong> {{ $asiento->descripcion }}</p>
    </div>

    <div class="show-box">
        <h4>Detalle del Asiento</h4>

        <table class="show-table">
            <thead>
                <tr>
                    <th>Cuenta</th>
                    <th>Detalle</th>
                    <th>Debe</th>
                    <th>Haber</th>
                </tr>
            </thead>

            <tbody>
        @foreach($asiento->detalles as $detalle)
            <tr style="
                @if($detalle->debe > 0)
                    background-color: rgba(0, 150, 0, 0.35);
                @elseif($detalle->haber > 0)
                    background-color: rgba(200, 0, 0, 0.35);
                @endif
            ">
                <td>{{ $detalle->cuenta->codigo }} - {{ $detalle->cuenta->nombre }}</td>
                <td>{{ $detalle->descripcion }}</td>
                <td>{{ number_format($detalle->debe, 2) }}</td>
                <td>{{ number_format($detalle->haber, 2) }}</td>
            </tr>
        @endforeach


            <tr class="total-row">
                <td colspan="2" style="text-align:right;">Totales:</td>
                <td>{{ number_format($asiento->total_debe, 2) }}</td>
                <td>{{ number_format($asiento->total_haber, 2) }}</td>
            </tr>
            </tbody>

        </table>
    </div>

    <div class="erp-actions" style="margin-top:20px; display:flex; flex-wrap:wrap; gap:10px; align-items:center;">
        <a href="{{ route('asientos.index') }}" class="btn-secondary">← Volver</a>

        @if(($asiento->estado ?? 'borrador') === 'borrador')
            <form method="POST" action="{{ route('asientos.aprobar', $asiento->id) }}" style="display:inline;"
                  onsubmit="return confirm('¿Aprobar esta partida? Una vez aprobada no podrá editarse y entrará en la mayorización.');">
                @csrf
                <button type="submit" class="btn-primary" style="background:#15803d;">
                    <i class="fa-solid fa-check"></i> Aprobar Partida
                </button>
            </form>
            <a href="{{ route('asientos.edit', $asiento->id) }}" class="btn-secondary">
                <i class="fa-solid fa-pen-to-square"></i> Editar Borrador
            </a>
        @endif

        <button onclick="window.print()" class="btn-primary">
            🖨 Imprimir
        </button>
    </div>

</div>

@endsection
