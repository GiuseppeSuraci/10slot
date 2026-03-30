<?php

namespace App\Http\Controllers\Api;

use App\DTOs\Improvement\RunComparisonRequestData;
use App\Repositories\RunComparisonRepository;
use App\Services\Improvement\RunComparisonService;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class RunComparisonController extends Controller
{
    public function __construct(
        private readonly RunComparisonService $runComparisonService,
        private readonly RunComparisonRepository $runComparisonRepository,
        private readonly AuditLogService $auditLogService,
    ) {
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'primary_run_id' => ['required', 'uuid', 'exists:backtest_runs,id'],
            'secondary_run_id' => ['nullable', 'uuid', 'exists:backtest_runs,id'],
            'comparison_scope' => ['nullable', 'string', 'max:40'],
        ]);

        $comparison = $this->runComparisonService->create(RunComparisonRequestData::fromArray($validated));

        $this->auditLogService->log(
            action: 'run.comparison.created',
            entityType: 'run_comparison',
            entityId: $comparison->id,
            after: $comparison->toArray(),
            context: ['request_id' => $request->attributes->get('request_id')],
        );

        return response()->json($comparison, 201);
    }

    public function show(string $id): JsonResponse
    {
        return response()->json($this->runComparisonRepository->findOrFail($id));
    }
}
