<?php

namespace App\Http\Controllers\Api;

use App\DTOs\Governance\ScheduledJobUpdateData;
use App\Services\Governance\ScheduledJobService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class ScheduledJobController extends Controller
{
    public function __construct(
        private readonly ScheduledJobService $scheduledJobService,
    ) {
    }

    public function index(): JsonResponse
    {
        return response()->json([
            'data' => $this->scheduledJobService->all()->values(),
        ]);
    }

    public function update(string $jobKey, Request $request): JsonResponse
    {
        $validated = $request->validate([
            'is_enabled' => ['required', 'boolean'],
            'schedule_expression' => ['nullable', 'string'],
            'title' => ['nullable', 'string'],
            'description' => ['nullable', 'string'],
        ]);

        return response()->json(
            $this->scheduledJobService->update($jobKey, ScheduledJobUpdateData::fromArray($validated))
        );
    }

    public function runNow(string $jobKey): JsonResponse
    {
        return response()->json(
            $this->scheduledJobService->runNow($jobKey, 'manual_api', false)
        );
    }
}
