<?php

namespace App\Http\Controllers\Api;

use App\Repositories\FeatureSetComparisonRepository;
use App\Services\Features\FeatureSetComparisonService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class FeatureSetComparisonController extends Controller
{
    public function __construct(
        private readonly FeatureSetComparisonRepository $featureSetComparisonRepository,
        private readonly FeatureSetComparisonService $featureSetComparisonService,
    ) {
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'primary_feature_set_version_id' => ['required', 'integer', 'exists:feature_set_versions,id'],
            'secondary_feature_set_version_id' => ['required', 'integer', 'exists:feature_set_versions,id'],
            'comparison_scope' => ['nullable', 'string'],
        ]);

        return response()->json(
            $this->featureSetComparisonService->create($validated, (string) $request->attributes->get('request_id')),
            201
        );
    }

    public function show(string $id): JsonResponse
    {
        return response()->json($this->featureSetComparisonRepository->findOrFail($id));
    }
}
