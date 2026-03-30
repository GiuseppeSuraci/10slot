<?php

namespace App\Http\Controllers\Api;

use App\Models\FeatureSetVersion;
use App\Repositories\FeatureSetRepository;
use App\Services\Features\FeatureSetComparisonService;
use App\Services\Features\FeatureSetService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class FeatureSetController extends Controller
{
    public function __construct(
        private readonly FeatureSetRepository $featureSetRepository,
        private readonly FeatureSetService $featureSetService,
        private readonly FeatureSetComparisonService $featureSetComparisonService,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        return response()->json(
            $this->featureSetRepository->paginate((int) $request->integer('per_page', 20))
        );
    }

    public function store(Request $request): JsonResponse
    {
        $featureSetVersion = $this->featureSetService->createDefault();

        return response()->json($featureSetVersion, 201);
    }

    public function storeAdvancedDefault(Request $request): JsonResponse
    {
        $featureSetVersion = $this->featureSetService->createAdvancedDefault();

        return response()->json($featureSetVersion, 201);
    }

    public function show(FeatureSetVersion $featureSetVersion): JsonResponse
    {
        return response()->json($featureSetVersion);
    }

    public function update(Request $request, FeatureSetVersion $featureSetVersion): JsonResponse
    {
        $featureSetVersion = $this->featureSetService->update($featureSetVersion, $request->all());

        return response()->json($featureSetVersion);
    }

    public function compare(FeatureSetVersion $featureSetVersion, int $otherId, Request $request): JsonResponse
    {
        $comparison = $this->featureSetComparisonService->create([
            'primary_feature_set_version_id' => $featureSetVersion->id,
            'secondary_feature_set_version_id' => $otherId,
            'comparison_scope' => $request->string('comparison_scope', 'schema_metadata')->toString(),
        ], (string) $request->attributes->get('request_id'));

        return response()->json($comparison);
    }
}
