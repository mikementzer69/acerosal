<?php

namespace App\Http\Controllers;

use App\Models\Asiento;
use App\Models\AsientoDetalle;
use App\Models\Cuenta;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\ContabilidadService;
use App\Models\CierreContable;
use Carbon\Carbon;

class AsientoController extends Controller

{
    public function index(Request $request)
    {
        $estado = $request->input('estado');
        $tipoPartida = $request->input('tipo_partida');
        $origenModulo = $request->input('origen_modulo');

        $query = Asiento::query();

        if ($estado) {
            $query->where('estado', $estado);
        }
        if ($tipoPartida) {
            $query->where('tipo_partida', $tipoPartida);
        }
        if ($origenModulo) {
            if ($origenModulo === 'MANUAL') {
                $query->whereNull('origen_modulo');
            } else {
                $query->where('origen_modulo', $origenModulo);
            }
        }

        $asientos = $query->orderBy('fecha', 'desc')
            ->orderBy('id', 'desc')
            ->paginate(20)
            ->withQueryString();

        $totalBorrador = Asiento::where('estado', 'borrador')->count();

        return view('asientos.index', compact('asientos', 'estado', 'tipoPartida', 'origenModulo', 'totalBorrador'));
    }

    public function create()
    {
        $cuentas = Cuenta::orderBy('codigo')->get();
        return view('asientos.create', compact('cuentas'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'fecha'          => 'required|date',
            'descripcion'    => 'nullable|string',
            'cuenta_id.*'    => 'required|exists:cuentas,id',
            'debe.*'         => 'nullable|numeric|min:0',
            'haber.*'        => 'nullable|numeric|min:0',
        ]);

        // Validaciones de doble partida
        $total_debe  = array_sum($request->debe ?? []);
        $total_haber = array_sum($request->haber ?? []);

        if ($total_debe != $total_haber) {
            return back()
                ->withErrors(['msg' => 'El asiento no cuadra: el total del debe debe ser igual al total del haber.'])
                ->withInput();
        }

        DB::beginTransaction();

        try {
            $asiento = Asiento::create([
                'idEmpresa' => session('idEmpresa'),
                'fecha' => $request->fecha,
                'descripcion' => $request->descripcion,
                'total_debe' => $total_debe,
                'total_haber' => $total_haber,
                'activo' => 1
            ]);


      foreach ($request->cuenta_id as $i => $cuentaId) {

            AsientoDetalle::create([
                'idEmpresa' => session('idEmpresa'),
                'asiento_id' => $asiento->id,
                'cuenta_id' => $cuentaId,
                'descripcion' => $request->detalle[$i],
                'debe' => $request->debe[$i],
                'haber' => $request->haber[$i],
            ]);

        }


            DB::commit();

            return redirect()->route('asientos.index')
                ->with('msg', 'Asiento registrado correctamente');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['msg' => 'Error al registrar asiento: '.$e->getMessage()]);
        }
    }

public function show(Asiento $asiento)
{
    // Aseguramos que cargue detalles + la cuenta relacionada
    $asiento->load(['detalles.cuenta']);

    return view('asientos.show', compact('asiento'));
}

public function edit($id)
{
    $asiento = Asiento::with('detalles')->where('id', $id)
                       ->where('idEmpresa', session('idEmpresa'))
                       ->firstOrFail();

    if (($asiento->estado ?? 'borrador') !== 'borrador') {
        return redirect()->route('asientos.show', $asiento->id)
            ->with('error', 'Solo las partidas en estado BORRADOR pueden editarse.');
    }

    $cuentas = Cuenta::where('idEmpresa', session('idEmpresa'))
                     ->where('es_movimiento', 1)
                     ->orderBy('codigo')
                     ->get();

    return view('asientos.edit', compact('asiento', 'cuentas'));
}

