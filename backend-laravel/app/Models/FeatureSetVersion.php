<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FeatureSetVersion extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'version',
        'status',
        'description',
        'lookback_config',
        'feature_schema',
        'build_params',
        'point_in_time_safe',
        'created_by',
    ];

    protected $casts = [
        'lookback_config' => 'array',
        'feature_schema' => 'array',
        'build_params' => 'array',
        'point_in_time_safe' => 'boolean',
    ];

    public function buildRuns(): HasMany
    {
        return $this->hasMany(FeatureBuildRun::class);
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
