<?php

namespace App\Http\Controllers\Api;

use App\Repositories\ModelRegistryRepository;
use App\Repositories\CandidateEvaluationRepository;
use App\Services\Governance\CandidateEvaluationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class CandidateEvaluationController extends Controller
{
    public function __construct(
        private readonly ModelRegistryRepository $modelRegistryRepository,
        private readonly CandidateEvaluationRepository $candidateEvaluationRepository,
        private readonly CandidateEvaluationService $candidateEvaluationService,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $models = $this->modelRegistryRepository->paginate((int) $request->integer('per_page', 20));
        $models->getCollection()->transform(function ($model) {
            $evaluation = $model->candidateEvaluation;

            return [
                'model_registry_id' => $model->id,
                'model_name' => $model->model_name,
                'model_version' => $model->model_version,
                'latest_backtest_run_id' => $evaluation?->latest_backtest_run_id,
                'latest_classification' => $evaluation?->summary_json['classification'] ?? null,
                'evaluation_status' => $evaluation?->evaluation_status,
                'governance_score' => $evaluation?->governance_score,
                'promotable_score' => $evaluation?->promotable_score,
                'confidence_score' => $evaluation?->confidence_score,
                'decision_hint' => $evaluation?->decision_hint,
                'health_flags' => $evaluation?->summary_json['health_flags'] ?? [],
            ];
        });

        return response()->json($models);
    }

    public function show(string $modelRegistryId): JsonResponse
    {
        return response()->json($this->candidateEvaluationService->candidateDetail($modelRegistryId));
    }

    public function evaluate(string $modelRegistryId): JsonResponse
    {
        return response()->json($this->candidateEvaluationService->evaluate($modelRegistryId));
    }
}
