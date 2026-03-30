<?php

namespace App\Http\Controllers\Api;

use App\Repositories\TrainingModelComparisonRepository;
use App\Services\Training\TrainingComparisonService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class TrainingComparisonController extends Controller
{
    public function __construct(
        private readonly TrainingComparisonService $trainingComparisonService,
        private readonly TrainingModelComparisonRepository $trainingModelComparisonRepository,
    ) {
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'primary_training_run_id' => ['required', 'uuid', 'exists:training_runs,id'],
            'secondary_training_run_id' => ['nullable', 'uuid', 'exists:training_runs,id'],
            'comparison_scope' => ['nullable', 'string'],
        ]);

        return response()->json(
            $this->trainingComparisonService->create($validated, (string) $request->attributes->get('request_id')),
            201
        );
    }

    public function show(string $id): JsonResponse
    {
        return response()->json($this->trainingModelComparisonRepository->findOrFail($id));
    }
}
