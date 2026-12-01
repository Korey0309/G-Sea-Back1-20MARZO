<?php

namespace App\Services\BalamCore;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class BalamCoreService
{
    public function getPolizas(): array
    {
        $baseUrl = rtrim(
            (string) config('services.balamcore.base_url'),
            '/'
        );

        $apiKey = config('services.balamcore.api_key');

        if (empty($baseUrl) || empty($apiKey)) {
            throw new RuntimeException(
                'BalamCore no está configurado correctamente.'
            );
        }

        $response = Http::connectTimeout(15)
            ->timeout(config('services.balamcore.timeout', 60))
            ->withHeaders([
                'Accept' => 'application/json',
                'X-API-Key' => $apiKey,
            ])
            ->get($baseUrl . '/api/v1/listados/polizas');

        if (!$response->successful()) {
            throw new RuntimeException(
                'BalamCore respondió HTTP ' . $response->status()
            );
        }

        $data = $response->json('data');

        if (!is_array($data) || !array_is_list($data)) {
            throw new RuntimeException(
                'BalamCore devolvió una respuesta inválida.'
            );
        }

        return $data;
    }
}
