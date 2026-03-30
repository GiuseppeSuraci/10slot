<?php

namespace App\Repositories;

use App\Models\Benchmark;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class BenchmarkRepository
{
    public function paginate(int $perPage = 20): LengthAwarePaginator
    {
        return Benchmark::query()->latest()->paginate($perPage);
    }

    /**
     * @return Collection<int, Benchmark>
     */
    public function activeDefaults(): Collection
    {
        return Benchmark::query()
            ->where('status', 'active')
            ->where('is_default', true)
            ->orderBy('id')
            ->get();
    }
}
