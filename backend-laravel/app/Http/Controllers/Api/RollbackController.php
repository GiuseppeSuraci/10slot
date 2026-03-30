<?php

namespace App\Http\Controllers\Api;

use App\DTOs\Governance\RollbackRequestData;
use App\Repositories\RollbackEventRepository;
use App\Services\Governance\RollbackService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class RollbackController extends Controller
{
    public function __construct(
        private readonly RollbackEventRepository $rollbackEventRepository,
        private readonly RollbackService $rollbackService,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        return response()->json(
            $this->rollbackEventRepository->paginate((int) $request->integer('per_page', 20))
        );
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'target_model_registry_id' => ['nullable', 'uuid', 'exists:model_registry,id'],
            'reason' => ['required', 'string'],
        ]);

        return response()->json($this->rollbackService->rollback(RollbackRequestData::fromArray($validated)));
    }
}
