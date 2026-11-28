<?php

namespace App\Services;

use GuzzleHttp\Client;
use Illuminate\Support\Facades\Log;

class DteClientService
{
    protected Client $http;
    protected string $baseUrl;
    protected string $apiKey;

    public function __construct()
    {
        // En local apunta al proyecto factura_electronica, en producción al dominio de tu VPS
        $this->baseUrl = config('services.dte.url', env('DTE_API_URL', 'http://localhost/factura_electronica/public/api/v1'));
        $this->apiKey = config('services.dte.key', env('DTE_API_KEY', 'aceros_api_key_secret_2026'));

        $this->http = new Client([
            'base_uri' => rtrim($this->baseUrl, '/') . '/',
            'timeout' => 12.0,
            'headers' => [
                'X-API-KEY' => $this->apiKey,
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
            ],
            'verify' => false,
        ]);
    }

    /**
     * Registra y agrupa automáticamente una Orden de Despacho recién finalizada/convertida
     * dentro de las tablas facturas_dte y facturas_dte_detalles del módulo de Facturación Electrónica.
     */
    public function sincronizarOrdenDespacho(int $idOrdenDespacho): array
    {
        try {
            $response = $this->http->post('facturas-dte/sincronizar-orden', [
                'json' => [
                    'id_orden_despacho' => $idOrdenDespacho,
                ],
            ]);

            return json_decode($response->getBody()->getContents(), true) ?? ['success' => false];
        } catch (\Throwable $e) {
            Log::warning("DteClientService: No se pudo sincronizar automáticamente la orden {$idOrdenDespacho} hacia facturas_dte: " . $e->getMessage());
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Emite una Factura Electrónica (Consumidor Final - Tipo 01)
     */
    public function emitirFactura(array $cliente, array $items, int $correlativo, string $formaPago = '01'): array
    {
        return $this->enviar([
            'tipo_dte' => '01',
            'correlativo' => $correlativo,
            'cliente' => $cliente,
            'items' => $items,
            'forma_pago' => $formaPago,
            'condicion_operacion' => 1,
        ]);
    }

    /**
     * Emite un Comprobante de Crédito Fiscal (B2B - Tipo 03)
     */
    public function emitirCreditoFiscal(array $clienteEmpresa, array $items, int $correlativo, string $formaPago = '01'): array
    {
        return $this->enviar([
            'tipo_dte' => '03',
            'correlativo' => $correlativo,
            'cliente' => $clienteEmpresa,
            'items' => $items,
            'forma_pago' => $formaPago,
            'condicion_operacion' => 1,
        ]);
    }

    /**
     * Consulta el estado de un DTE ante Hacienda por su UUID
     */
    public function consultarEstado(string $codigoGeneracion): array
    {
        try {
            $response = $this->http->get("dte/{$codigoGeneracion}/estado");
            return json_decode($response->getBody()->getContents(), true);
        } catch (\Exception $e) {
            Log::error("DteClientService: Error al consultar estado del DTE {$codigoGeneracion}: " . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Obtiene los DTE de ventas emitidos en un rango de fechas desde factura_electronica
     */
    public function obtenerVentasDiarias(array $filtros): array
    {
        try {
            $query = array_filter($filtros, fn($v) => $v !== null && $v !== '');
            $response = $this->http->get('reportes/ventas-diarias', [
                'query' => $query,
            ]);

            $decoded = json_decode($response->getBody()->getContents(), true);

            return is_array($decoded)
                ? $decoded
                : ['success' => false, 'message' => 'Respuesta inválida del servicio DTE.'];
        } catch (\Exception $e) {
            Log::error('DteClientService: Error al consultar ventas diarias DTE: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'No fue posible consultar los DTE desde el servicio de facturación electrónica: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Obtiene el listado de correlativos DTE por empresa y año.
     */
    public function obtenerCorrelativos(int $idEmpresa, int $anio): array
    {
        try {
            $response = $this->http->get('correlativos', [
                'query' => [
                    'id_empresa' => $idEmpresa,
                    'anio'       => $anio,
                ],
            ]);

            $decoded = json_decode($response->getBody()->getContents(), true);
            return is_array($decoded)
                ? $decoded
                : ['success' => false, 'message' => 'Respuesta inválida del servicio DTE.'];
        } catch (\Exception $e) {
            Log::error('DteClientService: Error al consultar correlativos DTE: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'No se pudo consultar los correlativos en el servicio DTE: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Crea o actualiza un correlativo DTE.
     */
    public function guardarCorrelativo(array $data): array
    {
        try {
            $response = $this->http->post('correlativos', [
                'json' => $data,
            ]);

            return json_decode($response->getBody()->getContents(), true)
                ?? ['success' => false, 'message' => 'Respuesta inválida del servicio DTE.'];
        } catch (\Exception $e) {
            Log::error('DteClientService: Error al guardar correlativo DTE: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'No se pudo guardar el correlativo: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Actualiza un correlativo DTE existente por ID.
     */
    public function actualizarCorrelativo(int $id, array $data): array
    {
        try {
            $response = $this->http->put("correlativos/{$id}", [
                'json' => $data,
            ]);

            return json_decode($response->getBody()->getContents(), true)
                ?? ['success' => false, 'message' => 'Respuesta inválida del servicio DTE.'];
        } catch (\Exception $e) {
            Log::error("DteClientService: Error al actualizar correlativo DTE #{$id}: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'No se pudo actualizar el correlativo: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Inicializa o reinicia a 0 (próximo = 1) todos los correlativos de un año para la empresa.
     */
    public function inicializarAnioCorrelativos(int $idEmpresa, int $anio, bool $reiniciar = false): array
    {
        try {
            $response = $this->http->post('correlativos/inicializar-anio', [
                'json' => [
                    'id_empresa' => $idEmpresa,
                    'anio'       => $anio,
                    'reiniciar'  => $reiniciar,
                ],
            ]);

            return json_decode($response->getBody()->getContents(), true)
                ?? ['success' => false, 'message' => 'Respuesta inválida del servicio DTE.'];
        } catch (\Exception $e) {
            Log::error('DteClientService: Error al inicializar año de correlativos DTE: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'No se pudo inicializar el año de correlativos: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Envía la petición al API central de Facturación Electrónica
     */
    protected function enviar(array $payload): array
    {
        try {
            $response = $this->http->post('dte/emitir', [
                'json' => $payload,
            ]);

            return json_decode($response->getBody()->getContents(), true);

        } catch (\Exception $e) {
            Log::error("DteClientService: Fallo en la emisión del DTE: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'No fue posible comunicar con el servicio de facturación electrónica: ' . $e->getMessage(),
            ];
        }
    }
}
