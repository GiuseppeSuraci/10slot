<?php

namespace App\Repositories;

use App\Models\ScheduledJobRegistry;
use Illuminate\Support\Collection;

class ScheduledJobRegistryRepository
{
    public function upsert(string $jobKey, array $attributes): ScheduledJobRegistry
    {
        return ScheduledJobRegistry::query()->updateOrCreate(
            ['job_key' => $jobKey],
            $attributes,
        );
    }

    public function all(): Collection
    {
        return ScheduledJobRegistry::query()->orderBy('title')->get();
    }

    public function enabled(): Collection
    {
        return ScheduledJobRegistry::query()->where('is_enabled', true)->orderBy('title')->get();
    }

    public function findByKeyOrFail(string $jobKey): ScheduledJobRegistry
    {
        return ScheduledJobRegistry::query()->where('job_key', $jobKey)->firstOrFail();
    }
}
