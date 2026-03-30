<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BacktestPrediction extends Model
{
    use HasFactory;

    protected $fillable = [
        'backtest_run_id',
        'backtest_window_id',
        'draw_id',
        'number',
        'score',
        'rank',
        'in_shortlist',
        'is_hit',
        'target_value',
        'benchmark_score',
        'prediction_meta',
    ];

    protected $casts = [
        'score' => 'float',
        'benchmark_score' => 'float',
        'in_shortlist' => 'boolean',
        'is_hit' => 'boolean',
        'prediction_meta' => 'array',
    ];

    public function backtestRun(): BelongsTo
    {
        return $this->belongsTo(BacktestRun::class);
    }

    public function backtestWindow(): BelongsTo
    {
        return $this->belongsTo(BacktestWindow::class);
    }

    public function draw(): BelongsTo
    {
        return $this->belongsTo(Draw::class);
    }
}
