<?php

namespace App\Http\Controllers\Api;

use App\Repositories\TrainingModelRankingRepository;
use App\Services\Training\TrainingRankingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class TrainingRankingController extends Controller
{
    public function __construct(
        private readonly TrainingModelRankingRepository $trainingModelRankingRepository,
        private readonly TrainingRankingService $trainingRankingService,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        if ($request->boolean('generate', false)) {
            $ranking = $this->trainingRankingService->generate(
                (string) $request->string('ranking_scope', 'mixed_training_scope'),
                $request->integer('feature_set_version_id') ?: null,
                $request->string('algorithm_family')->toString() ?: null,
            );

            return response()->json(['data' => [$ranking]]);
        }

        return response()->json($this->trainingModelRankingRepository->paginate((int) $request->integer('per_page', 20)));
    }

    public function show(string $id): JsonResponse
    {
        return response()->json($this->trainingModelRankingRepository->findOrFail($id));
    }
}
