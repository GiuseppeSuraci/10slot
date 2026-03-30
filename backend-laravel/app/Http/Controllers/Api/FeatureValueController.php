<?php

namespace App\Http\Controllers\Api;

use App\Models\FeatureValue;
use App\Repositories\FeatureValueRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class FeatureValueController extends Controller
{
    public function __construct(private readonly FeatureValueRepository $featureValueRepository)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $filters = array_filter([
            'feature_build_run_id' => $request->query('feature_build_run_id'),
            'draw_id' => $request->query('draw_id'),
            'number' => $request->query('number'),
            'dataset_role' => $request->query('dataset_role'),
        ], static fn ($value) => $value !== null);

        return response()->json(
            $this->featureValueRepository->paginate($filters, (int) $request->integer('per_page', 50))
        );
    }

    public function show(FeatureValue $featureValue): JsonResponse
    {
        return response()->json(
            $featureValue->load(['featureSetVersion', 'featureBuildRun', 'draw'])
        );
    }
}
