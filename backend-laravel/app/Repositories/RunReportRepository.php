<?php

namespace App\Repositories;

use App\Models\RunReport;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class RunReportRepository
{
    public function upsertForRun(string $runType, string $runId, string $reportKind, array $summaryJson, ?array $llmSummaryJson = null): RunReport
    {
        $report = RunReport::query()->firstOrNew([
            'run_type' => $runType,
            'run_id' => $runId,
            'report_kind' => $reportKind,
        ]);

        $report->fill([
            'summary_json' => $summaryJson,
            'llm_summary_json' => $llmSummaryJson,
        ])->save();

        return $report->fresh();
    }

    public function findOrFail(string $id): RunReport
    {
        return RunReport::query()->findOrFail($id);
    }

    public function findForRun(string $runType, string $runId, string $reportKind = 'technical_summary'): ?RunReport
    {
        return RunReport::query()
            ->where('run_type', $runType)
            ->where('run_id', $runId)
            ->where('report_kind', $reportKind)
            ->latest()
            ->first();
    }

    public function paginate(int $perPage = 20): LengthAwarePaginator
    {
        return RunReport::query()->latest()->paginate($perPage);
    }
}
