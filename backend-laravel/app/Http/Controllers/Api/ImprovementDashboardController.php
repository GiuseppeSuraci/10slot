<?php

namespace App\Http\Controllers\Api;

use App\Repositories\ImprovementEventRepository;
use App\Services\Improvement\PerformanceTrendService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class ImprovementDashboardController extends Controller
{
    public function __construct(
        private readonly PerformanceTrendService $performanceTrendService,
        private readonly ImprovementEventRepository $improvementEventRepository,
    ) {
    }

    public function dashboard(): JsonResponse
    {
        return response()->json($this->performanceTrendService->dashboard());
    }

    public function events(Request $request): JsonResponse
    {
        return response()->json(
            $this->improvementEventRepository->paginate((int) $request->integer('per_page', 20))
        );
    }
}
