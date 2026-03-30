<?php

namespace App\Repositories;

use App\Models\PolicyRule;
use Illuminate\Support\Collection;

class PolicyRuleRepository
{
    public function grouped(): Collection
    {
        return PolicyRule::query()
            ->where('is_active', true)
            ->orderBy('policy_group')
            ->orderBy('policy_key')
            ->get()
            ->groupBy('policy_group');
    }

    public function byGroup(string $group): Collection
    {
        return PolicyRule::query()
            ->where('policy_group', $group)
            ->where('is_active', true)
            ->orderBy('policy_key')
            ->get();
    }

    public function find(string $group, string $key): ?PolicyRule
    {
        return PolicyRule::query()
            ->where('policy_group', $group)
            ->where('policy_key', $key)
            ->first();
    }

    public function upsert(string $group, string $key, array $attributes): PolicyRule
    {
        return PolicyRule::query()->updateOrCreate(
            ['policy_group' => $group, 'policy_key' => $key],
            $attributes
        );
    }
}
