<?php

namespace App\Http\Controllers\Api;

use App\DTOs\Governance\GovernanceSettingsData;
use App\Repositories\GovernanceActionRepository;
use App\Services\AuditLogService;
use App\Services\Governance\GovernanceRulesService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class GovernanceController extends Controller
{
    public function __construct(
        private readonly GovernanceRulesService $governanceRulesService,
        private readonly GovernanceActionRepository $governanceActionRepository,
        private readonly AuditLogService $auditLogService,
    ) {
    }

    public function settings(): JsonResponse
    {
        return response()->json([
            'settings' => $this->governanceRulesService->all(),
        ]);
    }

    public function updateSettings(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'settings' => ['required', 'array'],
        ]);

        $updated = $this->governanceRulesService->update(GovernanceSettingsData::fromArray($validated));

        $this->auditLogService->log(
            action: 'governance.settings.updated',
            entityType: 'governance_settings',
            entityId: 'governance',
            after: ['settings' => $updated],
        );

        return response()->json(['settings' => $updated]);
    }

    public function actions(Request $request): JsonResponse
    {
        return response()->json(
            $this->governanceActionRepository->paginate((int) $request->integer('per_page', 20))
        );
    }
}
