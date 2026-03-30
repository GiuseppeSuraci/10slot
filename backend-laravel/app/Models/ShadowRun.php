<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ShadowRun extends Model
{
    use HasFactory;
    use HasUuids;

    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'model_registry_id',
        'active_model_registry_id',
        'source_backtest_run_id',
        'status',
        'shadow_start_ts',
        'shadow_end_ts',
        'observations_count',
        'performance_summary_json',
        'benchmark_comparison_json',
        'decision_hint',
    ];

    protected $casts = [
        'shadow_start_ts' => 'datetime',
        'shadow_end_ts' => 'datetime',
        'performance_summary_json' => 'array',
        'benchmark_comparison_json' => 'array',
    ];

    public function modelRegistry(): BelongsTo
    {
        return $this->belongsTo(ModelRegistry::class);
    }

    public function activeModelRegistry(): BelongsTo
    {
        return $this->belongsTo(ActiveModelRegistry::class);
    }

    public function sourceBacktestRun(): BelongsTo
    {
        return $this->belongsTo(BacktestRun::class, 'source_backtest_run_id');
    }

    public function observations(): HasMany
    {
        return $this->hasMany(ShadowObservation::class);
    }
}
