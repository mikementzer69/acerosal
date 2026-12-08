<?php

namespace App\Services\Iva;

use App\Models\Inventario\Cliente;
use App\Models\Inventario\Empresa;
use App\Models\Inventario\OrdenDespacho;
use App\Services\DteClientService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class LibroVentasService
{
    public const MESES = [
        1  => 'Enero',
        2  => 'Febrero',
        3  => 'Marzo',
        4  => 'Abril',
        5  => 'Mayo',
        6  => 'Junio',
        7  => 'Julio',
        8  => 'Agosto',
        9  => 'Septiembre',
        10 => 'Octubre',
        11 => 'Noviembre',
        12 => 'Diciembre',
    ];

    public const TIPOS_INGRESO_RENTA = [
        '1' => '1 - Profesiones, Artes y Oficios',
        '2' => '2 - Actividades de Servicios',
        '3' => '3 - Actividades Comerciales',
        '4' => '4 - Actividades Industriales',
        '5' => '5 - Actividades Agropecuarias',
        '6' => '6 - Utilidades y Dividendos',
        '7' => '7 - Exportaciones de Bienes',
        '8' => '8 - Servicios Realizados en el Exterior',
        '9' => '9 - Exportaciones de Servicios',
        '10' => '10 - Otras Rentas Gravables',
        '12' => '12 - Ingresos que ya fueron sujetos de retención',
        '13' => '13 - Sujetos pasivos excluidos',
    ];

    protected const PAISES_CENTROAMERICA = [
        'GUATEMALA',
        'HONDURAS',
        'NICARAGUA',
        'COSTA RICA',
        'PANAMA',
        'PANAMÁ',
        'BELICE',
        'BELIZE',
        'GT',
        'HN',
        'NI',
        'CR',
        'PA',
        'BZ',
    ];

    protected DteClientService $dteClient;

    public function __construct(DteClientService $dteClient)
    {
        $this->dteClient = $dteClient;
    }

    /**
     * Genera la estructura completa de los Libros de Ventas (Normativa Ministerio de Hacienda - El Salvador):
     * - Libro de Ventas a Contribuyentes (Anexo 1 F07: CCF 03, NC 05, ND 06)
     * - Libro de Ventas a Consumidor Final y Exportaciones (Anexo 2 F07: FE 01, FEX 11)
     * - Resumen Mensual consolidado para declaración F07
     */
    public function generar(array $filtros, ?int $idEmpresa = null): array
    {
        $idEmpresa = $idEmpresa ?: (int) (session('idEmpresa') ?: 1);
        $anio = (int) ($filtros['anio'] ?? now()->year);
        $mes = (int) ($filtros['mes'] ?? now()->month);
        if ($mes < 1 || $mes > 12) {
            $mes = (int) now()->month;
        }
        if ($anio < 2020 || $anio > 2100) {
            $anio = (int) now()->year;
        }

        $fechaInicio = Carbon::createFromDate($anio, $mes, 1)->startOfMonth()->format('Y-m-d');
        $fechaFin = Carbon::createFromDate($anio, $mes, 1)->endOfMonth()->format('Y-m-d');

        $tipoLibro = in_array(($filtros['tipo_libro'] ?? ''), ['contribuyentes', 'consumidor_final', 'resumen'], true)
            ? $filtros['tipo_libro']
            : 'contribuyentes';

        $modoCf = in_array(($filtros['modo_cf'] ?? ''), ['diario', 'detalle'], true)
            ? $filtros['modo_cf']
            : 'diario';

        $incluirAnulados = array_key_exists('incluir_anulados', $filtros)
            ? filter_var($filtros['incluir_anulados'], FILTER_VALIDATE_BOOLEAN)
            : true;

        $tipoIngresoRenta = (string) ($filtros['tipo_ingreso_renta'] ?? '3');
        if (!array_key_exists($tipoIngresoRenta, self::TIPOS_INGRESO_RENTA)) {
            $tipoIngresoRenta = '3';
        }

        $empresa = Empresa::where('id_empresa', $idEmpresa)->first();

        // Siempre solicitamos los anulados a la API para mantener trazabilidad completa
        // y decidimos aquí si incluirlos en la tabla visual (en CSV F07 siempre se excluyen).
        $respuestaApi = $this->dteClient->obtenerVentasDiarias([
            'fecha_inicio'     => $fechaInicio,
            'fecha_fin'        => $fechaFin,
            'id_empresa'       => $idEmpresa,
            'incluir_anulados' => 1,
        ]);

        $fuente = 'DTE_API';
        $advertencia = null;
        $emisorApi = null;

        if (!empty($respuestaApi['success']) && $respuestaApi['success'] === true) {
            $rawDocs = $respuestaApi['data'] ?? [];
            $emisorApi = $respuestaApi['emisor'] ?? null;
            $documentos = $this->normalizarDesdeApi($rawDocs, $idEmpresa);
        } else {
            $fuente = 'ERP_LOCAL';
            $advertencia = $respuestaApi['message']
                ?? 'No se pudo conectar al servicio de Facturación Electrónica; mostrando respaldo local de órdenes facturadas.';
            $documentos = $this->normalizarRespaldoLocal($idEmpresa, $fechaInicio, $fechaFin);
        }

        // Separar documentos por libro legal
        $docsContribuyentesTodos = array_values(array_filter(
            $documentos,
            fn(array $d) => in_array($d['tipo_dte'], ['03', '05', '06'], true)
        ));

        $docsConsumidorTodos = array_values(array_filter(
            $documentos,
            fn(array $d) => in_array($d['tipo_dte'], ['01', '11'], true)
        ));

        $contribuyentes = $this->construirLibroContribuyentes($docsContribuyentesTodos, $incluirAnulados);
        $consumidorFinal = $this->construirLibroConsumidorFinal($docsConsumidorTodos, $incluirAnulados);
        $resumenF07 = $this->construirResumenF07($contribuyentes, $consumidorFinal);

        $razonLimpia = trim((string) ($empresa->razon_social ?? ''));
        if ($razonLimpia !== '' && str_contains(mb_strtolower($razonLimpia, 'UTF-8'), 'prueba')) {
            $razonLimpia = '';
        }

        $empresaNombre = $this->sanitizarTextoUtf8(trim((string) (
            ($emisorApi['nombre_razon_social'] ?? '')
            ?: ($empresa->nombre ?? '')
            ?: $razonLimpia
            ?: 'ACEROSAL S.A. DE C.V.'
        )));

        return [
            'empresa' => [
                'id_empresa'   => $idEmpresa,
                'nombre'       => $empresaNombre,
                'razon_social' => $empresaNombre,
                'nit'          => $this->limpiarTexto($emisorApi['nit'] ?? ($empresa->nit ?? '')),
                'nrc'          => $this->limpiarTexto($emisorApi['nrc'] ?? ($empresa->nrc ?? '')),
                'direccion'    => $empresa->direccion ?? '',
            ],
            'filtros' => [
                'anio'                => $anio,
                'mes'                 => $mes,
                'mes_nombre'          => self::MESES[$mes] ?? (string) $mes,
                'periodo_texto'       => mb_strtoupper((self::MESES[$mes] ?? '') . " DE {$anio}", 'UTF-8'),
                'periodo_ym'          => sprintf('%04d%02d', $anio, $mes),
                'fecha_inicio'        => $fechaInicio,
                'fecha_fin'           => $fechaFin,
                'fecha_inicio_fmt'    => Carbon::parse($fechaInicio)->format('d/m/Y'),
                'fecha_fin_fmt'       => Carbon::parse($fechaFin)->format('d/m/Y'),
                'tipo_libro'          => $tipoLibro,
                'modo_cf'             => $modoCf,
                'incluir_anulados'    => $incluirAnulados,
                'tipo_ingreso_renta'  => $tipoIngresoRenta,
            ],
            'fuente'           => $fuente,
            'advertencia'      => $advertencia,
            'generado_en'      => now()->format('d/m/Y'),
            'generado_hora'    => now()->format('d/m/Y H:i'),
            'contribuyentes'   => $contribuyentes,
            'consumidor_final' => $consumidorFinal,
            'resumen_f07'      => $resumenF07,
        ];
    }

    /**
     * Genera las filas CSV del Anexo 1 (Ventas a Contribuyentes — F07 v14, 20 columnas, delimitador ';', sin encabezados).
     * Reglas DGII:
     * - Excluye DTE invalidados (se declaran en su propio control de invalidaciones).
     * - Notas de Crédito (05) van con montos POSITIVOS en CSV (el portal de Hacienda las resta según tipo 05).
     * - Resolución = N° Control sin guiones; Serie = Sello MH; N° Documento = Código de Generación sin guiones.
     */
    public function construirCsvAnexo1(array $reporte): string
    {
        $tipoIngreso = (string) ($reporte['filtros']['tipo_ingreso_renta'] ?? '3');
        $lineas = [];

        foreach ($reporte['contribuyentes']['registros_validos_csv'] as $r) {
            $exentas = abs((float) $r['exentas']);
            $noSujetas = abs((float) $r['no_sujetas']);
            $gravadas = abs((float) $r['gravadas']);
            $debitoFiscal = abs((float) $r['debito_fiscal']);
            $terceros = 0.00;
            $debitoTerceros = 0.00;
            $totalVentas = round($exentas + $noSujetas + $gravadas + $debitoFiscal + $terceros + $debitoTerceros, 2);

            $nrcSinGuion = $this->soloAlfanumerico($r['cliente_nrc']);
            $nitSinGuion = $this->soloAlfanumerico($r['cliente_nit']);
            $duiSinGuion = $this->soloAlfanumerico($r['cliente_dui']);

            // Columna H (NIT o NRC del cliente) y Columna Q (DUI del cliente)
            $colNitNrc = $nrcSinGuion !== '' ? $nrcSinGuion : $nitSinGuion;
            $colDui = ($colNitNrc === '' && $duiSinGuion !== '') ? $duiSinGuion : '';

            $tipoOperacion = $this->determinarTipoOperacionRenta($gravadas, $exentas, $noSujetas, 0.0);

            $cols = [
                $r['fecha_larga'],                                      // 1  (A) Fecha emisión dd/mm/yyyy
                '4',                                                    // 2  (B) Clase de documento (4 = DTE)
                $r['tipo_dte'],                                         // 3  (C) Tipo de documento (03, 05, 06)
                $this->soloAlfanumerico($r['numero_control']),          // 4  (D) N° Resolución (N° Control sin guiones en DTE)
                $this->limpiarCsv($r['sello_recibido']),                // 5  (E) Serie (Sello recepción MH en DTE)
                $this->soloAlfanumerico($r['codigo_generacion']),       // 6  (F) N° Documento (Código generación sin guiones)
                '',                                                     // 7  (G) N° Control interno (vacío en DTE)
                $colNitNrc,                                             // 8  (H) NIT o NRC del cliente
                $this->limpiarCsv($r['cliente_nombre']),                // 9  (I) Nombre o Razón Social
                $this->fmtCsv($exentas),                                // 10 (J) Ventas exentas
                $this->fmtCsv($noSujetas),                              // 11 (K) Ventas no sujetas
                $this->fmtCsv($gravadas),                               // 12 (L) Ventas gravadas locales
                $this->fmtCsv($debitoFiscal),                           // 13 (M) Débito fiscal
                $this->fmtCsv($terceros),                               // 14 (N) Ventas a cuenta de terceros no domiciliados
                $this->fmtCsv($debitoTerceros),                         // 15 (O) Débito fiscal por ventas a cuenta de terceros
                $this->fmtCsv($totalVentas),                            // 16 (P) Total ventas
                $colDui,                                                // 17 (Q) DUI del cliente
                $tipoOperacion,                                         // 18 (R) Tipo de operación (Renta)
                $tipoIngreso,                                           // 19 (S) Tipo de ingreso (Renta)
                '1',                                                    // 20 (T) Número del anexo
            ];

            $lineas[] = implode(';', $cols);
        }

        return implode("\r\n", $lineas) . (count($lineas) > 0 ? "\r\n" : '');
    }

    /**
     * Genera las filas CSV del Anexo 2 (Ventas a Consumidor Final y Exportaciones — F07 v14, 23 columnas, delimitador ';', sin encabezados).
     * Reglas DGII:
     * - Agrupado por día y tipo de documento (01 Factura Electrónica, 11 Factura de Exportación), excluyendo invalidados.
     * - Rango diario en columnas H (Código generación inicial) e I (Código generación final) sin guiones.
     * - En tipo 01, Ventas Gravadas Locales incluye IVA.
     * - En tipo 11, el monto va en Exportaciones Dentro o Fuera de Centroamérica (nunca en Gravadas Locales).
     */
    public function construirCsvAnexo2(array $reporte): string
    {
        $tipoIngresoDefault = (string) ($reporte['filtros']['tipo_ingreso_renta'] ?? '3');
        $lineas = [];

        foreach ($reporte['consumidor_final']['agrupado_csv'] as $g) {
            $exentas = round((float) $g['exentas'], 2);
            $exentasNoProp = 0.00;
            $noSujetas = round((float) $g['no_sujetas'], 2);
            $gravadasLocales = round((float) $g['gravadas_locales'], 2);
            $expCa = round((float) $g['exportaciones_ca'], 2);
            $expFueraCa = round((float) $g['exportaciones_fuera_ca'], 2);
            $expServicios = 0.00;
            $zonasFrancas = 0.00;
            $terceros = 0.00;

            $totalVentas = round(
                $exentas + $exentasNoProp + $noSujetas + $gravadasLocales + $expCa + $expFueraCa + $expServicios + $zonasFrancas + $terceros,
                2
            );

            $expTotal = $expCa + $expFueraCa + $expServicios + $zonasFrancas;
            $tipoOperacion = $this->determinarTipoOperacionRenta($gravadasLocales, $exentas, $noSujetas, $expTotal);
            $tipoIngreso = ($g['tipo_dte'] === '11') ? '7' : $tipoIngresoDefault;

            $cols = [
                $g['fecha_larga'],                                          // 1  (A) Fecha emisión dd/mm/yyyy
                '4',                                                        // 2  (B) Clase de documento (4 = DTE)
                $g['tipo_dte'],                                             // 3  (C) Tipo de documento (01 ó 11)
                '',                                                         // 4  (D) N° de resolución (vacío en DTE)
                '',                                                         // 5  (E) Serie de documento (vacío en DTE)
                '',                                                         // 6  (F) N° Control interno DEL (vacío en DTE)
                '',                                                         // 7  (G) N° Control interno AL (vacío en DTE)
                $this->soloAlfanumerico($g['del_codigo_generacion']),       // 8  (H) N° Documento DEL (UUID sin guiones)
                $this->soloAlfanumerico($g['al_codigo_generacion']),        // 9  (I) N° Documento AL (UUID sin guiones)
                '',                                                         // 10 (J) N° Máquina registradora
                $this->fmtCsv($exentas),                                    // 11 (K) Ventas exentas
                $this->fmtCsv($exentasNoProp),                              // 12 (L) Ventas internas exentas no sujetas a proporcionalidad
                $this->fmtCsv($noSujetas),                                  // 13 (M) Ventas no sujetas
                $this->fmtCsv($gravadasLocales),                            // 14 (N) Ventas gravadas locales (con IVA)
                $this->fmtCsv($expCa),                                      // 15 (O) Exportaciones dentro de Centroamérica
                $this->fmtCsv($expFueraCa),                                 // 16 (P) Exportaciones fuera de Centroamérica
                $this->fmtCsv($expServicios),                               // 17 (Q) Exportaciones de servicios
                $this->fmtCsv($zonasFrancas),                               // 18 (R) Ventas a zonas francas y DPA (tasa cero)
                $this->fmtCsv($terceros),                                   // 19 (S) Ventas a cuenta de terceros no domiciliados
                $this->fmtCsv($totalVentas),                                // 20 (T) Total ventas
                $tipoOperacion,                                             // 21 (U) Tipo de operación (Renta)
                $tipoIngreso,                                               // 22 (V) Tipo de ingreso (Renta)
                '2',                                                        // 23 (W) Número del anexo
            ];

            $lineas[] = implode(';', $cols);
        }

        return implode("\r\n", $lineas) . (count($lineas) > 0 ? "\r\n" : '');
    }

    /**
     * Normaliza los DTE recibidos de la API factura_electronica enriqueciéndolos en lote con clientes del ERP.
     */
    protected function normalizarDesdeApi(array $rawDocs, int $idEmpresa): array
    {
        if (empty($rawDocs)) {
            return [];
        }

        $idsCliente = [];
        $idsOrden = [];
        foreach ($rawDocs as $doc) {
            if (!empty($doc['id_cliente_origen'])) {
                $idsCliente[] = (int) $doc['id_cliente_origen'];
            }
            if (!empty($doc['id_orden_despacho'])) {
                $idsOrden[] = (int) $doc['id_orden_despacho'];
            }
        }

        $ordenesPorId = !empty($idsOrden)
            ? OrdenDespacho::with('cliente')
                ->where('id_empresa', $idEmpresa)
                ->whereIn('id_orden_despacho', array_values(array_unique($idsOrden)))
                ->get()
                ->keyBy('id_orden_despacho')
            : collect();

        $clientesPorId = !empty($idsCliente)
            ? Cliente::whereIn('id_cliente', array_values(array_unique($idsCliente)))
                ->get()
                ->keyBy('id_cliente')
            : collect();

        $docs = [];
        foreach ($rawDocs as $doc) {
            $orden = !empty($doc['id_orden_despacho'])
                ? $ordenesPorId->get((int) $doc['id_orden_despacho'])
                : null;
            $cliente = $orden?->cliente;
            if (!$cliente && !empty($doc['id_cliente_origen'])) {
                $cliente = $clientesPorId->get((int) $doc['id_cliente_origen']);
            }

            $tipoDte = str_pad((string) ($doc['tipo_dte'] ?? '01'), 2, '0', STR_PAD_LEFT);
            $invalidado = !empty($doc['invalidado']);

            $totalGravadoRaw = round((float) ($doc['total_gravado'] ?? 0), 2);
            $totalExentoRaw = round((float) ($doc['total_exento'] ?? 0), 2);
            $totalNoSujetoRaw = round((float) ($doc['total_no_sujeto'] ?? 0), 2);
            $totalIvaRaw = round((float) ($doc['total_iva'] ?? 0), 2);
            $retencionRaw = round((float) ($doc['retencion_iva'] ?? 0), 2);
            $percepcionRaw = round((float) ($doc['percepcion_iva'] ?? 0), 2);
            $totalPagarRaw = round((float) ($doc['total_pagar'] ?? 0), 2);

            $nrc = $this->limpiarTexto($doc['cliente_nrc'] ?? ($cliente->nrc ?? ''));
            $numDoc = $this->limpiarTexto($doc['cliente_num_documento'] ?? '');
            $nit = $this->limpiarTexto($cliente->nit ?? '');
            $dui = $this->limpiarTexto($cliente->dui ?? '');

            // Si el cliente no vino del ERP o no tiene NIT/DUI separados, inferir desde num_documento del DTE
            if ($nit === '' && $dui === '' && $numDoc !== '') {
                $limpio = $this->soloAlfanumerico($numDoc);
                if (strlen($limpio) === 9) {
                    $dui = $numDoc;
                } else {
                    $nit = $numDoc;
                }
            }

            $paisCliente = mb_strtoupper(trim((string) ($cliente->pais ?? '')), 'UTF-8');
            $esCentroamerica = $this->esPaisCentroamericano($paisCliente);

            $fechaCarbon = Carbon::parse($doc['fecha_emision']);

            $docs[] = [
                'fecha'             => $fechaCarbon->format('Y-m-d'),
                'fecha_larga'       => $fechaCarbon->format('d/m/Y'),
                'tipo_dte'          => $tipoDte,
                'tipo_dte_corto'    => $this->etiquetaTipoDte($tipoDte),
                'numero_control'    => trim((string) ($doc['numero_control'] ?? '')),
                'codigo_generacion' => strtoupper(trim((string) ($doc['codigo_generacion'] ?? ''))),
                'sello_recibido'    => trim((string) ($doc['sello_recibido'] ?? '')),
                'estado_mh'         => trim((string) ($doc['estado_mh'] ?? 'PROCESADO')),
                'invalidado'        => $invalidado,
                'cliente_nombre'    => mb_strtoupper($this->sanitizarTextoUtf8((string) ($doc['cliente_nombre'] ?? ($cliente->nombre ?? 'CONSUMIDOR FINAL'))), 'UTF-8'),
                'cliente_nrc'       => $nrc,
                'cliente_nit'       => $nit,
                'cliente_dui'       => $dui,
                'cliente_pais'      => $paisCliente,
                'es_centroamerica'  => $esCentroamerica,
                'raw_gravado'       => $totalGravadoRaw,
                'raw_exento'        => $totalExentoRaw,
                'raw_no_sujeto'     => $totalNoSujetoRaw,
                'raw_iva'           => $totalIvaRaw,
                'raw_retencion'     => $retencionRaw,
                'raw_percepcion'    => $percepcionRaw,
                'raw_total_pagar'   => $totalPagarRaw,
            ];
        }

        usort($docs, function (array $a, array $b) {
            return [$a['fecha'], $a['tipo_dte'], $a['numero_control']]
                <=> [$b['fecha'], $b['tipo_dte'], $b['numero_control']];
        });

        return $docs;
    }

    /**
     * Respaldo local leyendo órdenes de despacho facturadas (estado_dte = 'S') si la API DTE no responde.
     */
    protected function normalizarRespaldoLocal(int $idEmpresa, string $fechaInicio, string $fechaFin): array
    {
        if (!Schema::hasColumn('ordenes_despacho', 'estado_dte')) {
            return [];
        }

        $tieneFechaDte = Schema::hasColumn('ordenes_despacho', 'dte_fecha_emision');
        $exprFecha = $tieneFechaDte ? 'DATE(COALESCE(dte_fecha_emision, fecha))' : 'DATE(fecha)';

        $ordenes = OrdenDespacho::with(['cliente', 'detalles'])
            ->where('id_empresa', $idEmpresa)
            ->where('estado_dte', 'S')
            ->whereBetween(DB::raw($exprFecha), [$fechaInicio, $fechaFin])
            ->orderByRaw("{$exprFecha} ASC")
            ->get();

        $docs = [];
        foreach ($ordenes as $ord) {
            $tipoDte = str_pad((string) ($ord->dte_tipo ?? '01'), 2, '0', STR_PAD_LEFT);
            $invalidado = strtoupper((string) ($ord->estado ?? '')) === 'ANULADA';

            $subtotalNeto = 0.0;
            foreach ($ord->detalles as $det) {
                $subtotalNeto += round((float) $det->cantidad_libras * (float) $det->precio_venta_sin_iva, 2);
            }
            $subtotalNeto = round($subtotalNeto, 2);
            $iva = in_array($tipoDte, ['03', '05', '06'], true) ? round($subtotalNeto * 0.13, 2) : 0.0;
            $gravado = ($tipoDte === '01') ? round($subtotalNeto * 1.13, 2) : $subtotalNeto;
            $totalPagar = ($tipoDte === '01') ? $gravado : round($subtotalNeto + $iva, 2);

            $cliente = $ord->cliente;
            $paisCliente = mb_strtoupper(trim((string) ($cliente->pais ?? '')), 'UTF-8');
            $fechaRaw = ($tieneFechaDte && !empty($ord->dte_fecha_emision)) ? $ord->dte_fecha_emision : $ord->fecha;
            $fechaCarbon = Carbon::parse($fechaRaw);

            $docs[] = [
                'fecha'             => $fechaCarbon->format('Y-m-d'),
                'fecha_larga'       => $fechaCarbon->format('d/m/Y'),
                'tipo_dte'          => $tipoDte,
                'tipo_dte_corto'    => $this->etiquetaTipoDte($tipoDte),
                'numero_control'    => trim((string) ($ord->dte_numero_control ?? $ord->numero_orden ?? '')),
                'codigo_generacion' => strtoupper(trim((string) ($ord->dte_codigo_generacion ?? ''))),
                'sello_recibido'    => trim((string) ($ord->dte_sello_recibido ?? '')),
                'estado_mh'         => 'PROCESADO',
                'invalidado'        => $invalidado,
                'cliente_nombre'    => mb_strtoupper($this->sanitizarTextoUtf8((string) ($cliente->nombre ?? 'CONSUMIDOR FINAL')), 'UTF-8'),
                'cliente_nrc'       => $this->limpiarTexto($cliente->nrc ?? ''),
                'cliente_nit'       => $this->limpiarTexto($cliente->nit ?? ''),
                'cliente_dui'       => $this->limpiarTexto($cliente->dui ?? ''),
                'cliente_pais'      => $paisCliente,
                'es_centroamerica'  => $this->esPaisCentroamericano($paisCliente),
                'raw_gravado'       => $gravado,
                'raw_exento'        => 0.00,
                'raw_no_sujeto'     => 0.00,
                'raw_iva'           => $iva,
                'raw_retencion'     => 0.00,
                'raw_percepcion'    => 0.00,
                'raw_total_pagar'   => $totalPagar,
            ];
        }

        usort($docs, function (array $a, array $b) {
            return [$a['fecha'], $a['tipo_dte'], $a['numero_control']]
                <=> [$b['fecha'], $b['tipo_dte'], $b['numero_control']];
        });

        return $docs;
    }

    /**
     * Construye el Libro de Ventas a Contribuyentes (Anexo 1 — CCF 03, NC 05, ND 06).
     */
    protected function construirLibroContribuyentes(array $docs, bool $incluirAnulados): array
    {
        $registros = [];
        $registrosValidosCsv = [];
        $totales = [
            'cantidad_docs'     => 0,
            'cantidad_validos'  => 0,
            'cantidad_anulados' => 0,
            'cantidad_ccf'      => 0,
            'cantidad_nc'       => 0,
            'cantidad_nd'       => 0,
            'exentas'           => 0.00,
            'no_sujetas'        => 0.00,
            'gravadas'          => 0.00,
            'debito_fiscal'     => 0.00,
            'iva_percibido'     => 0.00,
            'iva_retenido'      => 0.00,
            'total_ventas'      => 0.00,
        ];

        $correlativo = 0;

        foreach ($docs as $d) {
            $invalidado = (bool) $d['invalidado'];
            if ($invalidado) {
                $totales['cantidad_anulados']++;
                if (!$incluirAnulados) {
                    continue;
                }
            } else {
                $totales['cantidad_validos']++;
                if ($d['tipo_dte'] === '03') {
                    $totales['cantidad_ccf']++;
                } elseif ($d['tipo_dte'] === '05') {
                    $totales['cantidad_nc']++;
                } elseif ($d['tipo_dte'] === '06') {
                    $totales['cantidad_nd']++;
                }
            }

            $correlativo++;
            $signo = $invalidado ? 0.0 : ($d['tipo_dte'] === '05' ? -1.0 : 1.0);

            $exentas = round($signo * $d['raw_exento'], 2);
            $noSujetas = round($signo * $d['raw_no_sujeto'], 2);
            $gravadas = round($signo * $d['raw_gravado'], 2);
            $debitoFiscal = round($signo * $d['raw_iva'], 2);
            $ivaPercibido = round($signo * $d['raw_percepcion'], 2);
            $ivaRetenido = round($signo * $d['raw_retencion'], 2);
            $totalVentas = round($exentas + $noSujetas + $gravadas + $debitoFiscal + $ivaPercibido - $ivaRetenido, 2);

            $fila = [
                'correlativo'       => $correlativo,
                'fecha'             => $d['fecha'],
                'fecha_larga'       => $d['fecha_larga'],
                'tipo_dte'          => $d['tipo_dte'],
                'tipo_dte_corto'    => $d['tipo_dte_corto'],
                'numero_control'    => $d['numero_control'],
                'codigo_generacion' => $d['codigo_generacion'],
                'sello_recibido'    => $d['sello_recibido'],
                'invalidado'        => $invalidado,
                'cliente_nrc'       => $invalidado ? '' : $d['cliente_nrc'],
                'cliente_nit'       => $invalidado ? '' : $d['cliente_nit'],
                'cliente_dui'       => $invalidado ? '' : $d['cliente_dui'],
                'cliente_nombre'    => $invalidado ? 'ANULADO' : $d['cliente_nombre'],
                'exentas'           => $exentas,
                'no_sujetas'        => $noSujetas,
                'gravadas'          => $gravadas,
                'debito_fiscal'     => $debitoFiscal,
                'iva_percibido'     => $ivaPercibido,
                'iva_retenido'      => $ivaRetenido,
                'total_ventas'      => $totalVentas,
            ];

            $registros[] = $fila;
            if (!$invalidado) {
                $registrosValidosCsv[] = $fila;
            }

            $totales['exentas'] += $exentas;
            $totales['no_sujetas'] += $noSujetas;
            $totales['gravadas'] += $gravadas;
            $totales['debito_fiscal'] += $debitoFiscal;
            $totales['iva_percibido'] += $ivaPercibido;
            $totales['iva_retenido'] += $ivaRetenido;
            $totales['total_ventas'] += $totalVentas;
        }

        $totales['cantidad_docs'] = count($registros);
        foreach (['exentas', 'no_sujetas', 'gravadas', 'debito_fiscal', 'iva_percibido', 'iva_retenido', 'total_ventas'] as $k) {
            $totales[$k] = round($totales[$k], 2);
        }

        return [
            'registros'             => $registros,
            'registros_validos_csv' => $registrosValidosCsv,
            'totales'               => $totales,
        ];
    }

    /**
     * Construye el Libro de Ventas a Consumidor Final y Exportaciones (Anexo 2 — FE 01 y FEX 11).
     * Incluye:
     * - agrupado_dia: consolidación diaria (Art. 83 RACT)
     * - agrupado_csv: consolidación diaria solo con DTE válidos para CSV F07 Anexo 2
     * - detalle_docs: vista documento por documento para auditoría interna
     * - resumen_legal: desglose oficial Ventas Gravadas con IVA / 1.13 = Neto + Débito Fiscal 13%
     */
    protected function construirLibroConsumidorFinal(array $docs, bool $incluirAnulados): array
    {
        $detalle = [];
        $gruposVisual = [];
        $gruposCsv = [];

        $totales = [
            'cantidad_docs'          => 0,
            'cantidad_validos'       => 0,
            'cantidad_anulados'      => 0,
            'cantidad_fe'            => 0,
            'cantidad_fex'           => 0,
            'exentas'                => 0.00,
            'no_sujetas'             => 0.00,
            'gravadas_locales'       => 0.00, // Con IVA incluido (normativa MH CF)
            'exportaciones_ca'       => 0.00,
            'exportaciones_fuera_ca' => 0.00,
            'exportaciones_total'    => 0.00,
            'total_ventas'           => 0.00,
        ];

        $correlativo = 0;

        foreach ($docs as $d) {
            $invalidado = (bool) $d['invalidado'];
            if ($invalidado) {
                $totales['cantidad_anulados']++;
                if (!$incluirAnulados) {
                    continue;
                }
            } else {
                $totales['cantidad_validos']++;
                if ($d['tipo_dte'] === '11') {
                    $totales['cantidad_fex']++;
                } else {
                    $totales['cantidad_fe']++;
                }
            }

            $correlativo++;
            $esExportacion = ($d['tipo_dte'] === '11');

            if ($invalidado) {
                $exentas = 0.00;
                $noSujetas = 0.00;
                $gravadasLocales = 0.00;
                $expCa = 0.00;
                $expFueraCa = 0.00;
                $expTotal = 0.00;
                $totalVenta = 0.00;
            } elseif ($esExportacion) {
                // En Factura de Exportación (11), todo el monto exportado va en columnas de Exportación (tasa 0%)
                $montoExp = round($d['raw_gravado'] + $d['raw_exento'] + $d['raw_no_sujeto'], 2);
                if ($montoExp <= 0.0 && $d['raw_total_pagar'] > 0) {
                    $montoExp = round($d['raw_total_pagar'], 2);
                }
                $exentas = 0.00;
                $noSujetas = 0.00;
                $gravadasLocales = 0.00;
                $expCa = $d['es_centroamerica'] ? $montoExp : 0.00;
                $expFueraCa = $d['es_centroamerica'] ? 0.00 : $montoExp;
                $expTotal = $montoExp;
                $totalVenta = $montoExp;
            } else {
                // Factura Electrónica (01): ventas gravadas locales con IVA incluido
                $exentas = round($d['raw_exento'], 2);
                $noSujetas = round($d['raw_no_sujeto'], 2);
                $gravadasLocales = round($d['raw_gravado'], 2);
                $expCa = 0.00;
                $expFueraCa = 0.00;
                $expTotal = 0.00;
                $totalVenta = round($exentas + $noSujetas + $gravadasLocales, 2);
            }

            $filaDetalle = [
                'correlativo'            => $correlativo,
                'fecha'                  => $d['fecha'],
                'fecha_larga'            => $d['fecha_larga'],
                'tipo_dte'               => $d['tipo_dte'],
                'tipo_dte_corto'         => $d['tipo_dte_corto'],
                'numero_control'         => $d['numero_control'],
                'codigo_generacion'      => $d['codigo_generacion'],
                'sello_recibido'         => $d['sello_recibido'],
                'invalidado'             => $invalidado,
                'cliente_nombre'         => $invalidado ? 'ANULADO' : $d['cliente_nombre'],
                'cliente_pais'           => $d['cliente_pais'],
                'exentas'                => $exentas,
                'no_sujetas'             => $noSujetas,
                'gravadas_locales'       => $gravadasLocales,
                'exportaciones_ca'       => $expCa,
                'exportaciones_fuera_ca' => $expFueraCa,
                'exportaciones_total'    => $expTotal,
                'total_ventas'           => $totalVenta,
            ];
            $detalle[] = $filaDetalle;

            // Agrupar visualmente por Fecha + Tipo DTE
            $key = $d['fecha'] . '|' . $d['tipo_dte'];
            if (!isset($gruposVisual[$key])) {
                $gruposVisual[$key] = [
                    'fecha'                  => $d['fecha'],
                    'fecha_larga'            => $d['fecha_larga'],
                    'tipo_dte'               => $d['tipo_dte'],
                    'tipo_dte_corto'         => $d['tipo_dte_corto'],
                    'del_numero_control'     => $d['numero_control'],
                    'al_numero_control'      => $d['numero_control'],
                    'del_codigo_generacion'  => $d['codigo_generacion'],
                    'al_codigo_generacion'   => $d['codigo_generacion'],
                    'cantidad_docs'          => 0,
                    'cantidad_anulados'      => 0,
                    'exentas'                => 0.00,
                    'no_sujetas'             => 0.00,
                    'gravadas_locales'       => 0.00,
                    'exportaciones_ca'       => 0.00,
                    'exportaciones_fuera_ca' => 0.00,
                    'exportaciones_total'    => 0.00,
                    'total_ventas'           => 0.00,
                ];
            }

            $gruposVisual[$key]['al_numero_control'] = $d['numero_control'];
            $gruposVisual[$key]['al_codigo_generacion'] = $d['codigo_generacion'];
            $gruposVisual[$key]['cantidad_docs']++;
            if ($invalidado) {
                $gruposVisual[$key]['cantidad_anulados']++;
            }
            $gruposVisual[$key]['exentas'] += $exentas;
            $gruposVisual[$key]['no_sujetas'] += $noSujetas;
            $gruposVisual[$key]['gravadas_locales'] += $gravadasLocales;
            $gruposVisual[$key]['exportaciones_ca'] += $expCa;
            $gruposVisual[$key]['exportaciones_fuera_ca'] += $expFueraCa;
            $gruposVisual[$key]['exportaciones_total'] += $expTotal;
            $gruposVisual[$key]['total_ventas'] += $totalVenta;

            // Agrupación limpia solo con DTE válidos para Anexo 2 CSV F07
            if (!$invalidado) {
                if (!isset($gruposCsv[$key])) {
                    $gruposCsv[$key] = [
                        'fecha'                  => $d['fecha'],
                        'fecha_larga'            => $d['fecha_larga'],
                        'tipo_dte'               => $d['tipo_dte'],
                        'del_codigo_generacion'  => $d['codigo_generacion'],
                        'al_codigo_generacion'   => $d['codigo_generacion'],
                        'exentas'                => 0.00,
                        'no_sujetas'             => 0.00,
                        'gravadas_locales'       => 0.00,
                        'exportaciones_ca'       => 0.00,
                        'exportaciones_fuera_ca' => 0.00,
                        'exportaciones_total'    => 0.00,
                        'total_ventas'           => 0.00,
                    ];
                }
                $gruposCsv[$key]['al_codigo_generacion'] = $d['codigo_generacion'];
                $gruposCsv[$key]['exentas'] += $exentas;
                $gruposCsv[$key]['no_sujetas'] += $noSujetas;
                $gruposCsv[$key]['gravadas_locales'] += $gravadasLocales;
                $gruposCsv[$key]['exportaciones_ca'] += $expCa;
                $gruposCsv[$key]['exportaciones_fuera_ca'] += $expFueraCa;
                $gruposCsv[$key]['exportaciones_total'] += $expTotal;
                $gruposCsv[$key]['total_ventas'] += $totalVenta;
            }

            $totales['exentas'] += $exentas;
            $totales['no_sujetas'] += $noSujetas;
            $totales['gravadas_locales'] += $gravadasLocales;
            $totales['exportaciones_ca'] += $expCa;
            $totales['exportaciones_fuera_ca'] += $expFueraCa;
            $totales['exportaciones_total'] += $expTotal;
            $totales['total_ventas'] += $totalVenta;
        }

        $camposRedondeo = ['exentas', 'no_sujetas', 'gravadas_locales', 'exportaciones_ca', 'exportaciones_fuera_ca', 'exportaciones_total', 'total_ventas'];

        $agrupadoDia = array_values($gruposVisual);
        foreach ($agrupadoDia as &$g) {
            foreach ($camposRedondeo as $c) {
                $g[$c] = round($g[$c], 2);
            }
        }
        unset($g);

        $agrupadoCsv = array_values($gruposCsv);
        foreach ($agrupadoCsv as &$g) {
            foreach ($camposRedondeo as $c) {
                $g[$c] = round($g[$c], 2);
            }
        }
        unset($g);

        $totales['cantidad_docs'] = count($detalle);
        foreach ($camposRedondeo as $c) {
            $totales[$c] = round($totales[$c], 2);
        }

        // Cálculo legal obligatorio al pie del Libro de Consumidor Final (Art. 83 RACT / F07)
        $gravadasConIva = $totales['gravadas_locales'];
        $gravadasNetas = round($gravadasConIva / 1.13, 2);
        $debitoFiscal = round($gravadasConIva - $gravadasNetas, 2);

        $resumenLegal = [
            'gravadas_con_iva'       => $gravadasConIva,
            'gravadas_netas'         => $gravadasNetas,
            'debito_fiscal'          => $debitoFiscal,
            'exentas'                => $totales['exentas'],
            'no_sujetas'             => $totales['no_sujetas'],
            'exportaciones_ca'       => $totales['exportaciones_ca'],
            'exportaciones_fuera_ca' => $totales['exportaciones_fuera_ca'],
            'exportaciones_total'    => $totales['exportaciones_total'],
            'total_general'          => $totales['total_ventas'],
        ];

        return [
            'agrupado_dia'  => $agrupadoDia,
            'agrupado_csv'  => $agrupadoCsv,
            'detalle_docs'  => $detalle,
            'totales'       => $totales,
            'resumen_legal' => $resumenLegal,
        ];
    }

    /**
     * Consolida ambos libros en un cuadro resumen listo para llenar el Formulario F07.
     */
    protected function construirResumenF07(array $contribuyentes, array $consumidorFinal): array
    {
        $tc = $contribuyentes['totales'];
        $cf = $consumidorFinal['resumen_legal'];
        $tcf = $consumidorFinal['totales'];

        $totalExentas = round($tc['exentas'] + $cf['exentas'], 2);
        $totalNoSujetas = round($tc['no_sujetas'] + $cf['no_sujetas'], 2);
        $totalExportaciones = round($cf['exportaciones_total'], 2);
        $totalGravadasNetas = round($tc['gravadas'] + $cf['gravadas_netas'], 2);
        $totalDebitoFiscal = round($tc['debito_fiscal'] + $cf['debito_fiscal'], 2);
        $totalIvaPercibido = round($tc['iva_percibido'], 2);
        $totalIvaRetenido = round($tc['iva_retenido'], 2);
        $totalGeneralVentas = round($tc['total_ventas'] + $cf['total_general'], 2);

        return [
            'exentas'                => $totalExentas,
            'no_sujetas'             => $totalNoSujetas,
            'exportaciones_ca'       => $cf['exportaciones_ca'],
            'exportaciones_fuera_ca' => $cf['exportaciones_fuera_ca'],
            'exportaciones_total'    => $totalExportaciones,
            'gravadas_contrib_netas' => $tc['gravadas'],
            'gravadas_cf_con_iva'    => $cf['gravadas_con_iva'],
            'gravadas_cf_netas'      => $cf['gravadas_netas'],
            'gravadas_totales_netas' => $totalGravadasNetas,
            'debito_contrib'         => $tc['debito_fiscal'],
            'debito_cf'              => $cf['debito_fiscal'],
            'debito_fiscal_total'    => $totalDebitoFiscal,
            'iva_percibido'          => $totalIvaPercibido,
            'iva_retenido'           => $totalIvaRetenido,
            'total_general_ventas'   => $totalGeneralVentas,
            'docs_validos_total'     => $tc['cantidad_validos'] + $tcf['cantidad_validos'],
            'docs_anulados_total'    => $tc['cantidad_anulados'] + $tcf['cantidad_anulados'],
        ];
    }

    protected function determinarTipoOperacionRenta(float $gravada, float $exenta, float $noSujeta, float $exportacion): string
    {
        $tieneGravada = ($gravada > 0 || $exportacion > 0);
        $tieneExentaONoSujeta = ($exenta > 0 || $noSujeta > 0);

        if ($tieneGravada && $tieneExentaONoSujeta) {
            return '4'; // Mixta
        }
        if ($tieneGravada) {
            return '1'; // Gravada
        }
        if ($tieneExentaONoSujeta) {
            return '2'; // No gravada o exenta
        }

        return '1';
    }

    protected function esPaisCentroamericano(string $pais): bool
    {
        if ($pais === '') {
            return false;
        }
        foreach (self::PAISES_CENTROAMERICA as $ca) {
            if ($pais === $ca || str_contains($pais, $ca)) {
                return true;
            }
        }
        return false;
    }

    protected function etiquetaTipoDte(string $tipoDte): string
    {
        return match ($tipoDte) {
            '01' => 'FE',
            '03' => 'CCF',
            '05' => 'NC',
            '06' => 'ND',
            '11' => 'FEX',
            default => $tipoDte,
        };
    }

    protected function limpiarTexto(?string $valor): string
    {
        return $this->sanitizarTextoUtf8($valor);
    }

    /**
     * Limpia y repara problemas de codificación Latin-1 / Windows-1252 o caracteres U+FFFD ()
     * heredados en nombres de clientes (frecuentemente la letra Ñ), evitando símbolos rotos
     * en pantalla, PDF, Excel y CSV de Hacienda.
     */
    protected function sanitizarTextoUtf8(?string $valor): string
    {
        $texto = trim((string) ($valor ?? ''));
        if ($texto === '') {
            return '';
        }

        // 1. Si trae bytes Windows-1252 / ISO-8859-1 sin convertir a UTF-8, convertir correctamente
        if (!mb_check_encoding($texto, 'UTF-8')) {
            $texto = mb_convert_encoding($texto, 'UTF-8', 'Windows-1252');
        }

        // 2. Si el origen ya guardó el carácter de reemplazo U+FFFD (), reparar palabras comunes y la Ñ
        if (str_contains($texto, "\xEF\xBF\xBD")) {
            $reemplazos = [
                "CONSTRUCCI\xEF\xBF\xBDN"  => 'CONSTRUCCIÓN',
                "ADMINISTRACI\xEF\xBF\xBDN" => 'ADMINISTRACIÓN',
                "DISTRIBUCI\xEF\xBF\xBDN"   => 'DISTRIBUCIÓN',
                "IMPORTACI\xEF\xBF\xBDN"    => 'IMPORTACIÓN',
                "EXPORTACI\xEF\xBF\xBDN"    => 'EXPORTACIÓN',
                "FABRICACI\xEF\xBF\xBDN"    => 'FABRICACIÓN',
                "REPARACI\xEF\xBF\xBDN"     => 'REPARACIÓN',
                "INSTALACI\xEF\xBF\xBDN"    => 'INSTALACIÓN',
                "CORPORACI\xEF\xBF\xBDN"    => 'CORPORACIÓN',
                "ASOCIACI\xEF\xBF\xBDN"     => 'ASOCIACIÓN',
                "PRODUCCI\xEF\xBF\xBDN"     => 'PRODUCCIÓN',
                "FUNDICI\xEF\xBF\xBDN"      => 'FUNDICIÓN',
                "SOLUCI\xEF\xBF\xBDN"       => 'SOLUCIÓN',
                "INGENIER\xEF\xBF\xBDA"     => 'INGENIERÍA',
                "FERRETER\xEF\xBF\xBDA"     => 'FERRETERÍA',
                "CARPINTER\xEF\xBF\xBDA"    => 'CARPINTERÍA',
                "CERRAJER\xEF\xBF\xBDA"     => 'CERRAJERÍA',
                "MEC\xEF\xBF\xBDNICA"       => 'MECÁNICA',
                "HIDR\xEF\xBF\xBDULICA"     => 'HIDRÁULICA',
                "EL\xEF\xBF\xBDCTRICA"      => 'ELÉCTRICA',
                "T\xEF\xBF\xBDCNICA"        => 'TÉCNICA',
                "MET\xEF\xBF\xBDLICA"       => 'METÁLICA',
                "MART\xEF\xBF\xBDNEZ"       => 'MARTÍNEZ',
                "RAM\xEF\xBF\xBDREZ"        => 'RAMÍREZ',
                "GONZ\xEF\xBF\xBDLEZ"       => 'GONZÁLEZ',
                "HERN\xEF\xBF\xBDNDEZ"      => 'HERNÁNDEZ',
                "P\xEF\xBF\xBDREZ"          => 'PÉREZ',
                "L\xEF\xBF\xBDPEZ"          => 'LÓPEZ',
                "G\xEF\xBF\xBDMEZ"          => 'GÓMEZ',
                "S\xEF\xBF\xBDNCHEZ"        => 'SÁNCHEZ',
                "GARC\xEF\xBF\xBDA"         => 'GARCÍA',
                "RODR\xEF\xBF\xBDGUEZ"      => 'RODRÍGUEZ',
                "V\xEF\xBF\xBDSQUEZ"        => 'VÁSQUEZ',
                "JIM\xEF\xBF\xBDNEZ"        => 'JIMÉNEZ',
                "M\xEF\xBF\xBDNDEZ"         => 'MÉNDEZ',
                "BEN\xEF\xBF\xBDTEZ"        => 'BENÍTEZ',
            ];
            $texto = str_ireplace(array_keys($reemplazos), array_values($reemplazos), $texto);

            // Cualquier  rodeado de letras en nombres salvadoreños (SALVADOREAS, SALVADOREOS, COMPAIA, PEA, etc.) corresponde a Ñ
            $texto = preg_replace('/(?<=\p{L})\x{FFFD}(?=\p{L})/u', 'Ñ', $texto) ?? $texto;
            // Eliminar cualquier  suelto restante
            $texto = str_replace("\xEF\xBF\xBD", '', $texto);
        }

        // Quitar caracteres de control invisibles que rompen XML/Excel/CSV
        $texto = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $texto) ?? $texto;

        return trim(preg_replace('/\s+/u', ' ', $texto) ?? $texto);
    }

    protected function soloAlfanumerico(?string $valor): string
    {
        return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) ($valor ?? '')));
    }

    protected function limpiarCsv(?string $valor): string
    {
        $limpio = $this->sanitizarTextoUtf8($valor);
        // Normalizar a ASCII limpio para evitar rechazos o caracteres corruptos en el cargador CSV F07 de Hacienda
        $limpio = strtr($limpio, [
            'Á' => 'A', 'É' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ú' => 'U', 'Ü' => 'U', 'Ñ' => 'N',
            'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n',
        ]);
        $limpio = str_replace([';', "\r", "\n"], ' ', $limpio);
        return trim(preg_replace('/\s+/', ' ', $limpio) ?? $limpio);
    }

    protected function fmtCsv(float $monto): string
    {
        return number_format(round($monto, 2), 2, '.', '');
    }
}
