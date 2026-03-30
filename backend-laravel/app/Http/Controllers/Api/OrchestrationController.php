<?php

namespace App\Http\Controllers\Api;

use App\DTOs\Governance\RunOrchestrationData;
use App\Repositories\OrchestrationRunRepository;
use App\Services\Governance\ContinuousOrchestrationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class OrchestrationController extends Controller
{
    public function __construct(
        private readonly ContinuousOrchestrationService $continuousOrchestrationService,
        private readonly OrchestrationRunRepository $orchestrationRunRepository,
    ) {
    }

    public function status(): JsonResponse
    {
        return response()->json($this->continuousOrchestrationService->status());
    }

    public function index(Request $request): JsonResponse
    {
        return response()->json(
            $this->orchestrationRunRepository->paginate((int) $request->integer('per_page', 20))
        );
    }

    public function show(string $id): JsonResponse
    {
        return response()->json($this->orchestrationRunRepository->findOrFail($id));
    }

    public function runCycle(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'orchestration_type' => ['nullable', 'string'],
            'trigger_context_json' => ['nullable', 'array'],
        ]);

        return response()->json(
            $this->continuousOrchestrationService->runCycle(
                RunOrchestrationData::fromArray(array_merge($validated, ['triggered_by' => 'manual_api']))
            )
        );
    }
}
