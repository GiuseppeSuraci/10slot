<?php

namespace App\Services\Governance;

use App\Enums\OrchestrationRunStatus;
use App\Enums\OrchestrationStepStatus;
use App\Models\OrchestrationRun;
use App\Models\OrchestrationStep;
use App\Repositories\OrchestrationRunRepository;
use App\Repositories\OrchestrationStepRepository;
use Illuminate\Support\Str;

class OrchestrationLogService
{
    public function __construct(
        private readonly OrchestrationRunRepository $orchestrationRunRepository,
        private readonly OrchestrationStepRepository $orchestrationStepRepository,
    ) {
    }

    /**
     * @param array<string, mixed>|null $triggerContext
     */
    public function startRun(string $orchestrationType, string $triggeredBy, ?array $triggerContext = null): OrchestrationRun
    {
        return $this->orchestrationRunRepository->create([
            'id' => (string) Str::uuid(),
            'orchestration_type' => $orchestrationType,
            'status' => OrchestrationRunStatus::Running->value,
            'started_at' => now(),
            'triggered_by' => $triggeredBy,
            'trigger_context_json' => $triggerContext,
        ]);
    }

    /**
     * @param array<string, mixed>|null $summary
     */
    public function completeRun(OrchestrationRun $run, string $status, ?array $summary = null, ?string $errorSummary = null): OrchestrationRun
    {
        $run->forceFill([
            'status' => $status,
            'finished_at' => now(),
            'summary_json' => $summary,
            'error_summary' => $errorSummary,
        ])->save();

        return $run->fresh(['steps', 'autoActions']);
    }

    /**
     * @param array<string, mixed>|null $payload
     */
    public function startStep(OrchestrationRun $run, string $stepKey, ?array $payload = null): OrchestrationStep
    {
        return $this->orchestrationStepRepository->create([
            'id' => (string) Str::uuid(),
            'orchestration_run_id' => $run->id,
            'step_key' => $stepKey,
            'status' => OrchestrationStepStatus::Running->value,
            'started_at' => now(),
            'payload_json' => $payload,
        ]);
    }

    /**
     * @param array<string, mixed>|null $result
     */
    public function completeStep(OrchestrationStep $step, string $status, ?array $result = null, ?string $errorMessage = null): OrchestrationStep
    {
        $step->forceFill([
            'status' => $status,
            'finished_at' => now(),
            'result_json' => $result,
            'error_message' => $errorMessage,
        ])->save();

        return $step->fresh();
    }
}
