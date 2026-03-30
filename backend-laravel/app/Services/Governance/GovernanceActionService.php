<?php

namespace App\Services\Governance;

use App\Models\CandidateEvaluation;
use App\Models\GovernanceAction;
use App\Models\ModelRegistry;
use App\Repositories\GovernanceActionRepository;
use Illuminate\Support\Str;

class GovernanceActionService
{
    public function __construct(
        private readonly GovernanceActionRepository $governanceActionRepository,
    ) {
    }

    public function log(
        string $actionType,
        ModelRegistry $modelRegistry,
        ?CandidateEvaluation $candidateEvaluation = null,
        ?string $reason = null,
        ?array $before = null,
        ?array $after = null,
        ?int $performedBy = null,
    ): GovernanceAction {
        return $this->governanceActionRepository->create([
            'id' => (string) Str::uuid(),
            'action_type' => $actionType,
            'model_registry_id' => $modelRegistry->id,
            'candidate_evaluation_id' => $candidateEvaluation?->id,
            'performed_by' => $performedBy,
            'reason' => $reason,
            'before_json' => $before,
            'after_json' => $after,
        ]);
    }
}
