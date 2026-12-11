<?php

namespace App\Services\Cxc;

use App\Models\Cxc\CxcCuenta;
use App\Models\Inventario\Cliente;
use App\Services\SimpleXlsxExporter;
use App\Services\SimpleXlsxReader;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CxcSaldoInicialImportService
{
    /**
     * Definición de campos destino soportados por el importador flexible.
     */
    public const CAMPOS_DESTINO = [
        'codigo_cliente'     => ['label' => 'Código de Cliente', 'requerido' => false, 'grupo' => 'Cliente (al menos 1)'],
        'nit_nrc'            => ['label' => 'NIT / NRC / DUI', 'requerido' => false, 'grupo' => 'Cliente (al menos 1)'],
        'nombre_cliente'     => ['label' => 'Nombre / Razón Social', 'requerido' => false, 'grupo' => 'Cliente (al menos 1)'],
        'tipo_documento'     => ['label' => 'Tipo Doc (03/01/11/06/INI)', 'requerido' => false, 'grupo' => 'Documento'],
        'numero_documento'   => ['label' => 'N° Documento / Factura', 'requerido' => true, 'grupo' => 'Documento'],
        'fecha_emision'      => ['label' => 'Fecha de Emisión', 'requerido' => true, 'grupo' => 'Fechas'],
        'fecha_vencimiento'  => ['label' => 'Fecha de Vencimiento', 'requerido' => false, 'grupo' => 'Fechas'],
        'dias_credito'       => ['label' => 'Días de Crédito', 'requerido' => false, 'grupo' => 'Fechas'],
        'monto_original'     => ['label' => 'Monto Original ($)', 'requerido' => false, 'grupo' => 'Montos (al menos 1)'],
        'saldo_pendiente'    => ['label' => 'Saldo Pendiente ($)', 'requerido' => true, 'grupo' => 'Montos (al menos 1)'],
        'vendedor'           => ['label' => 'Vendedor', 'requerido' => false, 'grupo' => 'Opcional'],
        'dte_numero_control' => ['label' => 'N° Control DTE', 'requerido' => false, 'grupo' => 'Opcional'],
        'observaciones'      => ['label' => 'Observaciones / Concepto', 'requerido' => false, 'grupo' => 'Opcional'],
        'limite_credito'     => ['label' => 'Límite de Crédito Cliente ($)', 'requerido' => false, 'grupo' => 'Opcional'],
    ];

    /**
     * Sinónimos normalizados para auto-mapeo inteligente de columnas de cualquier Excel/CSV.
     */
    protected const SINONIMOS = [
        'codigo_cliente'     => ['codigo_cliente', 'cod_cliente', 'codigo', 'cod_cli', 'codcli', 'id_cliente', 'clave_cliente', 'cuenta_cliente', 'cod'],
        'nit_nrc'            => ['nit_o_nrc', 'nit_nrc', 'nit', 'nrc', 'dui', 'registro', 'num_documento', 'identificacion', 'tax_id', 'ruc'],
        'nombre_cliente'     => ['nombre_cliente', 'cliente', 'nombre', 'razon_social', 'nombre_comercial', 'deudor', 'receptor'],
        'tipo_documento'     => ['tipo_documento', 'tipo_doc', 'tipo_dte', 'tipo', 'clase_doc', 'comprobante', 'doc_tipo'],
        'numero_documento'   => ['numero_documento', 'num_documento', 'no_documento', 'nro_documento', 'documento', 'factura', 'no_factura', 'numero_factura', 'correlativo', 'referencia', 'comprobante_no'],
        'fecha_emision'      => ['fecha_emision', 'emision', 'fecha_factura', 'fecha_doc', 'fecha_documento', 'fecha'],
        'fecha_vencimiento'  => ['fecha_vencimiento', 'vencimiento', 'fecha_vence', 'vence', 'fecha_venc', 'fec_vencimiento', 'fec_vence'],
        'dias_credito'       => ['dias_credito', 'dias_de_credito', 'plazo', 'plazo_dias', 'dias_plazo', 'credito_dias', 'dias'],
        'monto_original'     => ['monto_original', 'monto_facturado', 'total_factura', 'valor_original', 'importe_original', 'monto_total', 'cargo', 'total', 'valor'],
        'saldo_pendiente'    => ['saldo_pendiente', 'saldo_actual', 'saldo', 'pendiente', 'saldo_a_cobrar', 'por_cobrar', 'deuda', 'balance', 'saldo_corte'],
        'vendedor'           => ['vendedor', 'ejecutivo', 'asesor', 'agente', 'vendedor_asignado'],
        'dte_numero_control' => ['numero_control_dte', 'dte_numero_control', 'numero_control', 'control_dte', 'no_control'],
        'observaciones'      => ['observaciones', 'observacion', 'notas', 'nota', 'concepto', 'detalle', 'comentario', 'comentarios'],
        'limite_credito'     => ['limite_credito_cliente', 'limite_credito', 'limite_de_credito', 'cupo_credito', 'limite'],
    ];

    protected CxcService $cxcService;
    protected SimpleXlsxReader $reader;

    public function __construct(CxcService $cxcService, SimpleXlsxReader $reader)
    {
        $this->cxcService = $cxcService;
        $this->reader = $reader;
    }

    /**
     * Genera la plantilla oficial de Excel (.xlsx) con 2 hojas:
     * 1) Saldos Iniciales (encabezados y 2 filas de ejemplo)
     * 2) Catalogo Clientes (instrucciones + clientes reales activos para copiar códigos/NIT)
     */
    public function generarPlantillaExcel(int $idEmpresa): string
    {
        $exporter = new SimpleXlsxExporter();

        $clientesMuestra = Cliente::where('estado', '!=', 'ELIMINADO')
            ->orderBy('nombre')
            ->limit(2)
            ->get();

        $cli1 = $clientesMuestra->get(0);
        $cli2 = $clientesMuestra->get(1) ?? $cli1;

        // HOJA 1: Saldos Iniciales
        $r1 = [];
        $r1[] = [
            ['v' => 'codigo_cliente', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'nit_o_nrc', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'nombre_cliente', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'tipo_documento', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'numero_documento', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'fecha_emision', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'fecha_vencimiento', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'dias_credito', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'monto_original', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'saldo_pendiente', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'vendedor', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'numero_control_dte', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'observaciones', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'limite_credito_cliente', 's' => SimpleXlsxExporter::STYLE_TH],
        ];

        $hoy = now();
        $r1[] = [
            ['v' => $cli1?->codigo ?? 'CLI-001', 's' => SimpleXlsxExporter::STYLE_TD_CENTER],
            ['v' => $cli1?->nit ?: ($cli1?->nrc ?: ''), 's' => SimpleXlsxExporter::STYLE_TD_CENTER],
            ['v' => $cli1?->nombre ?? 'CLIENTE EJEMPLO S.A. DE C.V.', 's' => SimpleXlsxExporter::STYLE_TD_LEFT],
            ['v' => '03', 's' => SimpleXlsxExporter::STYLE_TD_CENTER],
            ['v' => 'CCF-10001', 's' => SimpleXlsxExporter::STYLE_TD_CENTER],
            ['v' => $hoy->copy()->subDays(45)->format('d/m/Y'), 's' => SimpleXlsxExporter::STYLE_TD_CENTER],
            ['v' => $hoy->copy()->subDays(15)->format('d/m/Y'), 's' => SimpleXlsxExporter::STYLE_TD_CENTER],
            ['v' => (int) ($cli1?->dias_credito ?: 30), 's' => SimpleXlsxExporter::STYLE_TD_INT, 't' => 'n'],
            ['v' => 1500.00, 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
            ['v' => 950.00, 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
            ['v' => '', 's' => SimpleXlsxExporter::STYLE_TD_LEFT],
            ['v' => '', 's' => SimpleXlsxExporter::STYLE_TD_CENTER],
            ['v' => 'EJEMPLO (Reemplazar): Factura con abono previo de $550', 's' => SimpleXlsxExporter::STYLE_TD_LEFT],
            ['v' => (float) ($cli1?->limite_credito ?: 5000.00), 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
        ];

        $r1[] = [
            ['v' => $cli2?->codigo ?? 'CLI-002', 's' => SimpleXlsxExporter::STYLE_TD_CENTER],
            ['v' => $cli2?->nit ?: ($cli2?->nrc ?: ''), 's' => SimpleXlsxExporter::STYLE_TD_CENTER],
            ['v' => $cli2?->nombre ?? 'FERRETERIA EJEMPLO', 's' => SimpleXlsxExporter::STYLE_TD_LEFT],
            ['v' => '01', 's' => SimpleXlsxExporter::STYLE_TD_CENTER],
            ['v' => 'FE-2045', 's' => SimpleXlsxExporter::STYLE_TD_CENTER],
            ['v' => $hoy->copy()->subDays(10)->format('d/m/Y'), 's' => SimpleXlsxExporter::STYLE_TD_CENTER],
            ['v' => $hoy->copy()->addDays(20)->format('d/m/Y'), 's' => SimpleXlsxExporter::STYLE_TD_CENTER],
            ['v' => (int) ($cli2?->dias_credito ?: 30), 's' => SimpleXlsxExporter::STYLE_TD_INT, 't' => 'n'],
            ['v' => 625.40, 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
            ['v' => 625.40, 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
            ['v' => '', 's' => SimpleXlsxExporter::STYLE_TD_LEFT],
            ['v' => '', 's' => SimpleXlsxExporter::STYLE_TD_CENTER],
            ['v' => 'EJEMPLO (Reemplazar): Factura vigente sin abonos', 's' => SimpleXlsxExporter::STYLE_TD_LEFT],
            ['v' => (float) ($cli2?->limite_credito ?: 3000.00), 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
        ];

        $exporter->addSheet(
            'Saldos Iniciales',
            [16, 20, 34, 16, 18, 15, 17, 13, 16, 16, 22, 24, 38, 20],
            $r1
        );

        // HOJA 2: Instrucciones y Catálogo de Clientes Activos
        $r2 = [];
        $m2 = ['A1:F1', 'A2:F2', 'A3:F3'];
        $r2[] = [['v' => 'INSTRUCCIONES Y CATÁLOGO DE CLIENTES ACTIVOS — ACEROSAL', 's' => SimpleXlsxExporter::STYLE_TITLE]];
        $r2[] = [['v' => 'Tipos válidos: 03 (CCF), 01 (Factura), 11 (Exportación), 06 (Nota Débito), INI (Saldo Consolidado). Fechas: DD/MM/AAAA o AAAA-MM-DD.', 's' => SimpleXlsxExporter::STYLE_SUBTITLE]];
        $r2[] = [['v' => 'Puede usar esta plantilla o subir su propio Excel: el sistema detecta y permite ajustar el mapeo de columnas antes de guardar.', 's' => SimpleXlsxExporter::STYLE_NORMAL]];
        $r2[] = [];

        $r2[] = [
            ['v' => 'Código Cliente', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Nombre / Razón Social', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'NIT', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'NRC', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Días Crédito', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Límite Crédito ($)', 's' => SimpleXlsxExporter::STYLE_TH],
        ];

        $todosClientes = Cliente::where('estado', '!=', 'ELIMINADO')
            ->orderBy('nombre')
            ->get(['codigo', 'nombre', 'nit', 'nrc', 'dias_credito', 'limite_credito']);

        foreach ($todosClientes as $c) {
            $r2[] = [
                ['v' => (string) ($c->codigo ?? ''), 's' => SimpleXlsxExporter::STYLE_TD_CENTER],
                ['v' => (string) ($c->nombre ?? ''), 's' => SimpleXlsxExporter::STYLE_TD_LEFT],
                ['v' => (string) ($c->nit ?? ''), 's' => SimpleXlsxExporter::STYLE_TD_CENTER],
                ['v' => (string) ($c->nrc ?? ''), 's' => SimpleXlsxExporter::STYLE_TD_CENTER],
                ['v' => (int) ($c->dias_credito ?? 0), 's' => SimpleXlsxExporter::STYLE_TD_INT, 't' => 'n'],
                ['v' => round((float) ($c->limite_credito ?? 0), 2), 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
            ];
        }

        $exporter->addSheet('Catalogo Clientes', [16, 42, 20, 15, 14, 18], $r2, $m2);

        return $exporter->generateBinary();
    }

    /**
     * Lee el archivo Excel/CSV, auto-detecta encabezados/mapeo (o usa el mapeo personalizado)
     * y valida cada fila contra clientes y cxc_cuentas SIN escribir aún en la base de datos.
     *
     * @param array<string, mixed> $opciones
     */
    public function analizarArchivo(
        string $filePath,
        string $extension,
        int $idEmpresa,
        array $opciones = []
    ): array {
        $sheetIndex = max(0, (int) ($opciones['sheet_index'] ?? 0));
        $parsed = $this->reader->readFile($filePath, $extension, $sheetIndex);
        $rawRows = $parsed['rows'];

        if (empty($rawRows)) {
            throw new \RuntimeException('La hoja seleccionada no contiene datos.');
        }

        // Determinar fila de encabezado (0-based dentro de $rawRows)
        $headerRowIdx = isset($opciones['header_row']) && $opciones['header_row'] !== '' && $opciones['header_row'] !== null
            ? max(0, min(count($rawRows) - 1, (int) $opciones['header_row']))
            : $this->detectHeaderRow($rawRows);

        $headersRaw = $rawRows[$headerRowIdx] ?? [];
        $headers = [];
        foreach ($headersRaw as $idx => $h) {
            $txt = trim((string) $h);
            $headers[$idx] = $txt !== '' ? $txt : ('Columna ' . ($idx + 1));
        }

        // Auto-mapeo o mapeo ajustado manualmente por el usuario
        $mapeo = !empty($opciones['mapeo']) && is_array($opciones['mapeo'])
            ? $this->sanitizarMapeo($opciones['mapeo'], count($headers))
            : $this->autoMapearColumnas($headers);

        $crearClientes = !empty($opciones['crear_clientes_faltantes']);
        $actualizarCredito = !empty($opciones['actualizar_credito_cliente']);
        $omitirDuplicados = array_key_exists('omitir_duplicados', $opciones) ? (bool) $opciones['omitir_duplicados'] : true;
        $tipoPorDefecto = strtoupper(trim((string) ($opciones['tipo_defecto'] ?? '03')));
        if (!in_array($tipoPorDefecto, ['03', '01', '11', '06', 'INI'], true)) {
            $tipoPorDefecto = '03';
        }
        $fechaCorteDefault = !empty($opciones['fecha_corte'])
            ? Carbon::parse($opciones['fecha_corte'])->toDateString()
            : now()->toDateString();

        // Pre-cargar catálogos en memoria para validación rápida sin N+1
        $cat = $this->cargarCatalogos($idEmpresa);

        $filasEvaluadas = [];
        $vistosArchivo = []; // control de duplicados dentro del mismo Excel

        $resumen = [
            'total_filas'            => 0,
            'validas'                => 0,
            'duplicadas'             => 0,
            'errores'                => 0,
            'omitidas_totales'       => 0,
            'clientes_nuevos_est'    => 0,
            'monto_original_valido'  => 0.00,
            'saldo_pendiente_valido' => 0.00,
        ];
        $clientesNuevosDetectados = [];

        $totalRaw = count($rawRows);
        for ($rIdx = $headerRowIdx + 1; $rIdx < $totalRaw; $rIdx++) {
            $row = $rawRows[$rIdx];
            if ($this->esFilaVacia($row)) {
                continue;
            }
            if ($this->esFilaDeTotal($row)) {
                $resumen['omitidas_totales']++;
                continue;
            }

            $resumen['total_filas']++;
            $filaExcel = $rIdx + 1;

            $getVal = function (string $campo) use ($row, $mapeo): string {
                if (!isset($mapeo[$campo]) || $mapeo[$campo] === null || $mapeo[$campo] === '') {
                    return '';
                }
                $cIdx = (int) $mapeo[$campo];
                return trim((string) ($row[$cIdx] ?? ''));
            };

            $codigoCli   = $getVal('codigo_cliente');
            $nitNrc      = $getVal('nit_nrc');
            $nombreCli   = $getVal('nombre_cliente');
            $tipoDocRaw  = $getVal('tipo_documento');
            $numDocRaw   = $getVal('numero_documento');
            $fEmiRaw     = $getVal('fecha_emision');
            $fVencRaw    = $getVal('fecha_vencimiento');
            $diasRaw     = $getVal('dias_credito');
            $montoOrigR  = $getVal('monto_original');
            $saldoPendR  = $getVal('saldo_pendiente');
            $vendedorRaw = $getVal('vendedor');
            $controlDte  = $getVal('dte_numero_control');
            $obsRaw      = $getVal('observaciones');
            $limiteRaw   = $getVal('limite_credito');

            $errores = [];
            $avisos = [];

            // 1. Identificar Cliente
            $matchCli = $this->buscarClienteEnCatalogo($codigoCli, $nitNrc, $nombreCli, $cat);
            $clienteObj = $matchCli['cliente'];
            $clienteAccion = $matchCli['metodo'];

            if (!$clienteObj) {
                if ($crearClientes) {
                    if ($nombreCli === '' && $codigoCli === '') {
                        $errores[] = 'Falta código o nombre del cliente para poder crearlo.';
                    } else {
                        $clienteAccion = 'CREAR_NUEVO';
                        $avisos[] = 'Se creará cliente nuevo automáticamente';
                        $claveNuevo = mb_strtoupper(trim($codigoCli ?: ($nitNrc ?: $nombreCli)), 'UTF-8');
                        $clientesNuevosDetectados[$claveNuevo] = true;
                    }
                } else {
                    $ident = $codigoCli ?: ($nitNrc ?: ($nombreCli ?: '(vacío)'));
                    $errores[] = "Cliente no encontrado en catálogo: {$ident}";
                }
            }

            // 2. Tipo de documento y número de documento
            $tipoDte = $this->normalizarTipoDocumento($tipoDocRaw, $tipoPorDefecto);
            $numDoc = trim($numDocRaw);
            if ($numDoc === '') {
                if ($tipoDte === 'INI') {
                    $baseCod = $clienteObj?->codigo ?: ($codigoCli ?: ('F' . $filaExcel));
                    $numDoc = 'INI-' . preg_replace('/[^A-Za-z0-9\-]/', '', $baseCod);
                    $avisos[] = "N° doc autogenerado: {$numDoc}";
                } else {
                    $errores[] = 'Falta el número de documento/factura.';
                }
            }

            // 3. Montos
            $montoOrig = $this->parsearMonto($montoOrigR);
            $saldoPend = $this->parsearMonto($saldoPendR);

            if ($saldoPend === null && $montoOrig !== null) {
                $saldoPend = $montoOrig;
                $avisos[] = 'Saldo pendiente asumido igual al monto original';
            } elseif ($montoOrig === null && $saldoPend !== null) {
                $montoOrig = $saldoPend;
                $avisos[] = 'Monto original asumido igual al saldo pendiente';
            }

            if ($saldoPend === null || $saldoPend <= 0.004) {
                $errores[] = 'El saldo pendiente debe ser mayor a $0.00.';
            }
            if ($montoOrig === null || $montoOrig <= 0.004) {
                $errores[] = 'El monto original debe ser mayor a $0.00.';
            }
            if ($montoOrig !== null && $saldoPend !== null && $saldoPend > ($montoOrig + 0.01)) {
                $errores[] = "El saldo pendiente (\$" . number_format($saldoPend, 2) . ") supera al monto original (\$" . number_format($montoOrig, 2) . ").";
            }

            // 4. Fechas y Días de Crédito
            $fEmi = $this->parsearFecha($fEmiRaw);
            $fVenc = $this->parsearFecha($fVencRaw);
            $diasCred = $this->parsearEntero($diasRaw);

            if ($diasCred === null) {
                if ($fEmi && $fVenc) {
                    $diasCred = max(0, (int) $fEmi->diffInDays($fVenc, false));
                } elseif ($clienteObj && (int) ($clienteObj->dias_credito ?? 0) > 0) {
                    $diasCred = (int) $clienteObj->dias_credito;
                } else {
                    $diasCred = 30;
                }
            }

            if (!$fEmi && $fVenc) {
                $fEmi = $fVenc->copy()->subDays($diasCred);
                $avisos[] = 'Emisión estimada desde vencimiento y plazo';
            } elseif (!$fEmi && !$fVenc) {
                if ($fEmiRaw !== '') {
                    $errores[] = "Fecha de emisión inválida: '{$fEmiRaw}'.";
                } else {
                    $fEmi = Carbon::parse($fechaCorteDefault)->startOfDay();
                    $avisos[] = "Emisión asumida a fecha de corte ({$fEmi->format('d/m/Y')})";
                }
            }

            if ($fEmi && !$fVenc) {
                if ($fVencRaw !== '') {
                    $errores[] = "Fecha de vencimiento inválida: '{$fVencRaw}'.";
                } else {
                    $fVenc = $fEmi->copy()->addDays($diasCred);
                }
            }

            if ($fEmi && $fVenc && $fVenc->lt($fEmi)) {
                $errores[] = "La fecha de vencimiento ({$fVenc->format('d/m/Y')}) es anterior a la emisión ({$fEmi->format('d/m/Y')}).";
            }

            // 5. Vendedor y Límite de crédito (opcionales)
            $idVendedor = null;
            $vendedorNombreMatch = '';
            if ($vendedorRaw !== '') {
                $vMatch = $this->buscarVendedorEnCatalogo($vendedorRaw, $cat['vendedores']);
                if ($vMatch) {
                    $idVendedor = $vMatch['id'];
                    $vendedorNombreMatch = $vMatch['nombre'];
                } else {
                    $avisos[] = "Vendedor '{$vendedorRaw}' no coincide con usuarios activos (se dejará sin asignar)";
                }
            }

            $limiteCredito = $this->parsearMonto($limiteRaw);
            if ($actualizarCredito && $limiteCredito !== null && $limiteCredito > 0) {
                $avisos[] = 'Actualizará límite crédito a $' . number_format($limiteCredito, 2);
            }

            // 6. Detección de duplicados (contra BD y contra el propio archivo)
            $esDuplicado = false;
            $motivoDuplicado = '';
            $docKey = mb_strtoupper(trim($numDoc), 'UTF-8');
            $ctrlKey = mb_strtoupper(trim($controlDte), 'UTF-8');

            if ($ctrlKey !== '' && isset($cat['existentes_control'][$ctrlKey])) {
                $esDuplicado = true;
                $motivoDuplicado = "Ya existe en cartera por N° Control DTE ({$controlDte})";
            } elseif ($clienteObj && $docKey !== '' && isset($cat['existentes_doc'][$clienteObj->id_cliente . '|' . $docKey])) {
                $esDuplicado = true;
                $motivoDuplicado = "Ya existe el documento '{$numDoc}' para este cliente en CxC";
            }

            $archivoKey = ($clienteObj ? ('ID:' . $clienteObj->id_cliente) : ('NEW:' . mb_strtoupper($codigoCli ?: $nombreCli, 'UTF-8'))) . '|' . $docKey;
            if (!$esDuplicado && $docKey !== '' && isset($vistosArchivo[$archivoKey])) {
                $esDuplicado = true;
                $motivoDuplicado = "Documento repetido dentro del mismo archivo (fila {$vistosArchivo[$archivoKey]})";
            } elseif ($docKey !== '') {
                $vistosArchivo[$archivoKey] = $filaExcel;
            }

            $estadoFila = 'VALIDA';
            if (!empty($errores)) {
                $estadoFila = 'ERROR';
                $resumen['errores']++;
            } elseif ($esDuplicado && $omitirDuplicados) {
                $estadoFila = 'DUPLICADO';
                $resumen['duplicadas']++;
            } else {
                if ($esDuplicado) {
                    $avisos[] = $motivoDuplicado . ' (se importará porque desactivó omitir duplicados)';
                }
                $resumen['validas']++;
                $resumen['monto_original_valido'] = round($resumen['monto_original_valido'] + (float) $montoOrig, 2);
                $resumen['saldo_pendiente_valido'] = round($resumen['saldo_pendiente_valido'] + (float) $saldoPend, 2);
            }

            $filasEvaluadas[] = [
                'fila'               => $filaExcel,
                'estado'             => $estadoFila,
                'errores'            => $errores,
                'avisos'             => $avisos,
                'motivo_duplicado'   => $motivoDuplicado,
                'cliente_id'         => $clienteObj?->id_cliente,
                'cliente_codigo'     => $clienteObj?->codigo ?: $codigoCli,
                'cliente_nombre'     => $clienteObj?->nombre ?: $nombreCli,
                'cliente_nit_nrc'    => $nitNrc,
                'cliente_accion'     => $clienteAccion,
                'tipo_dte'           => $tipoDte,
                'numero_documento'   => $numDoc,
                'dte_numero_control' => $controlDte !== '' ? $controlDte : null,
                'fecha_emision'      => $fEmi?->toDateString(),
                'fecha_emision_fmt'  => $fEmi?->format('d/m/Y') ?? $fEmiRaw,
                'fecha_vencimiento'  => $fVenc?->toDateString(),
                'fecha_venc_fmt'     => $fVenc?->format('d/m/Y') ?? $fVencRaw,
                'dias_credito'       => $diasCred,
                'monto_original'     => $montoOrig !== null ? round($montoOrig, 2) : 0.00,
                'saldo_pendiente'    => $saldoPend !== null ? round($saldoPend, 2) : 0.00,
                'id_vendedor'        => $idVendedor,
                'vendedor_nombre'    => $vendedorNombreMatch ?: $vendedorRaw,
                'observaciones'      => $obsRaw !== '' ? $obsRaw : null,
                'limite_credito'     => $limiteCredito,
            ];
        }

        $resumen['clientes_nuevos_est'] = count($clientesNuevosDetectados);

        return [
            'sheets'            => $parsed['sheets'],
            'sheet_index'       => $parsed['sheet_index'],
            'sheet_name'        => $parsed['sheet_name'],
            'header_row'        => $headerRowIdx,
            'headers'           => $headers,
            'mapeo'             => $mapeo,
            'opciones'          => [
                'crear_clientes_faltantes'   => $crearClientes,
                'actualizar_credito_cliente' => $actualizarCredito,
                'omitir_duplicados'          => $omitirDuplicados,
                'tipo_defecto'               => $tipoPorDefecto,
                'fecha_corte'                => $fechaCorteDefault,
            ],
            'resumen'           => $resumen,
            'filas'             => $filasEvaluadas,
        ];
    }

    /**
     * Ejecuta la importación transaccional de todas las filas válidas detectadas en el archivo.
     */
    public function ejecutarImportacion(
        string $filePath,
        string $extension,
        int $idEmpresa,
        ?int $idUsuario,
        array $opciones = []
    ): array {
        $analisis = $this->analizarArchivo($filePath, $extension, $idEmpresa, $opciones);

        $filasValidas = array_values(array_filter($analisis['filas'], fn($f) => $f['estado'] === 'VALIDA'));
        if (empty($filasValidas)) {
            throw new \RuntimeException('No hay filas válidas para importar. Revise el detalle de errores o duplicados.');
        }

        $crearClientes = !empty($analisis['opciones']['crear_clientes_faltantes']);
        $actualizarCredito = !empty($analisis['opciones']['actualizar_credito_cliente']);

        $importados = 0;
        $clientesCreados = 0;
        $clientesActualizados = 0;
        $totalSaldoCargado = 0.00;
        $clientesNuevosCache = [];

        DB::transaction(function () use (
            $filasValidas,
            $idEmpresa,
            $idUsuario,
            $crearClientes,
            $actualizarCredito,
            &$importados,
            &$clientesCreados,
            &$clientesActualizados,
            &$totalSaldoCargado,
            &$clientesNuevosCache
        ) {
            foreach ($filasValidas as $f) {
                $idCliente = $f['cliente_id'];

                // Crear cliente nuevo si corresponde
                if (!$idCliente && $crearClientes) {
                    $clave = mb_strtoupper(trim(($f['cliente_codigo'] ?: '') . '|' . ($f['cliente_nit_nrc'] ?: '') . '|' . ($f['cliente_nombre'] ?: '')), 'UTF-8');
                    if (isset($clientesNuevosCache[$clave])) {
                        $idCliente = $clientesNuevosCache[$clave];
                    } else {
                        $nuevo = $this->crearClienteDesdeFila($f);
                        $idCliente = (int) $nuevo->id_cliente;
                        $clientesNuevosCache[$clave] = $idCliente;
                        $clientesCreados++;
                    }
                }

                if (!$idCliente) {
                    continue;
                }

                // Opcional: actualizar días y límite de crédito del cliente
                if ($actualizarCredito) {
                    $updates = [];
                    if (!empty($f['limite_credito']) && $f['limite_credito'] > 0) {
                        $updates['limite_credito'] = round((float) $f['limite_credito'], 2);
                    }
                    if ($f['dias_credito'] !== null && (int) $f['dias_credito'] > 0) {
                        $updates['dias_credito'] = (int) $f['dias_credito'];
                    }
                    if (!empty($updates)) {
                        Cliente::where('id_cliente', $idCliente)->update($updates);
                        $clientesActualizados++;
                    }
                }

                $this->cxcService->registrarCargoManual([
                    'id_cliente'         => $idCliente,
                    'id_vendedor'        => $f['id_vendedor'],
                    'origen'             => 'SALDO_INICIAL',
                    'tipo_dte'           => $f['tipo_dte'],
                    'numero_documento'   => $f['numero_documento'],
                    'dte_numero_control' => $f['dte_numero_control'],
                    'fecha_emision'      => $f['fecha_emision'],
                    'dias_credito'       => $f['dias_credito'],
                    'fecha_vencimiento'  => $f['fecha_vencimiento'],
                    'monto_original'     => $f['monto_original'],
                    'saldo_pendiente'    => $f['saldo_pendiente'],
                    'observaciones'      => $f['observaciones'] ?: 'Carga masiva de saldo inicial',
                ], $idEmpresa, $idUsuario);

                $importados++;
                $totalSaldoCargado = round($totalSaldoCargado + (float) $f['saldo_pendiente'], 2);
            }
        });

        return [
            'importados'            => $importados,
            'duplicadas_omitidas'   => $analisis['resumen']['duplicadas'],
            'errores_omitidos'      => $analisis['resumen']['errores'],
            'clientes_creados'      => $clientesCreados,
            'clientes_actualizados' => $clientesActualizados,
            'total_saldo_cargado'   => $totalSaldoCargado,
        ];
    }

    // =========================================================================
    // UTILIDADES DE DETECCIÓN, NORMALIZACIÓN Y PARSEO
    // =========================================================================

    protected function detectHeaderRow(array $rawRows): int
    {
        $maxScan = min(15, count($rawRows));
        $bestIdx = 0;
        $bestScore = -1;

        for ($i = 0; $i < $maxScan; $i++) {
            $score = 0;
            $seenFields = [];
            foreach ($rawRows[$i] as $cell) {
                $field = $this->matchHeaderSynonym((string) $cell);
                if ($field !== null && !isset($seenFields[$field])) {
                    $seenFields[$field] = true;
                    $score++;
                }
            }
            if ($score > $bestScore) {
                $bestScore = $score;
                $bestIdx = $i;
            }
        }

        return $bestScore >= 2 ? $bestIdx : 0;
    }

    protected function autoMapearColumnas(array $headers): array
    {
        $mapeo = [];
        foreach (array_keys(self::CAMPOS_DESTINO) as $campo) {
            $mapeo[$campo] = null;
        }

        $usados = [];

        // Pasada 1: coincidencia exacta de sinónimo
        foreach ($headers as $colIdx => $label) {
            $norm = $this->normalizarTextoEncabezado($label);
            if ($norm === '') {
                continue;
            }
            foreach (self::SINONIMOS as $campo => $lista) {
                if ($mapeo[$campo] !== null) {
                    continue;
                }
                if (in_array($norm, $lista, true)) {
                    $mapeo[$campo] = $colIdx;
                    $usados[$colIdx] = true;
                    break;
                }
            }
        }

        // Pasada 2: coincidencia por subcadena para encabezados descriptivos
        foreach ($headers as $colIdx => $label) {
            if (isset($usados[$colIdx])) {
                continue;
            }
            $norm = $this->normalizarTextoEncabezado($label);
            if ($norm === '') {
                continue;
            }
            foreach (self::SINONIMOS as $campo => $lista) {
                if ($mapeo[$campo] !== null) {
                    continue;
                }
                foreach ($lista as $sin) {
                    if (strlen($sin) >= 4 && str_contains($norm, $sin)) {
                        $mapeo[$campo] = $colIdx;
                        $usados[$colIdx] = true;
                        break 2;
                    }
                }
            }
        }

        return $mapeo;
    }

    protected function sanitizarMapeo(array $rawMap, int $maxCols): array
    {
        $clean = [];
        foreach (array_keys(self::CAMPOS_DESTINO) as $campo) {
            $v = $rawMap[$campo] ?? null;
            if ($v !== null && $v !== '' && is_numeric($v)) {
                $i = (int) $v;
                $clean[$campo] = ($i >= 0 && $i < $maxCols) ? $i : null;
            } else {
                $clean[$campo] = null;
            }
        }
        return $clean;
    }

    protected function matchHeaderSynonym(string $label): ?string
    {
        $norm = $this->normalizarTextoEncabezado($label);
        if ($norm === '') {
            return null;
        }
        foreach (self::SINONIMOS as $campo => $lista) {
            if (in_array($norm, $lista, true)) {
                return $campo;
            }
            foreach ($lista as $sin) {
                if (strlen($sin) >= 4 && str_contains($norm, $sin)) {
                    return $campo;
                }
            }
        }
        return null;
    }

    protected function normalizarTextoEncabezado(string $txt): string
    {
        $txt = mb_strtolower(trim($txt), 'UTF-8');
        $txt = str_replace(
            ['á', 'é', 'í', 'ó', 'ú', 'ñ', 'ü', '°', '$', '(', ')', '.', '/', '-'],
            ['a', 'e', 'i', 'o', 'u', 'n', 'u', '', '', ' ', ' ', ' ', ' ', '_'],
            $txt
        );
        $txt = preg_replace('/[^a-z0-9_\s]/', '', $txt) ?? '';
        $txt = preg_replace('/\s+/', '_', trim($txt)) ?? '';
        return trim($txt, '_');
    }

    protected function esFilaVacia(array $row): bool
    {
        foreach ($row as $v) {
            if (trim((string) $v) !== '') {
                return false;
            }
        }
        return true;
    }

    protected function esFilaDeTotal(array $row): bool
    {
        $primeros = [];
        foreach (array_slice($row, 0, 4) as $v) {
            $t = mb_strtoupper(trim((string) $v), 'UTF-8');
            if ($t !== '') {
                $primeros[] = $t;
            }
        }
        if (empty($primeros)) {
            return false;
        }
        $primero = $primeros[0];
        return (bool) preg_match('/^(TOTAL|TOTALES|SUBTOTAL|GRAN TOTAL|TOTAL GENERAL|RESUMEN)\b/u', $primero);
    }

    protected function cargarCatalogos(int $idEmpresa): array
    {
        $clientes = Cliente::where('estado', '!=', 'ELIMINADO')->get();
        $porCodigo = [];
        $porDoc = [];
        $porNombre = [];

        foreach ($clientes as $c) {
            $cod = mb_strtoupper(trim((string) ($c->codigo ?? '')), 'UTF-8');
            if ($cod !== '') {
                $porCodigo[$cod] = $c;
            }
            foreach ([$c->nit, $c->nrc, $c->documento, $c->nite] as $doc) {
                $cleanDoc = preg_replace('/[^A-Za-z0-9]/', '', (string) ($doc ?? ''));
                if ($cleanDoc !== '') {
                    $porDoc[strtoupper($cleanDoc)] = $c;
                }
            }
            $nom = $this->normalizarNombreComparacion((string) ($c->nombre ?? ''));
            if ($nom !== '') {
                $porNombre[$nom] = $c;
            }
        }

        $vendedores = [];
        foreach (DB::table('usuarios')->where('inactivo', 0)->get(['id_usuario', 'nombre', 'apellidos']) as $u) {
            $full = trim(($u->nombre ?? '') . ' ' . ($u->apellidos ?? ''));
            if ($full !== '') {
                $vendedores[] = [
                    'id'     => (int) $u->id_usuario,
                    'nombre' => $full,
                    'norm'   => $this->normalizarNombreComparacion($full),
                ];
            }
        }

        $existentesDoc = [];
        $existentesControl = [];
        $cuentas = CxcCuenta::where('id_empresa', $idEmpresa)
            ->where('estado', '!=', 'ANULADA')
            ->get(['id_cliente', 'numero_documento', 'dte_numero_control']);

        foreach ($cuentas as $cta) {
            $docK = mb_strtoupper(trim((string) $cta->numero_documento), 'UTF-8');
            if ($docK !== '') {
                $existentesDoc[$cta->id_cliente . '|' . $docK] = true;
            }
            $ctrlK = mb_strtoupper(trim((string) ($cta->dte_numero_control ?? '')), 'UTF-8');
            if ($ctrlK !== '') {
                $existentesControl[$ctrlK] = true;
            }
        }

        return [
            'por_codigo'         => $porCodigo,
            'por_doc'            => $porDoc,
            'por_nombre'         => $porNombre,
            'vendedores'         => $vendedores,
            'existentes_doc'     => $existentesDoc,
            'existentes_control' => $existentesControl,
        ];
    }

    protected function buscarClienteEnCatalogo(string $codigo, string $nitNrc, string $nombre, array $cat): array
    {
        $codKey = mb_strtoupper(trim($codigo), 'UTF-8');
        if ($codKey !== '' && isset($cat['por_codigo'][$codKey])) {
            return ['cliente' => $cat['por_codigo'][$codKey], 'metodo' => 'POR_CODIGO'];
        }

        $docClean = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $nitNrc) ?? '');
        if ($docClean !== '' && isset($cat['por_doc'][$docClean])) {
            return ['cliente' => $cat['por_doc'][$docClean], 'metodo' => 'POR_NIT_NRC'];
        }

        // También probar si el usuario puso NIT/NRC en la columna codigo_cliente
        $codClean = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $codigo) ?? '');
        if ($codClean !== '' && isset($cat['por_doc'][$codClean])) {
            return ['cliente' => $cat['por_doc'][$codClean], 'metodo' => 'POR_NIT_NRC'];
        }

        $nomNorm = $this->normalizarNombreComparacion($nombre);
        if ($nomNorm !== '' && isset($cat['por_nombre'][$nomNorm])) {
            return ['cliente' => $cat['por_nombre'][$nomNorm], 'metodo' => 'POR_NOMBRE'];
        }

        return ['cliente' => null, 'metodo' => 'NO_ENCONTRADO'];
    }

    protected function buscarVendedorEnCatalogo(string $texto, array $vendedores): ?array
    {
        $norm = $this->normalizarNombreComparacion($texto);
        if ($norm === '') {
            return null;
        }
        foreach ($vendedores as $v) {
            if ($v['norm'] === $norm) {
                return $v;
            }
        }
        foreach ($vendedores as $v) {
            if (str_contains($v['norm'], $norm) || str_contains($norm, $v['norm'])) {
                return $v;
            }
        }
        return null;
    }

    protected function crearClienteDesdeFila(array $f): Cliente
    {
        $codigo = trim((string) ($f['cliente_codigo'] ?? ''));
        if ($codigo === '' || Cliente::where('codigo', $codigo)->exists()) {
            $nextNum = (int) (DB::table('clientes')->max('id_cliente') ?? 0) + 1;
            $codigo = 'CLI-IMP-' . str_pad((string) $nextNum, 4, '0', STR_PAD_LEFT);
            while (Cliente::where('codigo', $codigo)->exists()) {
                $nextNum++;
                $codigo = 'CLI-IMP-' . str_pad((string) $nextNum, 4, '0', STR_PAD_LEFT);
            }
        }

        $nitNrc = trim((string) ($f['cliente_nit_nrc'] ?? ''));
        $cleanDigits = preg_replace('/[^0-9]/', '', $nitNrc) ?? '';
        $nit = strlen($cleanDigits) === 14 ? $nitNrc : null;
        $nrc = (strlen($cleanDigits) >= 4 && strlen($cleanDigits) <= 9) ? $nitNrc : null;

        $attrs = [
            'codigo'           => $codigo,
            'nombre'           => trim((string) ($f['cliente_nombre'] ?: $codigo)),
            'nombre_comercial' => trim((string) ($f['cliente_nombre'] ?: $codigo)),
            'tipo_cliente'     => $nrc ? 'Jurídico' : 'Natural',
            'documento'        => $nitNrc ?: null,
            'nit'              => $nit,
            'nrc'              => $nrc,
            'dias_credito'     => max(0, (int) ($f['dias_credito'] ?? 30)),
            'limite_credito'   => !empty($f['limite_credito']) ? round((float) $f['limite_credito'], 2) : 0.00,
            'estado'           => 'ACTIVO',
        ];

        $colsTabla = Schema::getColumnListing('clientes');
        $attrsFiltrados = array_intersect_key($attrs, array_flip($colsTabla));

        return Cliente::create($attrsFiltrados);
    }

    protected function normalizarTipoDocumento(string $raw, string $default = '03'): string
    {
        $t = mb_strtoupper(trim($raw), 'UTF-8');
        if ($t === '') {
            return $default;
        }
        if (in_array($t, ['03', '3', 'CCF', 'CREDITO FISCAL', 'CRÉDITO FISCAL', 'COMPROBANTE DE CREDITO FISCAL'], true) || str_contains($t, 'CCF') || str_contains($t, 'CREDITO')) {
            return '03';
        }
        if (in_array($t, ['01', '1', 'FE', 'FCF', 'FAC', 'FACTURA', 'CONSUMIDOR FINAL'], true) || str_contains($t, 'FACTURA') || str_contains($t, 'CONSUMIDOR')) {
            return '01';
        }
        if (in_array($t, ['11', 'FEX', 'EXPORTACION', 'EXPORTACIÓN'], true) || str_contains($t, 'EXPORT')) {
            return '11';
        }
        if (in_array($t, ['06', '6', 'ND', 'NOTA DE DEBITO', 'NOTA DE DÉBITO'], true) || str_contains($t, 'DEBITO') || str_contains($t, 'DÉBITO')) {
            return '06';
        }
        if (in_array($t, ['INI', 'INICIAL', 'SALDO', 'SALDO INICIAL', 'CONSOLIDADO'], true) || str_contains($t, 'INICIAL') || str_contains($t, 'SALDO')) {
            return 'INI';
        }
        return $default;
    }

    protected function normalizarNombreComparacion(string $txt): string
    {
        $txt = mb_strtoupper(trim($txt), 'UTF-8');
        $txt = str_replace(['Á', 'É', 'Í', 'Ó', 'Ú', 'Ü'], ['A', 'E', 'I', 'O', 'U', 'U'], $txt);
        $txt = preg_replace('/[^A-Z0-9\s]/', ' ', $txt) ?? '';
        return trim(preg_replace('/\s+/', ' ', $txt) ?? '');
    }

    public function parsearMonto(string $raw): ?float
    {
        $s = trim($raw);
        if ($s === '' || $s === '-' || $s === '--') {
            return null;
        }
        // Quitar símbolos de moneda y espacios
        $s = str_replace(['$', 'USD', 'US$', ' '], '', $s);
        // Paréntesis contables negativos ej. (150.00)
        $negativo = false;
        if (str_starts_with($s, '(') && str_ends_with($s, ')')) {
            $negativo = true;
            $s = substr($s, 1, -1);
        }

        // Determinar formato decimal: 1.250,50 vs 1,250.50
        $tieneComa = str_contains($s, ',');
        $tienePunto = str_contains($s, '.');

        if ($tieneComa && $tienePunto) {
            if (strrpos($s, ',') > strrpos($s, '.')) {
                // Formato europeo: 1.250,50
                $s = str_replace('.', '', $s);
                $s = str_replace(',', '.', $s);
            } else {
                // Formato americano: 1,250.50
                $s = str_replace(',', '', $s);
            }
        } elseif ($tieneComa) {
            $partes = explode(',', $s);
            if (count($partes) === 2 && strlen($partes[1]) <= 2) {
                $s = $partes[0] . '.' . $partes[1];
            } else {
                $s = str_replace(',', '', $s);
            }
        }

        if (!is_numeric($s)) {
            return null;
        }

        $val = round((float) $s, 2);
        return $negativo ? -$val : $val;
    }

    protected function parsearEntero(string $raw): ?int
    {
        $s = trim($raw);
        if ($s === '') {
            return null;
        }
        $clean = preg_replace('/[^0-9\-]/', '', $s) ?? '';
        if ($clean === '' || !is_numeric($clean)) {
            return null;
        }
        return max(0, (int) $clean);
    }

    public function parsearFecha(string $raw): ?Carbon
    {
        $s = trim($raw);
        if ($s === '') {
            return null;
        }

        // Serial numérico de Excel (ej. 45900..55000)
        if (is_numeric($s) && (float) $s >= 25000 && (float) $s <= 70000) {
            $s = SimpleXlsxReader::excelSerialToDateString((float) $s);
        }

        // Quitar hora si viene con timestamp
        if (preg_match('/^(\d{4}-\d{2}-\d{2})[ T]/', $s, $m)) {
            $s = $m[1];
        } elseif (preg_match('/^(\d{1,2}[\/\-]\d{1,2}[\/\-]\d{2,4})[ T]/', $s, $m)) {
            $s = $m[1];
        }

        // Formatos estándar ISO y latinoamericanos (DD/MM/YYYY prioritario)
        $formatos = [
            'Y-m-d',
            'd/m/Y',
            'd-m-Y',
            'd.m.Y',
            'd/m/y',
            'd-m-y',
            'Y/m/d',
        ];

        foreach ($formatos as $fmt) {
            try {
                $dt = Carbon::createFromFormat('!' . $fmt, $s);
                if ($dt !== false && $dt->year >= 1990 && $dt->year <= 2100) {
                    return $dt->startOfDay();
                }
            } catch (\Throwable $e) {
                // probar siguiente formato
            }
        }

        // Meses abreviados en español: ej. 15/oct/2026 o 15-ene-26
        $mesesEs = [
            'ene' => 'Jan', 'feb' => 'Feb', 'mar' => 'Mar', 'abr' => 'Apr',
            'may' => 'May', 'jun' => 'Jun', 'jul' => 'Jul', 'ago' => 'Aug',
            'sep' => 'Sep', 'sept' => 'Sep', 'oct' => 'Oct', 'nov' => 'Nov', 'dic' => 'Dec',
        ];
        $sEn = preg_replace_callback('/[a-zA-Záéíóú]+/u', function ($m) use ($mesesEs) {
            $k = mb_strtolower($m[0], 'UTF-8');
            return $mesesEs[$k] ?? $m[0];
        }, $s);

        try {
            $dt = Carbon::parse($sEn);
            if ($dt->year >= 1990 && $dt->year <= 2100) {
                return $dt->startOfDay();
            }
        } catch (\Throwable $e) {
            return null;
        }

        return null;
    }
}
