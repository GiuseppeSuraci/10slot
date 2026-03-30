<?php

namespace App\Repositories;

use App\Models\BacktestPrediction;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class BacktestPredictionRepository
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginate(array $filters, int $perPage = 50): LengthAwarePaginator
    {
        return BacktestPrediction::query()
            ->with(['backtestWindow', 'draw'])
            ->where('backtest_run_id', $filters['backtest_run_id'])
            ->when(isset($filters['draw_id']), fn ($query) => $query->where('draw_id', (int) $filters['draw_id']))
            ->when(isset($filters['number']), fn ($query) => $query->where('number', (int) $filters['number']))
            ->when(isset($filters['backtest_window_id']), fn ($query) => $query->where('backtest_window_id', (int) $filters['backtest_window_id']))
            ->orderBy('draw_id')
            ->orderBy('rank')
            ->paginate($perPage);
    }
}