public function update(Request $request, $id)
{
    $asiento = Asiento::where('id', $id)
                      ->where('idEmpresa', session('idEmpresa'))
                      ->firstOrFail();

    if (($asiento->estado ?? 'borrador') !== 'borrador') {
        return redirect()->route('asientos.show', $asiento->id)
            ->with('error', 'No se puede modificar una partida aprobada o anulada.');
    }

    // Validar
    $request->validate([
        'fecha'        => 'required|date',
        'descripcion'  => 'required|string|max:255',
        'cuenta_id.*'  => 'required|exists:cuentas,id',
        'detalle.*'    => 'nullable|string',
        'debe.*'       => 'nullable|numeric|min:0',
        'haber.*'      => 'nullable|numeric|min:0',
    ]);

    // Recalcular totales
    $totalDebe = array_sum($request->debe ?? []);
    $totalHaber = array_sum($request->haber ?? []);

    // Actualizar asiento
    $asiento->update([
        'fecha'        => $request->fecha,
        'descripcion'  => $request->descripcion,
        'total_debe'   => $totalDebe,
        'total_haber'  => $totalHaber,
    ]);

    // Borrar detalles anteriores
    AsientoDetalle::where('asiento_id', $asiento->id)->delete();

    // Insertar nuevas líneas
    foreach ($request->cuenta_id as $i => $cuentaId) {
        AsientoDetalle::create([
            'idEmpresa'   => session('idEmpresa'),
            'asiento_id'  => $asiento->id,
            'cuenta_id'   => $cuentaId,
            'descripcion' => $request->detalle[$i] ?? '',
            'debe'        => $request->debe[$i] ?? 0,
            'haber'       => $request->haber[$i] ?? 0,
        ]);
    }

    return redirect()
        ->route('asientos.index')
        ->with('msg', 'Asiento actualizado correctamente.');
}

public function aprobar($id)
{
    $asiento = Asiento::where('idEmpresa', session('idEmpresa'))
        ->findOrFail((int) $id);

    if (($asiento->estado ?? 'borrador') !== 'borrador') {
        return back()->with('error', 'Esta partida ya no está en estado borrador.');
    }

    if ((float) $asiento->total_debe <= 0 || abs((float) $asiento->total_debe - (float) $asiento->total_haber) > 0.009) {
        return back()->with('error', 'La partida no cuadra (Debe != Haber) y no puede aprobarse.');
    }

    $asiento->update(['estado' => 'aprobado']);

    $etiqueta = $asiento->numero_partida ?: ('#' . $asiento->id);
    return back()->with('msg', "Partida {$etiqueta} aprobada correctamente. Ya se incluirá en la mayorización.");
}

public function aprobarLote(Request $request)
{
    $ids = array_filter(array_map('intval', (array) $request->input('ids', [])));
    if (empty($ids)) {
        return back()->with('error', 'Selecciona al menos una partida en borrador para aprobar.');
    }

    $idEmpresa = (int) session('idEmpresa');
    $aprobadas = 0;
    $omitidas = 0;

    DB::transaction(function () use ($ids, $idEmpresa, &$aprobadas, &$omitidas) {
        $asientos = Asiento::where('idEmpresa', $idEmpresa)
            ->whereIn('id', $ids)
            ->get();

        foreach ($asientos as $a) {
            if (($a->estado ?? 'borrador') !== 'borrador') {
                $omitidas++;
                continue;
            }
            if ((float) $a->total_debe <= 0 || abs((float) $a->total_debe - (float) $a->total_haber) > 0.009) {
                $omitidas++;
                continue;
            }
            $a->update(['estado' => 'aprobado']);
            $aprobadas++;
        }
    });

    return back()->with(
        'msg',
        "Aprobación por lote completada: {$aprobadas} partida(s) aprobada(s)"
        . ($omitidas > 0 ? ", {$omitidas} omitida(s)." : '.')
    );
}

public function destroy($id)
{
    $asiento = Asiento::where('idEmpresa', session('idEmpresa'))
        ->findOrFail((int) $id);

    if (($asiento->estado ?? 'borrador') !== 'borrador') {
        return back()->with('error', 'Solo las partidas en estado BORRADOR pueden eliminarse.');
    }

    $asiento->delete();

    return redirect()->route('asientos.index')
        ->with('msg', 'Partida en borrador eliminada.');
}


}
