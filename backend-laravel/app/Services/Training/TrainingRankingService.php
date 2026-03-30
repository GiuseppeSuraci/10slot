<?php

namespace App\Services\Training;

use App\Models\TrainingModelRanking;
use App\Models\TrainingRun;
use App\Repositories\ModelFamilySnapshotRepository;
use App\Repositories\TrainingModelRankingRepository;
use App\Services\AuditLogService;
use Illuminate\Support\Str;

class TrainingRankingService
{
    public function __construct(
        private readonly ChampionChallengerService $championChallengerService,
        private readonly TrainingModelRankingRepository $trainingModelRankingRepository,
        private readonly ModelFamilySnapshotRepository $modelFamilySnapshotRepository,
        private readonly AuditLogService $auditLogService,
    ) {
    }

    public function generate(string $scope, ?int $featureSetVersionId = null, ?string $algorithmFamily = null): TrainingModelRanking
    {
        $runs = TrainingRun::query()
            ->where('status', 'completed')
            ->when($featureSetVersionId, fn ($query) => $query->where('feature_set_version_id', $featureSetVersionId))
            ->when($algorithmFamily, fn ($query) => $query->where('algorithm_family', $algorithmFamily))
            ->with(['featureSetVersion'])
            ->get();

        $rankingPayload = $this->championChallengerService->rank($runs);

        $ranking = TrainingModelRanking::query()->create([
            'id' => (string) Str::uuid(),
            'ranking_scope' => $scope,
            'feature_set_version_id' => $featureSetVersionId,
            'algorithm_family' => $algorithmFamily,
            'champion_training_run_id' => $rankingPayload['champion_training_run_id'],
            'ranking_json' => $rankingPayload,
        ]);

        if ($algorithmFamily) {
            $this->modelFamilySnapshotRepository->create([
                'id' => (string) Str::uuid(),
                'snapshot_date' => now()->toDateString(),
                'algorithm_family' => $algorithmFamily,
                'summary_json' => [
                    'ranking_scope' => $scope,
                    'run_count' => $runs->count(),
                    'champion_training_run_id' => $rankingPayload['champion_training_run_id'],
                ],
            ]);
        }

        $this->auditLogService->log(
            action: 'training.ranking.generated',
            entityType: 'training_model_ranking',
            entityId: $ranking->id,
            after: $ranking->toArray(),
        );

        return $this->trainingModelRankingRepository->findOrFail($ranking->id);
    }
}
