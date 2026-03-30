<?php

namespace App\Repositories;

use App\Models\BacktestWindow;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class BacktestWindowRepository
{
    public function paginateForRun(string $backtestRunId, int $perPage = 50): LengthAwarePaginator
    {
        return BacktestWindow::query()
            ->where('backtest_run_id', $backtestRunId)
            ->orderBy('window_index')
            ->paginate($perPage);
    }
}
