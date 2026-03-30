<?php

namespace App\Services\Training;

use App\Enums\BenchmarkStatus;
use App\Models\Benchmark;
use App\Services\AuditLogService;

class BenchmarkService
{
    public function __construct(private readonly AuditLogService $auditLogService)
    {
    }

    /**
     * @return array<int, Benchmark>
     */
    public function seedDefaults(): array
    {
        $definitions = [
            [
                'code' => 'random_baseline',
                'name' => 'Random Baseline',
                'benchmark_type' => 'random',
                'description' => 'Seeded random score baseline for per-number ranking.',
                'params' => ['seed' => 42],
            ],
            [
                'code' => 'frequency_baseline',
                'name' => 'Frequency Baseline',
                'benchmark_type' => 'frequency',
                'description' => 'Weighted sum of frequency_last_12, frequency_last_24 and frequency_last_72.',
                'params' => ['weights' => ['frequency_last_12' => 0.5, 'frequency_last_24' => 0.3, 'frequency_last_72' => 0.2]],
            ],
            [
                'code' => 'delay_baseline',
                'name' => 'Delay Baseline',
                'benchmark_type' => 'delay',
                'description' => 'Inverse delay score: lower current_delay means higher score because recent recurrence is favored.',
                'params' => ['formula' => '1 / (1 + current_delay)'],
            ],
        ];

        $benchmarks = [];
        foreach ($definitions as $definition) {
            $benchmark = Benchmark::query()->updateOrCreate(
                ['code' => $definition['code']],
                $definition + [
                    'status' => BenchmarkStatus::Active->value,
                    'is_default' => true,
                ],
            );

            $this->auditLogService->log(
                action: 'benchmark.seeded',
                entityType: 'benchmark',
                entityId: (string) $benchmark->id,
                after: $benchmark->toArray(),
            );

            $benchmarks[] = $benchmark;
        }

        return $benchmarks;
    }
}
