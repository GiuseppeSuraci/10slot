<?php

namespace App\Http\Controllers\Api;

use App\Repositories\RunReportRepository;
use App\Services\Improvement\ImprovementAnalysisService;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class RunReportController extends Controller
{
    public function __construct(
        private readonly RunReportRepository $runReportRepository,
        private readonly ImprovementAnalysisService $improvementAnalysisService,
        private readonly AuditLogService $auditLogService,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        return response()->json(
            $this->runReportRepository->paginate((int) $request->integer('per_page', 20))
        );
    }

    public function show(string $id): JsonResponse
    {
        return response()->json($this->runReportRepository->findOrFail($id));
    }

    public function showForBacktestRun(string $id, Request $request): JsonResponse
    {
        $report = $this->improvementAnalysisService->ensureBacktestReport($id);

        $this->auditLogService->log(
            action: 'run.report.accessed',
            entityType: 'backtest_run',
            entityId: $id,
            after: ['report_id' => $report->id],
            context: ['request_id' => $request->attributes->get('request_id')],
        );

        return response()->json($report);
    }
}
