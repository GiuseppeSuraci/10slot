<?php

namespace Database\Seeders;

use App\Services\Training\BenchmarkService;
use Illuminate\Database\Seeder;

class BenchmarkSeeder extends Seeder
{
    public function run(BenchmarkService $benchmarkService): void
    {
        $benchmarkService->seedDefaults();
    }
}
