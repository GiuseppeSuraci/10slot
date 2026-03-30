<?php

namespace App\Http\Controllers\Api;

use App\DTOs\Governance\PromoteCandidateRequestData;
use App\Services\Governance\ActiveModelService;
use App\Services\Governance\PromotionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class ActiveModelController extends Controller
{
    public function __construct(
        private readonly ActiveModelService $activeModelService,
        private readonly PromotionService $promotionService,
    ) {
    }

    public function current(): JsonResponse
    {
        return response()->json($this->activeModelService->current());
    }

    public function history(Request $request): JsonResponse
    {
        return response()->json(
            $this->activeModelService->history((int) $request->integer('per_page', 20))
        );
    }

    public function promote(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'model_registry_id' => ['required', 'uuid', 'exists:model_registry,id'],
            'force' => ['nullable', 'boolean'],
            'reason' => ['nullable', 'string'],
        ]);

        return response()->json(
            $this->promotionService->promote(PromoteCandidateRequestData::fromArray($validated))
        );
    }
}
