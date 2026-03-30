<?php

namespace App\Http\Controllers\Api;

use App\DTOs\Governance\CreateShadowRunData;
use App\DTOs\Governance\RecordShadowObservationData;
use App\Repositories\ShadowObservationRepository;
use App\Repositories\ShadowRunRepository;
use App\Services\Governance\ShadowModeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class ShadowRunController extends Controller
{
    public function __construct(
        private readonly ShadowRunRepository $shadowRunRepository,
        private readonly ShadowObservationRepository $shadowObservationRepository,
        private readonly ShadowModeService $shadowModeService,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        return response()->json(
            $this->shadowRunRepository->paginate((int) $request->integer('per_page', 20))
        );
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'model_registry_id' => ['required', 'uuid', 'exists:model_registry,id'],
            'source_backtest_run_id' => ['nullable', 'uuid', 'exists:backtest_runs,id'],
            'reason' => ['nullable', 'string'],
        ]);

        return response()->json(
            $this->shadowModeService->create(CreateShadowRunData::fromArray($validated)),
            201
        );
    }

    public function show(string $id): JsonResponse
    {
        return response()->json($this->shadowRunRepository->findOrFail($id));
    }

    public function observe(string $id, Request $request): JsonResponse
    {
        $validated = $request->validate([
            'observed_draw_id' => ['nullable', 'integer', 'exists:draws,id'],
            'active_payload_json' => ['required', 'array'],
            'candidate_payload_json' => ['required', 'array'],
            'comparison_json' => ['nullable', 'array'],
        ]);

        return response()->json(
            $this->shadowModeService->recordObservation($id, RecordShadowObservationData::fromArray($validated))
        );
    }

    public function observations(string $id, Request $request): JsonResponse
    {
        return response()->json(
            $this->shadowObservationRepository->paginateForShadowRun($id, (int) $request->integer('per_page', 20))
        );
    }
}
