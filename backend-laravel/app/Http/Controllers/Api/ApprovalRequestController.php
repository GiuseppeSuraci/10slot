<?php

namespace App\Http\Controllers\Api;

use App\DTOs\Governance\ApproveCandidateRequestData;
use App\DTOs\Governance\RejectCandidateRequestData;
use App\Repositories\ApprovalRequestRepository;
use App\Services\Governance\ApprovalRequestService;
use App\Services\Governance\ApprovalWorkflowService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class ApprovalRequestController extends Controller
{
    public function __construct(
        private readonly ApprovalRequestRepository $approvalRequestRepository,
        private readonly ApprovalRequestService $approvalRequestService,
        private readonly ApprovalWorkflowService $approvalWorkflowService,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        return response()->json(
            $this->approvalRequestRepository->paginate((int) $request->integer('per_page', 20))
        );
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'model_registry_id' => ['required', 'uuid', 'exists:model_registry,id'],
            'candidate_evaluation_id' => ['nullable', 'uuid', 'exists:candidate_evaluations,id'],
            'request_type' => ['required', 'string'],
            'context_json' => ['nullable', 'array'],
        ]);

        return response()->json($this->approvalRequestService->create($validated), 201);
    }

    public function show(string $id): JsonResponse
    {
        return response()->json($this->approvalRequestRepository->findOrFail($id));
    }

    public function approve(string $id, Request $request): JsonResponse
    {
        $validated = $request->validate([
            'reason' => ['nullable', 'string'],
            'promote_now' => ['nullable', 'boolean'],
        ]);

        return response()->json(
            $this->approvalWorkflowService->approve($id, ApproveCandidateRequestData::fromArray($validated))
        );
    }

    public function reject(string $id, Request $request): JsonResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string'],
        ]);

        return response()->json(
            $this->approvalWorkflowService->reject($id, RejectCandidateRequestData::fromArray($validated))
        );
    }
}
