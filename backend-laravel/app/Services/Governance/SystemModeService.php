<?php

namespace App\Services\Governance;

use App\DTOs\Governance\UpdateSystemModeData;
use App\Enums\SystemModeType;
use App\Repositories\SystemModeRepository;
use App\Services\AuditLogService;
use Illuminate\Support\Str;

class SystemModeService
{
    public function __construct(
        private readonly SystemModeRepository $systemModeRepository,
        private readonly PolicyCenterService $policyCenterService,
        private readonly AuditLogService $auditLogService,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function current(): array
    {
        $this->ensureDefaults();
        $mode = $this->systemModeRepository->active();
        $workflow = $this->policyCenterService->group('workflow');

        return [
            'active_mode' => $mode?->mode_name ?? SystemModeType::Governed->value,
            'description' => $mode?->description,
            'flags' => [
                'auto_open_approval_request' => (bool) ($workflow['auto_open_approval_request'] ?? true),
                'auto_promote_when_ready' => (bool) ($workflow['auto_promote_when_ready'] ?? false),
                'require_approval_for_promotion' => (bool) ($workflow['require_approval_for_promotion'] ?? true),
            ],
        ];
    }

    public function isAuto(): bool
    {
        return $this->current()['active_mode'] === SystemModeType::Auto->value;
    }

    /**
     * @return array<string, mixed>
     */
    public function set(UpdateSystemModeData $data): array
    {
        $this->ensureDefaults();
        $before = $this->current();

        foreach ($this->systemModeRepository->all() as $mode) {
            $mode->forceFill(['is_active' => false])->save();
        }

        $description = $data->modeName === SystemModeType::Auto->value
            ? 'System can mark promotion readiness and auto-open approval requests under explicit policy.'
            : 'System never promotes directly and requires explicit final decision.';

        $this->systemModeRepository->upsert($data->modeName, [
            'id' => (string) Str::uuid(),
            'is_active' => true,
            'description' => $description,
        ]);

        $after = $this->current();
        $this->auditLogService->log(
            action: 'system_mode.updated',
            entityType: 'system_mode',
            entityId: $data->modeName,
            before: $before,
            after: $after,
        );

        return $after;
    }

    private function ensureDefaults(): void
    {
        $this->policyCenterService->all();
        $activeModeName = $this->systemModeRepository->active()?->mode_name;

        $this->systemModeRepository->upsert(SystemModeType::Governed->value, [
            'id' => (string) Str::uuid(),
            'is_active' => $activeModeName === null
                ? true
                : $activeModeName === SystemModeType::Governed->value,
            'description' => 'Human-governed mode with explicit promotion decisions.',
        ]);
        $this->systemModeRepository->upsert(SystemModeType::Auto->value, [
            'id' => (string) Str::uuid(),
            'is_active' => $activeModeName === SystemModeType::Auto->value,
            'description' => 'Automatic readiness and approval request creation under explicit policy.',
        ]);
    }
}
