<?php

namespace App\Http\Controllers\Api;

use App\DTOs\Backtest\CreateBacktestRunData;
use App\Repositories\BacktestPredictionRepository;
use App\Repositories\BacktestRunRepository;
use App\Repositories\BacktestWindowRepository;
use App\Services\Backtest\BacktestOrchestratorService;
use App\Services\Backtest\BacktestSummaryService;
use App\Services\Backtest\BacktestWindowMetricsService;
use App\Repositories\ImprovementEventRepository;
use App\Repositories\RunReportRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class BacktestRunController extends Controller
{
    public function __construct(
        private readonly BacktestRunRepository $backtestRunRepository,
        private readonly BacktestWindowRepository $backtestWindowRepository,
        private readonly BacktestPredictionRepository $backtestPredictionRepository,
        private readonly BacktestOrchestratorService $backtestOrchestratorService,
        private readonly BacktestSummaryService $backtestSummaryService,
        private readonly BacktestWindowMetricsService $backtestWindowMetricsService,
        private readonly ImprovementEventRepository $improvementEventRepository,
        private readonly RunReportRepository $runReportRepository,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        return response()->json(
            $this->backtestRunRepository->paginate((int) $request->integer('per_page', 20))
        );
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'feature_build_run_id' => ['required', 'uuid', 'exists:feature_build_runs,id'],
            'training_config' => ['nullable', 'array'],
            'backtest_config' => ['nullable', 'array'],
            'model_config' => ['nullable', 'array'],
            'meta' => ['nullable', 'array'],
        ]);

        $run = $this->backtestOrchestratorService->run(
            CreateBacktestRunData::fromArray($validated),
            (string) $request->attributes->get('request_id'),
        );

        return response()->json($this->decorate($run), 201);
    }

    public function show(string $id): JsonResponse
    {
        return response()->json(
            $this->decorate($this->backtestRunRepository->findOrFail($id))
        );
    }

    public function windows(Request $request, string $id): JsonResponse
    {
        return response()->json(
            $this->backtestWindowRepository->paginateForRun($id, (int) $request->integer('per_page', 50))
        );
    }

    public function predictions(Request $request, string $id): JsonResponse
    {
        $filters = array_filter([
            'backtest_run_id' => $id,
            'draw_id' => $request->query('draw_id'),
            'number' => $request->query('number'),
            'backtest_window_id' => $request->query('backtest_window_id'),
        ], static fn ($value) => $value !== null);

        return response()->json(
            $this->backtestPredictionRepository->paginate($filters, (int) $request->integer('per_page', 50))
        );
    }

    private function decorate(\App\Models\BacktestRun $run): array
    {
        $payload = $run->toArray();
        $payload['summary'] = $this->backtestSummaryService->summarize($run);
        $payload['sample_predictions'] = $this->backtestWindowMetricsService->samplePredictions($run, 20);
        $payload['latest_improvement_event'] = $this->improvementEventRepository->latestForRun($run->id);
        $payload['report'] = $this->runReportRepository->findForRun('backtest', $run->id);

        return $payload;
    }
}
