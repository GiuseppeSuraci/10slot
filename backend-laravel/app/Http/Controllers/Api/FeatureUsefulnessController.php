<?php

namespace App\Http\Controllers\Api;

use App\Repositories\FeatureUsefulnessRunRepository;
use App\Services\Features\FeatureUsefulnessService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class FeatureUsefulnessController extends Controller
{
    public function __construct(
        private readonly FeatureUsefulnessRunRepository $featureUsefulnessRunRepository,
        private readonly FeatureUsefulnessService $featureUsefulnessService,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        return response()->json($this->featureUsefulnessRunRepository->paginate((int) $request->integer('per_page', 20)));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'feature_set_version_id' => ['required', 'integer', 'exists:feature_set_versions,id'],
            'source_training_run_id' => ['nullable', 'string', 'exists:training_runs,id'],
            'source_backtest_run_id' => ['nullable', 'string', 'exists:backtest_runs,id'],
            'method' => ['nullable', 'string'],
        ]);

        return response()->json(
            $this->featureUsefulnessService->create($validated, (string) $request->attributes->get('request_id')),
            201
        );
    }

    public function show(string $id): JsonResponse
    {
        return response()->json($this->featureUsefulnessRunRepository->findOrFail($id));
    }
}
