<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;
use Throwable;

class QuantServiceClient
{
    /**
     * @return array<string, mixed>
     */
    public function health(): array
    {
        try {
            $response = Http::baseUrl(config('services.quant.base_url'))
                ->timeout(config('services.quant.timeout'))
                ->get('/health');

            return [
                'status' => $response->successful() ? 'ok' : 'error',
                'http_status' => $response->status(),
                'body' => $response->json(),
            ];
        } catch (Throwable $throwable) {
            return ['status' => 'error', 'message' => $throwable->getMessage()];
        }
    }

    /**
     * @param  array<string, mixed>  $envelope
     * @return array<string, mixed>
     */
    public function validateIngestPayload(array $envelope): array
    {
        $response = Http::baseUrl(config('services.quant.base_url'))
            ->timeout(config('services.quant.timeout'))
            ->acceptJson()
            ->post('/contracts/v1/validate-ingest-payload', $envelope);

        return [
            'successful' => $response->successful(),
            'status' => $response->status(),
            'body' => $response->json(),
        ];
    }
}
