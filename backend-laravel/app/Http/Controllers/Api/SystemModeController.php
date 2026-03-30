<?php

namespace App\Http\Controllers\Api;

use App\DTOs\Governance\UpdateSystemModeData;
use App\Services\Governance\SystemModeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class SystemModeController extends Controller
{
    public function __construct(
        private readonly SystemModeService $systemModeService,
    ) {
    }

    public function show(): JsonResponse
    {
        return response()->json($this->systemModeService->current());
    }

    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'mode_name' => ['required', 'in:auto,governed'],
        ]);

        return response()->json($this->systemModeService->set(UpdateSystemModeData::fromArray($validated)));
    }
}
