<?php

namespace App\Services\Governance;

use App\DTOs\Governance\GovernanceSettingsData;

class GovernanceRulesService
{
    public function __construct(
        private readonly PolicyCenterService $policyCenterService,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function defaults(): array
    {
        return array_merge(
            $this->policyCenterService->group('governance'),
            $this->policyCenterService->group('shadow'),
            $this->policyCenterService->group('workflow'),
            $this->policyCenterService->group('monitoring'),
            $this->policyCenterService->group('housekeeping'),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        return $this->defaults();
    }

    /**
     * @return array<string, mixed>
     */
    public function update(GovernanceSettingsData $data): array
    {
        $updates = collect($data->settings)->map(fn ($value, $key) => [
            'policy_group' => 'governance',
            'policy_key' => $key,
            'policy_value' => $value,
        ])->values()->all();

        $this->policyCenterService->update(new \App\DTOs\Governance\UpdatePolicyRuleData($updates));

        return $this->all();
    }
}
