<?php

namespace App\Services\Features;

use Illuminate\Support\Facades\Http;

class QuantFeatureClient
{
    /**
     * @param  array<string, mixed>  $envelope
     * @return array<string, mixed>
     */
    public function build(array $envelope): array
    {
        $response = Http::baseUrl(config('services.quant.base_url'))
            ->timeout(config('services.quant.timeout', 30))
            ->acceptJson()
            ->post('/api/v1/features/build', $envelope);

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
    public function buildAdvanced(array $envelope): array
    {
        $response = Http::baseUrl(config('services.quant.base_url'))
            ->timeout(config('services.quant.timeout', 30))
            ->acceptJson()
            ->post('/api/v1/features/build-advanced', $envelope);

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
    public function validateNoLeakage(array $envelope): array
    {
        $response = Http::baseUrl(config('services.quant.base_url'))
            ->timeout(config('services.quant.timeout', 30))
            ->acceptJson()
            ->post('/api/v1/features/validate-no-leakage', $envelope);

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
    public function analyzeUsefulness(array $envelope): array
    {
        $response = Http::baseUrl(config('services.quant.base_url'))
            ->timeout(config('services.quant.timeout', 30))
            ->acceptJson()
            ->post('/api/v1/features/analyze-usefulness', $envelope);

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
    public function compareFeatureSets(array $envelope): array
    {
        $response = Http::baseUrl(config('services.quant.base_url'))
            ->timeout(config('services.quant.timeout', 30))
            ->acceptJson()
            ->post('/api/v1/features/compare-feature-sets', $envelope);

        return [
            'successful' => $response->successful(),
            'status' => $response->status(),
            'body' => $response->json(),
        ];
    }
}
