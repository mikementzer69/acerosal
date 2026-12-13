<?php

namespace App\Services\Bancos;

use App\Models\Bancos\BancoConciliacion;
use App\Models\Bancos\BancoCuenta;
use App\Models\Bancos\BancoMovimiento;
use App\Services\Cxc\CxcSaldoInicialImportService;
use App\Services\SimpleXlsxReader;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class BancoConciliacionService
{
    protected BancoService $bancoService;
    protected SimpleXlsxReader $xlsxReader;
    protected CxcSaldoInicialImportService $parserHelper;

    public function __construct(
        BancoService $bancoService,
        SimpleXlsxReader $xlsxReader,
        CxcSaldoInicialImportService $parserHelper
    ) {
        $this->bancoService = $bancoService;
        $this->xlsxReader = $xlsxReader;
        $this->parserHelper = $parserHelper;
    }

    /**
     * Construye el estado completo de conciliación para una cuenta y período (año/mes).
     */
    public function obtenerEstadoConciliacion(
        int $idCuentaBancaria,
        int $anio,
        int $mes,
        int $idEmpresa,
        ?int $idUsuario = null
    ): array {
        $cuenta = BancoCuenta::where('id_empresa', $idEmpresa)
            ->findOrFail($idCuentaBancaria);

        $fechaCorte = Carbon::create($anio, $mes, 1)->endOfMonth()->toDateString();

        $conciliacion = BancoConciliacion::where('id_empresa', $idEmpresa)
            ->where('id_cuenta_bancaria', $cuenta->id_cuenta_bancaria)
            ->where('anio', $anio)
            ->where('mes', $mes)
            ->first();

        $saldoLibrosAlCorte = $this->calcularSaldoLibrosAlCorte($cuenta, $fechaCorte);

        if (!$conciliacion) {
            $conciliacion = BancoConciliacion::create([
                'id_empresa'           => $idEmpresa,
                'id_cuenta_bancaria'   => $cuenta->id_cuenta_bancaria,
                'anio'                 => $anio,
                'mes'                  => $mes,
                'fecha_corte'          => $fechaCorte,
                'saldo_banco_extracto' => $saldoLibrosAlCorte,
                'depositos_transito'   => 0.00,
                'cheques_transito'     => 0.00,
                'saldo_libros'         => $saldoLibrosAlCorte,
                'diferencia'           => 0.00,
                'estado'               => 'BORRADOR',
                'creado_por'           => $idUsuario,
            ]);
        }

        // Movimientos elegibles para esta conciliación:
        // - Los ya vinculados a esta conciliación (id_conciliacion = $conciliacion->id_conciliacion)
        // - Los aún NO conciliados con fecha <= fecha_corte (incluye tránsito de meses previos)
        $movimientos = BancoMovimiento::where('id_empresa', $idEmpresa)
            ->where('id_cuenta_bancaria', $cuenta->id_cuenta_bancaria)
            ->where('estado', 'APLICADO')
            ->where('subtipo', '!=', 'SALDO_INICIAL')
            ->whereDate('fecha', '<=', $fechaCorte)
            ->where(function ($q) use ($conciliacion) {
                $q->where('id_conciliacion', $conciliacion->id_conciliacion)
                  ->orWhere('conciliado', 0);
            })
            ->orderBy('fecha', 'asc')
            ->orderBy('id_movimiento', 'asc')
            ->get();

        $depTransito = 0.00;
        $chTransito = 0.00;
        $listaDepTransito = [];
        $listaChTransito = [];
        $listaConciliados = [];

        foreach ($movimientos as $m) {
            $estaEnEsta = $m->conciliado && (int) $m->id_conciliacion === (int) $conciliacion->id_conciliacion;
            if ($estaEnEsta) {
                $listaConciliados[] = $m;
            } else {
                if ($m->tipo === 'INGRESO') {
                    $depTransito = round($depTransito + (float) $m->monto, 2);
                    $listaDepTransito[] = $m;
                } else {
                    $chTransito = round($chTransito + (float) $m->monto, 2);
                    $listaChTransito[] = $m;
                }
            }
        }

        $saldoBancoAjustado = round((float) $conciliacion->saldo_banco_extracto + $depTransito - $chTransito, 2);
        $diferencia = round($saldoBancoAjustado - $saldoLibrosAlCorte, 2);

        if ($conciliacion->estado === 'BORRADOR') {
            $conciliacion->update([
                'depositos_transito' => $depTransito,
                'cheques_transito'   => $chTransito,
                'saldo_libros'       => $saldoLibrosAlCorte,
                'diferencia'         => $diferencia,
            ]);
            $conciliacion->refresh();
        }

        $historial = BancoConciliacion::where('id_empresa', $idEmpresa)
            ->where('id_cuenta_bancaria', $cuenta->id_cuenta_bancaria)
            ->orderBy('anio', 'desc')
            ->orderBy('mes', 'desc')
            ->limit(24)
            ->get();

        return [
            'cuenta'               => $cuenta,
            'conciliacion'         => $conciliacion,
            'fecha_corte'          => $fechaCorte,
            'movimientos'          => $movimientos,
            'conciliados'          => $listaConciliados,
            'depositos_transito'   => $listaDepTransito,
            'cheques_transito'     => $listaChTransito,
            'saldo_libros_corte'   => $saldoLibrosAlCorte,
            'saldo_banco_ajustado' => $saldoBancoAjustado,
            'diferencia'           => $diferencia,
            'historial'            => $historial,
        ];
    }

    /**
     * Guarda el borrador de conciliación (saldo según extracto + movimientos marcados como conciliados).
     */
    public function guardarBorrador(
        int $idConciliacion,
        float $saldoBancoExtracto,
        array $idsConciliados,
        ?string $observaciones,
        int $idEmpresa
    ): BancoConciliacion {
        return DB::transaction(function () use ($idConciliacion, $saldoBancoExtracto, $idsConciliados, $observaciones, $idEmpresa) {
            $conc = BancoConciliacion::where('id_empresa', $idEmpresa)
                ->where('id_conciliacion', $idConciliacion)
                ->lockForUpdate()
                ->firstOrFail();

            if ($conc->estado === 'CERRADA') {
                throw new \RuntimeException('Esta conciliación ya está CERRADA. Reábrala primero si necesita modificarla.');
            }

            $idsLimpiados = array_values(array_unique(array_filter(array_map('intval', $idsConciliados))));

            // 1. Liberar movimientos que pertenecían a este borrador
            BancoMovimiento::where('id_empresa', $idEmpresa)
                ->where('id_cuenta_bancaria', $conc->id_cuenta_bancaria)
                ->where('id_conciliacion', $conc->id_conciliacion)
                ->update([
                    'conciliado'         => 0,
                    'id_conciliacion'    => null,
                    'fecha_conciliacion' => null,
                ]);

            // 2. Marcar como conciliados los seleccionados (solo no conciliados en otros meses y <= fecha_corte)
            if (!empty($idsLimpiados)) {
                BancoMovimiento::where('id_empresa', $idEmpresa)
                    ->where('id_cuenta_bancaria', $conc->id_cuenta_bancaria)
                    ->whereIn('id_movimiento', $idsLimpiados)
                    ->where('estado', 'APLICADO')
                    ->where('conciliado', 0)
                    ->whereDate('fecha', '<=', $conc->fecha_corte->toDateString())
                    ->update([
                        'conciliado'         => 1,
                        'id_conciliacion'    => $conc->id_conciliacion,
                        'fecha_conciliacion' => $conc->fecha_corte->toDateString(),
                    ]);

                // Si un cheque fue conciliado, automáticamente queda COBRADO
                BancoMovimiento::where('id_empresa', $idEmpresa)
                    ->where('id_conciliacion', $conc->id_conciliacion)
                    ->where('subtipo', 'CHEQUE')
                    ->whereIn('estado_cheque', ['EMITIDO', 'ENTREGADO'])
                    ->update(['estado_cheque' => 'COBRADO']);
            }

            $conc->update([
                'saldo_banco_extracto' => round($saldoBancoExtracto, 2),
                'observaciones'        => $observaciones ? trim($observaciones) : null,
            ]);

            // Recalcular totales exactos
            $estado = $this->obtenerEstadoConciliacion(
                (int) $conc->id_cuenta_bancaria,
                (int) $conc->anio,
                (int) $conc->mes,
                $idEmpresa
            );

            return $estado['conciliacion'];
        });
    }

    /**
     * Cierra oficialmente la conciliación bancaria (exige diferencia = $0.00).
     */
    public function cerrarConciliacion(int $idConciliacion, int $idEmpresa, ?int $idUsuario = null): BancoConciliacion
    {
        return DB::transaction(function () use ($idConciliacion, $idEmpresa, $idUsuario) {
            $conc = BancoConciliacion::where('id_empresa', $idEmpresa)
                ->where('id_conciliacion', $idConciliacion)
                ->lockForUpdate()
                ->firstOrFail();

            if ($conc->estado === 'CERRADA') {
                throw new \RuntimeException('Esta conciliación ya se encuentra cerrada.');
            }

            $estado = $this->obtenerEstadoConciliacion(
                (int) $conc->id_cuenta_bancaria,
                (int) $conc->anio,
                (int) $conc->mes,
                $idEmpresa
            );

            if (abs($estado['diferencia']) > 0.01) {
                throw new \RuntimeException(
                    'No se puede cerrar la conciliación porque existe una diferencia de $'
                    . number_format($estado['diferencia'], 2)
                    . '. Ajuste el saldo según extracto, registre comisiones/intereses faltantes o verifique las partidas en tránsito hasta llegar a $0.00.'
                );
            }

            $conc->update([
                'estado'      => 'CERRADA',
                'cerrado_por' => $idUsuario,
                'cerrado_at'  => now(),
            ]);

            return $conc->fresh();
        });
    }

    /**
     * Reabre una conciliación cerrada a estado BORRADOR.
     */
    public function reabrirConciliacion(int $idConciliacion, int $idEmpresa): BancoConciliacion
    {
        $conc = BancoConciliacion::where('id_empresa', $idEmpresa)
            ->where('id_conciliacion', $idConciliacion)
            ->firstOrFail();

        $conc->update([
            'estado'      => 'BORRADOR',
            'cerrado_por' => null,
            'cerrado_at'  => null,
        ]);

        return $conc->fresh();
    }

    /**
     * Registra un ajuste rápido detectado en el extracto bancario (comisión, interés, nota de débito/crédito)
     * y lo marca automáticamente como conciliado dentro de la conciliación activa.
     */
    public function registrarAjusteRapido(
        int $idConciliacion,
        array $data,
        int $idEmpresa,
        ?int $idUsuario = null
    ): BancoMovimiento {
        return DB::transaction(function () use ($idConciliacion, $data, $idEmpresa, $idUsuario) {
            $conc = BancoConciliacion::where('id_empresa', $idEmpresa)
                ->where('id_conciliacion', $idConciliacion)
                ->lockForUpdate()
                ->firstOrFail();

            if ($conc->estado === 'CERRADA') {
                throw new \RuntimeException('No se pueden agregar ajustes a una conciliación cerrada.');
            }

            $mov = $this->bancoService->registrarMovimiento([
                'id_cuenta_bancaria'  => $conc->id_cuenta_bancaria,
                'fecha'               => $data['fecha'] ?: $conc->fecha_corte->toDateString(),
                'tipo'                => strtoupper((string) $data['tipo']),
                'subtipo'             => strtoupper((string) ($data['subtipo'] ?? ($data['tipo'] === 'EGRESO' ? 'COMISION' : 'NOTA_CREDITO'))),
                'numero_documento'    => !empty($data['numero_documento']) ? trim((string) $data['numero_documento']) : null,
                'beneficiario_origen' => $conc->cuentaBancaria?->nombre_banco ?? 'Banco',
                'concepto'            => trim((string) $data['concepto']),
                'monto'               => round((float) $data['monto'], 2),
                'origen_modulo'       => 'MANUAL',
                'conciliado'          => true,
            ], $idEmpresa, $idUsuario);

            $mov->update([
                'conciliado'         => true,
                'id_conciliacion'    => $conc->id_conciliacion,
                'fecha_conciliacion' => $conc->fecha_corte->toDateString(),
            ]);

            return $mov->fresh();
        });
    }

    /**
     * Lee un extracto bancario en Excel (.xlsx) o CSV (.csv) y realiza cruce automático
     * contra los movimientos pendientes de conciliar del ERP.
     */
    public function cruzarExtractoArchivo(
        string $filePath,
        string $extension,
        int $idConciliacion,
        int $idEmpresa
    ): array {
        $conc = BancoConciliacion::where('id_empresa', $idEmpresa)
            ->findOrFail($idConciliacion);

        $parsed = $this->xlsxReader->readFile($filePath, $extension, 0);
        $rawRows = $parsed['rows'];
        if (empty($rawRows)) {
            throw new \RuntimeException('El archivo de extracto bancario no contiene filas legibles.');
        }

        // Detectar fila de encabezados del extracto
        $headerIdx = $this->detectarEncabezadoExtracto($rawRows);
        $headers = $rawRows[$headerIdx] ?? [];
        $map = $this->mapearColumnasExtracto($headers);

        if ($map['fecha'] === null || ($map['debito'] === null && $map['credito'] === null && $map['monto'] === null)) {
            throw new \RuntimeException(
                'No se reconocieron columnas estándar de extracto bancario (Fecha y Débito/Crédito o Monto). Verifique que el archivo tenga encabezados.'
            );
        }

        // Movimientos candidatos del ERP (no conciliados o ya en este borrador)
        $candidatos = BancoMovimiento::where('id_empresa', $idEmpresa)
            ->where('id_cuenta_bancaria', $conc->id_cuenta_bancaria)
            ->where('estado', 'APLICADO')
            ->where('subtipo', '!=', 'SALDO_INICIAL')
            ->whereDate('fecha', '<=', $conc->fecha_corte->toDateString())
            ->where(function ($q) use ($conc) {
                $q->where('id_conciliacion', $conc->id_conciliacion)
                  ->orWhere('conciliado', 0);
            })
            ->get();

        $usadosErp = [];
        $matchedIds = [];
        $sinRegistroErp = [];
        $saldoFinalDetectado = null;
        $totalFilasExtracto = 0;

        for ($i = $headerIdx + 1; $i < count($rawRows); $i++) {
            $row = $rawRows[$i];
            $fechaRaw = $map['fecha'] !== null ? trim((string) ($row[$map['fecha']] ?? '')) : '';
            $fechaObj = $this->parserHelper->parsearFecha($fechaRaw);
            if (!$fechaObj) {
                continue;
            }

            $ref = $map['referencia'] !== null ? trim((string) ($row[$map['referencia']] ?? '')) : '';
            $desc = $map['descripcion'] !== null ? trim((string) ($row[$map['descripcion']] ?? '')) : '';
            $deb = $map['debito'] !== null ? $this->parserHelper->parsearMonto((string) ($row[$map['debito']] ?? '')) : null;
            $cred = $map['credito'] !== null ? $this->parserHelper->parsearMonto((string) ($row[$map['credito']] ?? '')) : null;
            $montoUnico = $map['monto'] !== null ? $this->parserHelper->parsearMonto((string) ($row[$map['monto']] ?? '')) : null;
            $saldoRow = $map['saldo'] !== null ? $this->parserHelper->parsearMonto((string) ($row[$map['saldo']] ?? '')) : null;

            if ($saldoRow !== null) {
                $saldoFinalDetectado = $saldoRow;
            }

            $tipo = null;
            $monto = 0.00;

            if ($cred !== null && abs($cred) > 0.004) {
                $tipo = 'INGRESO';
                $monto = abs($cred);
            } elseif ($deb !== null && abs($deb) > 0.004) {
                $tipo = 'EGRESO';
                $monto = abs($deb);
            } elseif ($montoUnico !== null && abs($montoUnico) > 0.004) {
                $tipo = $montoUnico >= 0 ? 'INGRESO' : 'EGRESO';
                $monto = abs($montoUnico);
            } else {
                continue;
            }

            $totalFilasExtracto++;

            // Buscar mejor coincidencia en ERP (mismo tipo + monto exacto + referencia o cercanía de fecha <= 7 días)
            $mejorMatch = null;
            $mejorScore = -1;

            foreach ($candidatos as $cand) {
                if (isset($usadosErp[$cand->id_movimiento])) {
                    continue;
                }
                if ($cand->tipo !== $tipo) {
                    continue;
                }
                if (abs((float) $cand->monto - $monto) > 0.01) {
                    continue;
                }

                $score = 10;
                $diasDiff = $cand->fecha ? abs((int) $cand->fecha->diffInDays($fechaObj, false)) : 99;
                if ($diasDiff === 0) {
                    $score += 30;
                } elseif ($diasDiff <= 3) {
                    $score += 20;
                } elseif ($diasDiff <= 7) {
                    $score += 10;
                }

                if ($ref !== '' && $cand->numero_documento) {
                    $r1 = preg_replace('/[^A-Za-z0-9]/', '', strtoupper($ref));
                    $r2 = preg_replace('/[^A-Za-z0-9]/', '', strtoupper($cand->numero_documento));
                    if ($r1 !== '' && $r2 !== '' && (str_contains($r1, $r2) || str_contains($r2, $r1))) {
                        $score += 50;
                    }
                }

                if ($score > $mejorScore) {
                    $mejorScore = $score;
                    $mejorMatch = $cand;
                }
            }

            if ($mejorMatch) {
                $usadosErp[$mejorMatch->id_movimiento] = true;
                $matchedIds[] = (int) $mejorMatch->id_movimiento;
            } else {
                $sinRegistroErp[] = [
                    'fecha'       => $fechaObj->toDateString(),
                    'fecha_fmt'   => $fechaObj->format('d/m/Y'),
                    'tipo'        => $tipo,
                    'monto'       => round($monto, 2),
                    'referencia'  => $ref,
                    'descripcion' => $desc ?: ($tipo === 'EGRESO' ? 'Cargo bancario del extracto' : 'Abono bancario del extracto'),
                ];
            }
        }

        return [
            'total_filas_extracto'  => $totalFilasExtracto,
            'matched_ids'           => $matchedIds,
            'matched_count'         => count($matchedIds),
            'sin_registro_erp'      => $sinRegistroErp,
            'saldo_final_detectado' => $saldoFinalDetectado,
        ];
    }

    /**
     * Calcula el saldo en libros de una cuenta exactamente hasta fecha_corte.
     */
    protected function calcularSaldoLibrosAlCorte(BancoCuenta $cuenta, string $fechaCorte): float
    {
        $tieneMovInicial = BancoMovimiento::where('id_cuenta_bancaria', $cuenta->id_cuenta_bancaria)
            ->where('estado', 'APLICADO')
            ->where('subtipo', 'SALDO_INICIAL')
            ->whereDate('fecha', '<=', $fechaCorte)
            ->exists();

        $base = $tieneMovInicial ? 0.00 : round((float) $cuenta->saldo_inicial, 2);

        $sumas = DB::table('bancos_movimientos')
            ->where('id_cuenta_bancaria', $cuenta->id_cuenta_bancaria)
            ->where('estado', 'APLICADO')
            ->whereDate('fecha', '<=', $fechaCorte)
            ->selectRaw("
                COALESCE(SUM(CASE WHEN tipo = 'INGRESO' THEN monto ELSE 0 END), 0) as ing,
                COALESCE(SUM(CASE WHEN tipo = 'EGRESO' THEN monto ELSE 0 END), 0) as egr
            ")
            ->first();

        return round($base + (float) ($sumas->ing ?? 0) - (float) ($sumas->egr ?? 0), 2);
    }

    protected function detectarEncabezadoExtracto(array $rawRows): int
    {
        $maxScan = min(15, count($rawRows));
        $bestIdx = 0;
        $bestScore = -1;
        $keywords = ['fecha', 'debito', 'credito', 'cargo', 'abono', 'retiro', 'deposito', 'monto', 'saldo', 'descripcion', 'concepto', 'referencia', 'documento'];

        for ($i = 0; $i < $maxScan; $i++) {
            $score = 0;
            foreach ($rawRows[$i] as $cell) {
                $norm = $this->normCol((string) $cell);
                foreach ($keywords as $kw) {
                    if ($norm !== '' && str_contains($norm, $kw)) {
                        $score++;
                        break;
                    }
                }
            }
            if ($score > $bestScore) {
                $bestScore = $score;
                $bestIdx = $i;
            }
        }

        return $bestScore >= 2 ? $bestIdx : 0;
    }

    protected function mapearColumnasExtracto(array $headers): array
    {
        $map = [
            'fecha'       => null,
            'referencia'  => null,
            'descripcion' => null,
            'debito'      => null,
            'credito'     => null,
            'monto'       => null,
            'saldo'       => null,
        ];

        $sinonimos = [
            'fecha'       => ['fecha', 'date', 'fec'],
            'referencia'  => ['referencia', 'documento', 'cheque', 'comprobante', 'numero', 'ref', 'doc'],
            'descripcion' => ['descripcion', 'concepto', 'detalle', 'movimiento', 'glosa', 'memo'],
            'debito'      => ['debito', 'cargo', 'retiro', 'egreso', 'salida', 'cheques'],
            'credito'     => ['credito', 'abono', 'deposito', 'ingreso', 'entrada'],
            'monto'       => ['monto', 'valor', 'importe', 'amount'],
            'saldo'       => ['saldo', 'balance'],
        ];

        foreach ($headers as $idx => $h) {
            $norm = $this->normCol((string) $h);
            if ($norm === '') {
                continue;
            }
            foreach ($sinonimos as $key => $lista) {
                if ($map[$key] !== null) {
                    continue;
                }
                foreach ($lista as $s) {
                    if ($norm === $s || str_contains($norm, $s)) {
                        $map[$key] = $idx;
                        break 2;
                    }
                }
            }
        }

        return $map;
    }

    protected function normCol(string $txt): string
    {
        $txt = mb_strtolower(trim($txt), 'UTF-8');
        $txt = str_replace(['á', 'é', 'í', 'ó', 'ú', 'ñ', 'ü'], ['a', 'e', 'i', 'o', 'u', 'n', 'u'], $txt);
        return preg_replace('/[^a-z0-9]/', '', $txt) ?? '';
    }
}
