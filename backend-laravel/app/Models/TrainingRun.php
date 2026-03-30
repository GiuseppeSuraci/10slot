<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class TrainingRun extends Model
{
    use HasFactory;
    use HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'experiment_id',
        'feature_set_version_id',
        'feature_build_run_id',
        'dataset_start_ts',
        'dataset_end_ts',
        'train_rows',
        'validation_rows',
        'algorithm',
        'algorithm_family',
        'algorithm_name',
        'algorithm_version',
        'training_mode',
        'calibration_enabled',
        'calibration_method',
        'hyperparams',
        'status',
        'mlflow_run_id',
        'artifact_uri',
        'metrics',
        'benchmark_metrics',
        'ranking_policy',
        'started_at',
        'finished_at',
    ];

    protected $casts = [
        'dataset_start_ts' => 'datetime',
        'dataset_end_ts' => 'datetime',
        'hyperparams' => 'array',
        'calibration_enabled' => 'boolean',
        'metrics' => 'array',
        'benchmark_metrics' => 'array',
        'ranking_policy' => 'array',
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

    public function modelRegistry(): HasOne
    {
        return $this->hasOne(ModelRegistry::class);
    }

    public function audits(): HasMany
    {
        return $this->hasMany(TrainingRunAudit::class);
    }

    public function calibrationRuns(): HasMany
    {
        return $this->hasMany(CalibrationRun::class);
    }
}
