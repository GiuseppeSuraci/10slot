<?php

namespace App\DTOs\Training;

class BenchmarkConfigData
{
    /**
     * @param  array<int, array<string, mixed>>  $benchmarks
     */
    public function __construct(public readonly array $benchmarks)
    {
    }
}
