<?php

namespace App\Services\Contabilidad;

use App\Models\Asiento;
use App\Models\ContabilidadConfig;
use App\Models\Cuenta;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class MatrizContableService
{
    /**
     * Plantilla estándar basada en la hoja "Matriz Cuentas ERP" de Acerosal.
     * No quema IDs; enlaza dinámicamente por código dentro de cada empresa.
     */
    public const PLANTILLA = [
        // CxC
        [
            'modulo' => 'CxC',
            'clave' => 'cxc_clientes_locales',
            'descripcion' => 'Clientes / Cuentas por Cobrar (Locales)',
            'naturaleza' => 'Activo (Deudora)',
            'codigo' => '110301',
            'notas' => 'Cuenta global de clientes locales (confirmar si usarán subcuenta por cliente).',
        ],
        [
            'modulo' => 'CxC',
            'clave' => 'cxc_clientes_exterior',
            'descripcion' => 'Clientes / Cuentas por Cobrar (Exterior)',
            'naturaleza' => 'Activo (Deudora)',
            'codigo' => null,
            'notas' => 'Pendiente definir si manejan cuenta separada.',
        ],
        [
            'modulo' => 'CxC',
            'clave' => 'cxc_retencion_iva_1',
            'descripcion' => 'Retención 1% IVA (Que nos retienen Grandes Contribuyentes)',
            'naturaleza' => 'Activo / Impuesto a favor',
            'codigo' => '11030702',
            'notas' => null,
        ],
        [
            'modulo' => 'CxC',
            'clave' => 'cxc_descuentos_ventas',
            'descripcion' => 'Descuentos sobre Ventas / Pronto Pago',
            'naturaleza' => 'Gasto / Rebaja sobre Venta',
            'codigo' => '420222',
            'notas' => 'Según Excel: No Aplica.',
        ],

        // Bancos
        [
            'modulo' => 'Bancos',
            'clave' => 'bancos_caja_general',
            'descripcion' => 'Caja General (Efectivo recibido de cobros)',
            'naturaleza' => 'Activo (Deudora)',
            'codigo' => '110101',
            'notas' => 'Partidas de Ventas se carga.',
        ],
        [
            'modulo' => 'Bancos',
            'clave' => 'bancos_caja_chica',
            'descripcion' => 'Caja Chica',
            'naturaleza' => 'Activo (Deudora)',
            'codigo' => '11010202',
            'notas' => 'Compras diferentes de mercadería.',
        ],
        [
            'modulo' => 'Bancos',
            'clave' => 'bancos_cuenta_1',
            'descripcion' => 'Cuenta Bancaria #1 — DAVIVIENDA 038510013173',
            'naturaleza' => 'Activo (Deudora)',
            'codigo' => '1101030101',
            'notas' => null,
        ],
        [
            'modulo' => 'Bancos',
            'clave' => 'bancos_cuenta_2',
            'descripcion' => 'Cuenta Bancaria #2 — BAC 200277614',
            'naturaleza' => 'Activo (Deudora)',
            'codigo' => '1101030102',
            'notas' => null,
        ],
        [
            'modulo' => 'Bancos',
            'clave' => 'bancos_cuenta_3',
            'descripcion' => 'Cuenta Bancaria #3 — AGRÍCOLA 510-003758-5',
            'naturaleza' => 'Activo (Deudora)',
            'codigo' => '1101030103',
            'notas' => null,
        ],
        [
            'modulo' => 'Bancos',
            'clave' => 'bancos_cuenta_4',
            'descripcion' => 'Cuenta Bancaria #4 — CUSCATLÁN 001070812010001',
            'naturaleza' => 'Activo (Deudora)',
            'codigo' => '1101030104',
            'notas' => null,
        ],
        [
            'modulo' => 'Bancos',
            'clave' => 'bancos_cuenta_5',
            'descripcion' => 'Cuenta Bancaria #5 — DAVIVIENDA EUROS 038510013173',
            'naturaleza' => 'Activo (Deudora)',
            'codigo' => '1101030201',
            'notas' => null,
        ],
        [
            'modulo' => 'Bancos',
            'clave' => 'bancos_comisiones_tarjetas',
            'descripcion' => 'Comisiones por Tarjetas de Crédito',
            'naturaleza' => 'Gasto',
            'codigo' => '420219',
            'notas' => 'Recibe Caja cargos a tarjeta de clientes.',
        ],
        [
            'modulo' => 'Bancos',
            'clave' => 'bancos_comisiones_cargos',
            'descripcion' => 'Comisiones y Cargos Bancarios',
            'naturaleza' => 'Gasto',
            'codigo' => '430102',
            'notas' => 'Intereses / cargos por préstamos bancarios.',
        ],
        [
            'modulo' => 'Bancos',
            'clave' => 'bancos_intereses_ganados',
            'descripcion' => 'Intereses Ganados / Notas de Crédito Bancarias',
            'naturaleza' => 'Otros Ingresos',
            'codigo' => '520101',
            'notas' => 'Aplicación en cuenta de ahorro.',
        ],

        // CxP
        [
            'modulo' => 'CxP',
            'clave' => 'cxp_proveedores_locales',
            'descripcion' => 'Proveedores Locales (Cuentas por Pagar)',
            'naturaleza' => 'Pasivo (Acreedora)',
            'codigo' => '21020101',
            'notas' => 'Cuenta global de proveedores locales.',
        ],
        [
            'modulo' => 'CxP',
            'clave' => 'cxp_proveedores_exterior',
            'descripcion' => 'Proveedores del Exterior / Importaciones',
            'naturaleza' => 'Pasivo (Acreedora)',
            'codigo' => '21020102',
            'notas' => 'Cuenta global de proveedores del exterior.',
        ],
        [
            'modulo' => 'CxP',
            'clave' => 'cxp_iva_credito_local',
            'descripcion' => 'IVA Crédito Fiscal 13% (Compras Locales)',
            'naturaleza' => 'Activo / Crédito Fiscal',
            'codigo' => '110401',
            'notas' => null,
        ],
        [
            'modulo' => 'CxP',
            'clave' => 'cxp_iva_credito_importacion',
            'descripcion' => 'IVA Crédito Fiscal 13% (Importaciones fuera de CA)',
            'naturaleza' => 'Activo / Crédito Fiscal',
            'codigo' => '110402',
            'notas' => null,
        ],
        [
            'modulo' => 'CxP',
            'clave' => 'cxp_iva_credito_internacion',
            'descripcion' => 'IVA Crédito Fiscal 13% (Internaciones región CA)',
            'naturaleza' => 'Activo / Crédito Fiscal',
            'codigo' => '110403',
            'notas' => null,
        ],
        [
            'modulo' => 'CxP',
            'clave' => 'cxp_retencion_renta_10',
            'descripcion' => 'Retención Renta 10% por Pagar (Servicios/Honorarios)',
            'naturaleza' => 'Pasivo (Acreedora)',
            'codigo' => '21060204',
            'notas' => 'Solo efectuados por servicio.',
        ],
        [
            'modulo' => 'CxP',
            'clave' => 'cxp_retencion_iva_1_pagar',
            'descripcion' => 'Retención 1% IVA por Pagar',
            'naturaleza' => 'Pasivo (Acreedora)',
            'codigo' => null,
            'notas' => 'Pendiente definir si retienen 1% IVA.',
        ],
        [
            'modulo' => 'CxP',
            'clave' => 'cxp_descuentos_compras',
            'descripcion' => 'Descuentos sobre Compras / Pronto Pago',
            'naturaleza' => 'Otros Ingresos / Rebaja',
            'codigo' => '510202',
            'notas' => 'Según Excel: No Aplica.',
        ],
        [
            'modulo' => 'CxP',
            'clave' => 'cxp_gasto_fletes_aduanas',
            'descripcion' => 'Gasto: Fletes y Aduanas',
            'naturaleza' => 'Costo / Gasto',
            'codigo' => '110506',
            'notas' => 'Se liquida al ingreso de la importación.',
        ],
        [
            'modulo' => 'CxP',
            'clave' => 'cxp_gasto_servicios_basicos',
            'descripcion' => 'Gasto: Servicios Básicos (Energía, Agua, Internet)',
            'naturaleza' => 'Gasto',
            'codigo' => '420203',
            'notas' => null,
        ],
        [
            'modulo' => 'CxP',
            'clave' => 'cxp_gasto_alquiler_bodega',
            'descripcion' => 'Gasto: Alquiler y Bodega',
            'naturaleza' => 'Gasto',
            'codigo' => '110506',
            'notas' => 'REVISAR: en Excel venía 110506 (parece copiado de Fletes). Confirmar cuenta 42*.',
        ],
        [
            'modulo' => 'CxP',
            'clave' => 'cxp_gasto_honorarios',
            'descripcion' => 'Gasto: Honorarios / Servicios Profesionales',
            'naturaleza' => 'Gasto',
            'codigo' => '420104',
            'notas' => null,
        ],
        [
            'modulo' => 'CxP',
            'clave' => 'cxp_gasto_mantenimiento',
            'descripcion' => 'Gasto: Mantenimiento / Taller / Combustible',
            'naturaleza' => 'Gasto',
            'codigo' => '420102',
            'notas' => null,
        ],
        [
            'modulo' => 'CxP',
            'clave' => 'cxp_gasto_otros',
            'descripcion' => 'Gasto: Otros Gastos Operativos',
            'naturaleza' => 'Gasto',
            'codigo' => '420199',
            'notas' => 'Si no tiene relación directa con las ventas.',
        ],

        // Inventarios (Sistema Pormenorizado / Periódico)
        [
            'modulo' => 'Inventarios',
            'clave' => 'inv_mercaderia_bodega',
            'descripcion' => 'Inventario de Mercadería / Acero (Bodega)',
            'naturaleza' => 'Activo (Deudora)',
            'codigo' => '110501',
            'notas' => 'Cargar con liquidación de importación.',
        ],
        [
            'modulo' => 'Inventarios',
            'clave' => 'inv_en_transito',
            'descripcion' => 'Inventario en Tránsito / Importaciones por Liquidar',
            'naturaleza' => 'Activo (Deudora)',
            'codigo' => '110506',
            'notas' => 'Abonar con liquidación de importación.',
        ],
        [
            'modulo' => 'Inventarios',
            'clave' => 'inv_compras_local',
            'descripcion' => 'Compras de Mercadería Local (Pormenorizado)',
            'naturaleza' => 'Costo / Compras',
            'codigo' => '410101',
            'notas' => null,
        ],
        [
            'modulo' => 'Inventarios',
            'clave' => 'inv_compras_importacion',
            'descripcion' => 'Compras de Mercadería Importaciones (Pormenorizado)',
            'naturaleza' => 'Costo / Compras',
            'codigo' => '410102',
            'notas' => null,
        ],
        [
            'modulo' => 'Inventarios',
            'clave' => 'inv_compras_centroamerica',
            'descripcion' => 'Compras de Mercadería Centroamericana (Pormenorizado)',
            'naturaleza' => 'Costo / Compras',
            'codigo' => '410103',
            'notas' => null,
        ],
        [
            'modulo' => 'Inventarios',
            'clave' => 'inv_costo_ventas',
            'descripcion' => 'Costo de Ventas (Cierre / Periódico)',
            'naturaleza' => 'Costo',
            'codigo' => null,
            'notas' => 'Sistema pormenorizado: no se genera por despacho. Pendiente definir para cierre.',
        ],
        [
            'modulo' => 'Inventarios',
            'clave' => 'inv_ajuste_sobrantes',
            'descripcion' => 'Ajustes de Inventario — Sobrantes',
            'naturaleza' => 'Otros Ingresos / Ajuste',
            'codigo' => null,
            'notas' => 'Pendiente definir cuenta en Excel.',
        ],
        [
            'modulo' => 'Inventarios',
            'clave' => 'inv_ajuste_faltantes',
            'descripcion' => 'Ajustes de Inventario — Faltantes / Mermas',
            'naturaleza' => 'Gasto / Pérdida',
            'codigo' => '430401',
            'notas' => null,
        ],

        // Ventas / IVA
        [
            'modulo' => 'Ventas / IVA',
            'clave' => 'ventas_gravadas_locales',
            'descripcion' => 'Ventas Gravadas Locales',
            'naturaleza' => 'Ingreso (Acreedora)',
            'codigo' => '510101',
            'notas' => 'Partidas de Ventas se abona.',
        ],
        [
            'modulo' => 'Ventas / IVA',
            'clave' => 'ventas_exentas_exportacion',
            'descripcion' => 'Ventas Exentas / Exportaciones',
            'naturaleza' => 'Ingreso (Acreedora)',
            'codigo' => '510101',
            'notas' => 'Partidas de Ventas se abona.',
        ],
        [
            'modulo' => 'Ventas / IVA',
            'clave' => 'ventas_iva_debito_fiscal',
            'descripcion' => 'IVA Débito Fiscal 13% (Por Pagar)',
            'naturaleza' => 'Pasivo (Acreedora)',
            'codigo' => '210501',
            'notas' => 'Partidas de Ventas se abona.',
        ],

        // Intercompañía
        [
            'modulo' => 'Intercompañía',
            'clave' => 'intercia_por_cobrar',
            'descripcion' => 'Cuenta Puente por Cobrar a Empresa Relacionada',
            'naturaleza' => 'Activo (Deudora)',
            'codigo' => null,
            'notas' => 'Pendiente definir para pagos múltiples Acerosal ↔ Acero Nopa Steel.',
        ],
        [
            'modulo' => 'Intercompañía',
            'clave' => 'intercia_por_pagar',
            'descripcion' => 'Cuenta Puente por Pagar a Empresa Relacionada',
            'naturaleza' => 'Pasivo (Acreedora)',
            'codigo' => null,
            'notas' => 'Pendiente definir para pagos múltiples Acerosal ↔ Acero Nopa Steel.',
        ],
    ];

    /**
     * Crea las filas faltantes de la matriz para la empresa y autovincula por código si existen en `cuentas`.
     */
    public function asegurarPlantilla(int $idEmpresa, bool $reVincularVacios = false): array
    {
        $cuentasPorCodigo = Cuenta::withoutGlobalScope('empresa')
            ->where('idEmpresa', $idEmpresa)
            ->pluck('id', 'codigo')
            ->toArray();

        $existentes = ContabilidadConfig::withoutGlobalScope('empresa')
            ->where('idEmpresa', $idEmpresa)
            ->get()
            ->keyBy('clave');

        $creadas = 0;
        $vinculadas = 0;

        DB::transaction(function () use ($idEmpresa, $cuentasPorCodigo, $existentes, $reVincularVacios, &$creadas, &$vinculadas) {
            foreach (self::PLANTILLA as $item) {
                $codigo = $item['codigo'];
                $cuentaIdMatch = ($codigo && isset($cuentasPorCodigo[$codigo]))
                    ? (int) $cuentasPorCodigo[$codigo]
                    : null;

                if (!$existentes->has($item['clave'])) {
                    ContabilidadConfig::withoutGlobalScope('empresa')->create([
                        'idEmpresa'              => $idEmpresa,
                        'modulo'                 => $item['modulo'],
                        'clave'                  => $item['clave'],
                        'descripcion'            => $item['descripcion'],
                        'naturaleza'             => $item['naturaleza'],
                        'cuenta_id'              => $cuentaIdMatch,
                        'cuenta_codigo_sugerido' => $codigo,
                        'notas'                  => $item['notas'],
                    ]);
                    $creadas++;
                    if ($cuentaIdMatch) {
                        $vinculadas++;
                    }
                } elseif ($reVincularVacios) {
                    $row = $existentes->get($item['clave']);
                    if (!$row->cuenta_id && $cuentaIdMatch) {
                        $row->update(['cuenta_id' => $cuentaIdMatch]);
                        $vinculadas++;
                    }
                }
            }
        });

        return [
            'creadas'    => $creadas,
            'vinculadas' => $vinculadas,
        ];
    }

    /**
     * Obtiene el `cuenta_id` configurado para una clave de la matriz en la empresa indicada.
     */
    public function obtenerCuentaId(int $idEmpresa, string $clave): ?int
    {
        $id = ContabilidadConfig::withoutGlobalScope('empresa')
            ->where('idEmpresa', $idEmpresa)
            ->where('clave', $clave)
            ->value('cuenta_id');

        return $id ? (int) $id : null;
    }

    /**
     * Calcula el siguiente correlativo mensual por tipo de partida (ej. VE-202701-0001).
     */
    public function obtenerSiguienteCorrelativo(int $idEmpresa, string $tipoPartida, string $fecha): array
    {
        $carbon = Carbon::parse($fecha);
        $anio = (int) $carbon->year;
        $mes  = (int) $carbon->month;
        $tipo = strtoupper(trim($tipoPartida));

        $ultimo = Asiento::withoutGlobalScope('empresa')
            ->where('idEmpresa', $idEmpresa)
            ->where('tipo_partida', $tipo)
            ->whereYear('fecha', $anio)
            ->whereMonth('fecha', $mes)
            ->max('correlativo');

        $siguiente = ((int) $ultimo) + 1;
        $numero = sprintf('%s-%04d%02d-%04d', $tipo, $anio, $mes, $siguiente);

        return [
            'correlativo'    => $siguiente,
            'numero_partida' => $numero,
        ];
    }
}
