<?php

namespace App\Services\Backtest;

use Illuminate\Support\Facades\Http;

class QuantBacktestClient
{
    /**
     * @param  array<string, mixed>  $envelope
     * @return array<string, mixed>
     */
    public function run(array $envelope): array
    {
        $response = Http::baseUrl(config('services.quant.base_url'))
            ->timeout(config('services.quant.timeout', 120))
            ->acceptJson()
            ->post('/api/v1/backtest/run', $envelope);

        return [
            'successful' => $response->successful(),
            'status' => $response->status(),
            'body' => $response->json(),
        ];
    }
}
