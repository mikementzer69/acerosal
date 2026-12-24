<?php

namespace App\Http\Controllers;

use App\Models\ContabilidadConfig;
use App\Models\Cuenta;
use App\Services\Contabilidad\MatrizContableService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ContabilidadConfigController extends Controller
{
    public function index(MatrizContableService $service)
    {
        $idEmpresa = (int) session('idEmpresa');
        $nombreEmpresa = (string) (session('nombreEmpresa') ?: ("Empresa #{$idEmpresa}"));

        $service->asegurarPlantilla($idEmpresa, false);

        $items = ContabilidadConfig::withoutGlobalScope('empresa')
            ->with('cuenta')
            ->where('idEmpresa', $idEmpresa)
            ->orderBy('id')
            ->get();

        $grupos = $items->groupBy('modulo');

        $cuentas = Cuenta::withoutGlobalScope('empresa')
            ->where('idEmpresa', $idEmpresa)
            ->where('activo', 1)
            ->orderBy('codigo')
            ->get();

        $totalClaves = $items->count();
        $asignadas = $items->whereNotNull('cuenta_id')->count();
        $pendientes = $totalClaves - $asignadas;

        return view('contabilidad.config.index', compact(
            'idEmpresa',
            'nombreEmpresa',
            'grupos',
            'cuentas',
            'totalClaves',
            'asignadas',
            'pendientes'
        ));
    }

    public function update(Request $request)
    {
        $idEmpresa = (int) session('idEmpresa');
        $cuentasMap = $request->input('cuentas', []);

        if (!is_array($cuentasMap)) {
            return back()->with('error', 'Formato de datos inválido.');
        }

        // Validar que los IDs enviados pertenezcan a la empresa activa
        $idsValidados = Cuenta::withoutGlobalScope('empresa')
            ->where('idEmpresa', $idEmpresa)
            ->pluck('id')
            ->flip()
            ->toArray();

        $actualizadas = 0;

        DB::transaction(function () use ($idEmpresa, $cuentasMap, $idsValidados, &$actualizadas) {
            foreach ($cuentasMap as $configId => $cuentaId) {
                $cuentaIdFinal = ($cuentaId !== null && $cuentaId !== '') ? (int) $cuentaId : null;
                if ($cuentaIdFinal !== null && !isset($idsValidados[$cuentaIdFinal])) {
                    continue;
                }

                $updated = ContabilidadConfig::withoutGlobalScope('empresa')
                    ->where('idEmpresa', $idEmpresa)
                    ->where('id', (int) $configId)
                    ->update(['cuenta_id' => $cuentaIdFinal]);

                if ($updated) {
                    $actualizadas++;
                }
            }
        });

        return redirect()
            ->route('contabilidad.config.index')
            ->with('msg', "Matriz contable guardada correctamente ({$actualizadas} registro(s) procesados).");
    }

    public function autovincular(MatrizContableService $service)
    {
        $idEmpresa = (int) session('idEmpresa');
        $res = $service->asegurarPlantilla($idEmpresa, true);

        return redirect()
            ->route('contabilidad.config.index')
            ->with('msg', "Autovinculación completada: {$res['vinculadas']} cuenta(s) enlazada(s) automáticamente por código.");
    }
}
