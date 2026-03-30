<?php

namespace App\Http\Controllers\Api;

use App\Repositories\DriftAlertRepository;
use App\Services\Governance\DriftMonitoringService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class DriftAlertController extends Controller
{
    public function __construct(
        private readonly DriftAlertRepository $driftAlertRepository,
        private readonly DriftMonitoringService $driftMonitoringService,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        return response()->json(
            $this->driftAlertRepository->paginate((int) $request->integer('per_page', 20))
        );
    }

    public function show(string $id): JsonResponse
    {
        return response()->json($this->driftAlertRepository->findOrFail($id));
    }

    public function analyzeActive(): JsonResponse
    {
        return response()->json($this->driftMonitoringService->analyzeActive());
    }
}
