<?php

namespace App\Http\Controllers\Api;

use App\Repositories\ActiveMonitorEventRepository;
use App\Services\Governance\ActiveMonitoringService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class ActiveMonitoringController extends Controller
{
    public function __construct(
        private readonly ActiveMonitoringService $activeMonitoringService,
        private readonly ActiveMonitorEventRepository $activeMonitorEventRepository,
    ) {
    }

    public function index(): JsonResponse
    {
        return response()->json($this->activeMonitoringService->dashboard());
    }

    public function events(Request $request): JsonResponse
    {
        return response()->json(
            $this->activeMonitorEventRepository->paginate((int) $request->integer('per_page', 20))
        );
    }
}
