<?php

namespace App\Http\Controllers\Api;

use App\DTOs\Training\CreateTrainingRunData;
use App\Repositories\TrainingRunRepository;
use App\Services\Training\MultiModelTrainingService;
use App\Services\Training\MlflowRunLinkService;
use App\Services\Training\TrainingOrchestratorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class TrainingRunController extends Controller
{
    public function __construct(
        private readonly TrainingRunRepository $trainingRunRepository,
        private readonly TrainingOrchestratorService $trainingOrchestratorService,
        private readonly MultiModelTrainingService $multiModelTrainingService,
        private readonly MlflowRunLinkService $mlflowRunLinkService,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        return response()->json(
            $this->trainingRunRepository->paginate(
                (int) $request->integer('per_page', 20),
                $request->string('algorithm_family')->toString() ?: null,
            )
        );
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'feature_build_run_id' => ['required', 'uuid', 'exists:feature_build_runs,id'],
            'training_config' => ['nullable', 'array'],
            'model_config' => ['nullable', 'array'],
            'meta' => ['nullable', 'array'],
        ]);

        $run = $this->trainingOrchestratorService->run(
            CreateTrainingRunData::fromArray($validated),
            (string) $request->attributes->get('request_id'),
        );

        return response()->json($this->decorate($run->toArray()), 201);
    }

    public function storeMultimodel(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'feature_build_run_id' => ['required', 'uuid', 'exists:feature_build_runs,id'],
            'algorithms' => ['required', 'array', 'min:1'],
            'algorithms.*' => ['string'],
            'training_config' => ['nullable', 'array'],
            'calibration_enabled' => ['nullable', 'boolean'],
            'calibration_method' => ['nullable', 'string'],
            'meta' => ['nullable', 'array'],
        ]);

        $result = $this->multiModelTrainingService->run(
            featureBuildRunId: (string) $validated['feature_build_run_id'],
            algorithms: $validated['algorithms'],
            trainingConfig: $validated['training_config'] ?? null,
            calibrationEnabled: (bool) ($validated['calibration_enabled'] ?? false),
            calibrationMethod: $validated['calibration_method'] ?? null,
            meta: $validated['meta'] ?? [],
            requestId: (string) $request->attributes->get('request_id'),
        );

        return response()->json([
            'runs' => array_map(fn ($run) => $this->decorate($run->toArray()), $result['runs']),
            'ranking' => $result['ranking'],
        ], 201);
    }

    public function show(string $id): JsonResponse
    {
        $run = $this->trainingRunRepository->findOrFail($id);

        return response()->json($this->decorate($run->toArray(), $run->mlflow_run_id));
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function decorate(array $payload, ?string $mlflowRunId = null): array
    {
        $runId = $mlflowRunId ?? ($payload['mlflow_run_id'] ?? null);
        $payload['mlflow_url'] = $this->mlflowRunLinkService->makeUrl($runId);

        return $payload;
    }
}
