<?php

namespace App\Http\Controllers\Api;

use App\Repositories\PromotionWorkflowEventRepository;
use App\Services\Governance\PromotionWorkflowService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class PromotionWorkflowController extends Controller
{
    public function __construct(
        private readonly PromotionWorkflowEventRepository $promotionWorkflowEventRepository,
        private readonly PromotionWorkflowService $promotionWorkflowService,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        return response()->json(
            $this->promotionWorkflowEventRepository->paginate((int) $request->integer('per_page', 20))
        );
    }

    public function show(string $modelRegistryId): JsonResponse
    {
        return response()->json($this->promotionWorkflowService->timeline($modelRegistryId));
    }
}
