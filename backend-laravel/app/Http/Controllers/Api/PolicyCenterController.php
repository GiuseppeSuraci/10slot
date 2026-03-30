<?php

namespace App\Http\Controllers\Api;

use App\DTOs\Governance\UpdatePolicyRuleData;
use App\Services\Governance\PolicyCenterService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class PolicyCenterController extends Controller
{
    public function __construct(
        private readonly PolicyCenterService $policyCenterService,
    ) {
    }

    public function index(): JsonResponse
    {
        return response()->json(['policies' => $this->policyCenterService->all()]);
    }

    public function show(string $group): JsonResponse
    {
        return response()->json(['group' => $group, 'policies' => $this->policyCenterService->group($group)]);
    }

    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'updates' => ['required', 'array'],
            'updates.*.policy_group' => ['required', 'string'],
            'updates.*.policy_key' => ['required', 'string'],
            'updates.*.policy_value' => ['required'],
            'updates.*.description' => ['nullable', 'string'],
        ]);

        return response()->json(['policies' => $this->policyCenterService->update(UpdatePolicyRuleData::fromArray($validated))]);
    }
}
