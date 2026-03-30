<?php

namespace App\Services\Training;

use Illuminate\Support\Facades\Http;

class QuantTrainingClient
{
    /**
     * @param  array<string, mixed>  $envelope
     * @return array<string, mixed>
     */
    public function run(array $envelope): array
    {
        $response = Http::baseUrl(config('services.quant.base_url'))
            ->timeout(config('services.quant.timeout', 60))
            ->acceptJson()
            ->post('/api/v1/training/run', $envelope);

        return [
            'successful' => $response->successful(),
            'status' => $response->status(),
            'body' => $response->json(),
        ];
    }

    /**
     * @param  array<string, mixed>  $envelope
     * @return array<string, mixed>
     */
    public function runMultimodel(array $envelope): array
    {
        $response = Http::baseUrl(config('services.quant.base_url'))
            ->timeout(config('services.quant.timeout', 120))
            ->acceptJson()
            ->post('/api/v1/training/run-multimodel', $envelope);

        return [
            'successful' => $response->successful(),
            'status' => $response->status(),
            'body' => $response->json(),
        ];
    }

    /**
     * @param  array<string, mixed>  $envelope
     * @return array<string, mixed>
     */
    public function compareRuns(array $envelope): array
    {
        $response = Http::baseUrl(config('services.quant.base_url'))
            ->timeout(config('services.quant.timeout', 60))
            ->acceptJson()
            ->post('/api/v1/training/compare-runs', $envelope);

        return [
            'successful' => $response->successful(),
            'status' => $response->status(),
            'body' => $response->json(),
        ];
    }

    /**
     * @param  array<string, mixed>  $envelope
     * @return array<string, mixed>
     */
    public function calibrateModel(array $envelope): array
    {
        $response = Http::baseUrl(config('services.quant.base_url'))
            ->timeout(config('services.quant.timeout', 60))
            ->acceptJson()
            ->post('/api/v1/training/calibrate-model', $envelope);

        return [
            'successful' => $response->successful(),
            'status' => $response->status(),
            'body' => $response->json(),
        ];
    }
}
