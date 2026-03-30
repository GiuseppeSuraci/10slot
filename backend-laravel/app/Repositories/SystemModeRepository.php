<?php

namespace App\Repositories;

use App\Models\SystemMode;
use Illuminate\Support\Collection;

class SystemModeRepository
{
    public function active(): ?SystemMode
    {
        return SystemMode::query()->where('is_active', true)->first();
    }

    public function all(): Collection
    {
        return SystemMode::query()->orderByDesc('is_active')->orderBy('mode_name')->get();
    }

    public function upsert(string $modeName, array $attributes): SystemMode
    {
        return SystemMode::query()->updateOrCreate(['mode_name' => $modeName], $attributes);
    }
}
