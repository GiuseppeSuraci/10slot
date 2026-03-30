<?php

namespace App\Http\Controllers\Api;

use App\DTOs\Features\FeatureBuildRequestData;
use App\Models\FeatureBuildRun;
use App\Repositories\FeatureBuildRunRepository;
use App\Repositories\FeatureValueRepository;
use App\Services\Features\FeatureBuildOrchestratorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class FeatureBuildController extends Controller
{
    public function __construct(
        private readonly FeatureBuildRunRepository $featureBuildRunRepository,
        private readonly FeatureValueRepository $featureValueRepository,
        private readonly FeatureBuildOrchestratorService $featureBuildOrchestratorService,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        return response()->json(
            $this->featureBuildRunRepository->paginate((int) $request->integer('per_page', 20))
        );
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'feature_set_version_id' => ['required', 'integer', 'exists:feature_set_versions,id'],
            'data_source_id' => ['nullable', 'integer', 'exists:data_sources,id'],
            'draw_range_start_ts' => ['nullable', 'date'],
            'draw_range_end_ts' => ['nullable', 'date'],
            'build_params' => ['nullable', 'array'],
            'meta' => ['nullable', 'array'],
        ]);

        $run = $this->featureBuildOrchestratorService->build(
            FeatureBuildRequestData::fromArray($validated),
            (string) $request->attributes->get('request_id'),
        );

        return response()->json($run, 201);
    }

    public function show(FeatureBuildRun $featureBuildRun): JsonResponse
    {
        return response()->json(
            $featureBuildRun->load(['featureSetVersion', 'audits'])
        );
    }

    public function values(Request $request, FeatureBuildRun $featureBuildRun): JsonResponse
    {
        if (! $featureBuildRun->exists) {
            throw new NotFoundHttpException();
        }

        $filters = array_filter([
            'feature_build_run_id' => $featureBuildRun->id,
            'draw_id' => $request->query('draw_id'),
            'number' => $request->query('number'),
            'dataset_role' => $request->query('dataset_role'),
        ], static fn ($value) => $value !== null);

        return response()->json(
            $this->featureValueRepository->paginate($filters, (int) $request->integer('per_page', 50))
        );
    }
}
