<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BacktestWindow extends Model
{
    use HasFactory;

    protected $fillable = [
        'backtest_run_id',
        'window_index',
        'train_start_ts',
        'train_end_ts',
        'test_start_ts',
        'test_end_ts',
        'train_draw_count',
        'test_draw_count',
        'metrics',
        'benchmark_metrics',
    ];

    protected $casts = [
        'train_start_ts' => 'datetime',
        'train_end_ts' => 'datetime',
        'test_start_ts' => 'datetime',
        'test_end_ts' => 'datetime',
        'metrics' => 'array',
        'benchmark_metrics' => 'array',
    ];

    public function backtestRun(): BelongsTo
    {
        return $this->belongsTo(BacktestRun::class);
    }

    public function predictions(): HasMany
    {
        return $this->hasMany(BacktestPrediction::class);
    }
}
