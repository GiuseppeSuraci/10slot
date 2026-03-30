<?php

namespace App\Http\Controllers\Api;

use App\Models\Draw;
use App\Support\QuantServiceClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Throwable;

class HealthController extends Controller
{
    public function __construct(private readonly QuantServiceClient $quantServiceClient)
    {
    }

    public function index(): JsonResponse
    {
        return response()->json([
            'status' => 'ok',
            'service' => 'laravel-orchestrator',
            'timestamp' => now()->toIso8601String(),
            'draws_count' => Draw::query()->count(),
        ]);
    }

    public function dependencies(): JsonResponse
    {
        return response()->json([
            'status' => 'ok',
            'dependencies' => [
                'database' => $this->checkDatabase(),
                'redis' => $this->checkRedis(),
                'quant_service' => $this->quantServiceClient->health(),
            ],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function checkDatabase(): array
    {
        try {
            DB::select('select 1');

            return ['status' => 'ok'];
        } catch (Throwable $throwable) {
            return ['status' => 'error', 'message' => $throwable->getMessage()];
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function checkRedis(): array
    {
        try {
            Cache::store()->put('health:ping', 'pong', 10);
            $pong = Redis::connection()->ping();

            return ['status' => in_array((string) $pong, ['1', 'PONG'], true) ? 'ok' : 'degraded'];
        } catch (Throwable $throwable) {
            return ['status' => 'error', 'message' => $throwable->getMessage()];
        }
    }
}
