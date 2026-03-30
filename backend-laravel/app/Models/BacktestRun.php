<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BacktestRun extends Model
{
    use HasFactory;
    use HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'experiment_id',
        'model_registry_id',
        'feature_set_version_id',
        'feature_build_run_id',
        'benchmark_id',
        'run_scope',
        'window_strategy',
        'config',
        'status',
        'aggregate_metrics',
        'benchmark_comparison',
        'started_at',
        'finished_at',
    ];

    protected $casts = [
        'config' => 'array',
        'aggregate_metrics' => 'array',
        'benchmark_comparison' => 'array',
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
    ];

    public function featureSetVersion(): BelongsTo
    {
        return $this->belongsTo(FeatureSetVersion::class);
    }

    public function featureBuildRun(): BelongsTo
    {
        return $this->belongsTo(FeatureBuildRun::class);
    }

    public function benchmark(): BelongsTo
    {
        return $this->belongsTo(Benchmark::class);
    }

    public function modelRegistry(): BelongsTo
    {
        return $this->belongsTo(ModelRegistry::class);
    }

    public function windows(): HasMany
    {
        return $this->hasMany(BacktestWindow::class);
    }

    public function predictions(): HasMany
    {
        return $this->hasMany(BacktestPrediction::class);
    }

    public function audits(): HasMany
    {
        return $this->hasMany(BacktestRunAudit::class);
    }

    public function primaryComparisons(): HasMany
    {
        return $this->hasMany(RunComparison::class, 'primary_run_id');
    }

    public function improvementEvents(): HasMany
    {
        return $this->hasMany(ImprovementEvent::class, 'current_run_id');
    }
}
