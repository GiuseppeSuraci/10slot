<?php

namespace App\Http\Controllers\Api;

use App\DTOs\Governance\HousekeepingRequestData;
use App\Repositories\HousekeepingRunRepository;
use App\Services\Governance\HousekeepingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class HousekeepingController extends Controller
{
    public function __construct(
        private readonly HousekeepingRunRepository $housekeepingRunRepository,
        private readonly HousekeepingService $housekeepingService,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        return response()->json(
            $this->housekeepingRunRepository->paginate((int) $request->integer('per_page', 20))
        );
    }

    public function runNow(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'run_type' => ['nullable', 'string'],
            'context_json' => ['nullable', 'array'],
        ]);

        return response()->json(
            $this->housekeepingService->run(HousekeepingRequestData::fromArray($validated))
        );
    }
}
