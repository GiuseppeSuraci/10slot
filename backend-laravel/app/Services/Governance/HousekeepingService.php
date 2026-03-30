<?php

namespace App\Services\Governance;

use App\DTOs\Governance\HousekeepingRequestData;
use App\Enums\AutoActionType;
use App\Enums\HousekeepingRunStatus;
use App\Repositories\HousekeepingRunRepository;
use App\Services\AuditLogService;
use Illuminate\Support\Str;

class HousekeepingService
{
    public function __construct(
        private readonly HousekeepingRunRepository $housekeepingRunRepository,
        private readonly PolicyCenterService $policyCenterService,
        private readonly AutoActionService $autoActionService,
        private readonly AuditLogService $auditLogService,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function run(HousekeepingRequestData $data, ?\App\Models\OrchestrationRun $orchestrationRun = null): array
    {
        $policies = $this->policyCenterService->group('housekeeping');

        $run = $this->housekeepingRunRepository->create([
            'id' => (string) Str::uuid(),
            'run_type' => $data->runType,
            'status' => HousekeepingRunStatus::Running->value,
            'started_at' => now(),
        ]);

        $summary = [
            'deleted_orchestration_runs' => \App\Models\OrchestrationRun::query()
                ->where('created_at', '<', now()->subDays((int) ($policies['retention_days_orchestration_logs'] ?? 30)))
                ->delete(),
            'deleted_monitor_events' => \App\Models\ActiveMonitorEvent::query()
                ->where('created_at', '<', now()->subDays((int) ($policies['retention_days_monitor_events'] ?? 30)))
                ->delete(),
            'deleted_noncritical_reports' => \App\Models\RunReport::query()
                ->where('report_kind', '!=', 'technical_summary')
                ->where('created_at', '<', now()->subDays((int) ($policies['retention_days_run_reports_noncritical'] ?? 30)))
                ->delete(),
        ];

        $run->forceFill([
            'status' => HousekeepingRunStatus::Completed->value,
            'finished_at' => now(),
            'summary_json' => $summary,
        ])->save();

        $this->autoActionService->completed(
            AutoActionType::Housekeeping->value,
            'Housekeeping completed.',
            orchestrationRun: $orchestrationRun,
            context: $summary,
        );

        $this->auditLogService->log(
            action: 'housekeeping.completed',
            entityType: 'housekeeping_run',
            entityId: $run->id,
            after: $run->toArray(),
        );

        return [
            'housekeeping_run' => $run->fresh(),
            'summary' => $summary,
        ];
    }
}
