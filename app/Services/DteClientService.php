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
        $this->baseUrl = config('services.dte.url', env('DTE_API_URL', 'http://127.0.0.1:8000/api/v1'));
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
