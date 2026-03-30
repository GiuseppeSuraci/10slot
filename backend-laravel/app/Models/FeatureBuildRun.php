<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FeatureBuildRun extends Model
{
    use HasFactory;
    use HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'feature_set_version_id',
        'data_source_id',
        'started_at',
        'finished_at',
        'status',
        'draw_range_start_ts',
        'draw_range_end_ts',
        'total_draws_processed',
        'total_rows_generated',
        'completeness_ratio',
        'contract_version',
        'quant_request_id',
        'checksum',
        'error_summary',
        'meta',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
        'draw_range_start_ts' => 'datetime',
        'draw_range_end_ts' => 'datetime',
        'completeness_ratio' => 'float',
        'meta' => 'array',
    ];

    public function featureSetVersion(): BelongsTo
    {
        return $this->belongsTo(FeatureSetVersion::class);
    }

    public function values(): HasMany
    {
        return $this->hasMany(FeatureValue::class);
    }

    public function audits(): HasMany
    {
        return $this->hasMany(FeatureBuildAudit::class);
    }

    public function trainingRuns(): HasMany
    {
        return $this->hasMany(TrainingRun::class);
    }

    public function backtestRuns(): HasMany
    {
        return $this->hasMany(BacktestRun::class);
    }
}
