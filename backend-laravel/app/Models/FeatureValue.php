<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FeatureValue extends Model
{
    use HasFactory;

    protected $fillable = [
        'feature_set_version_id',
        'feature_build_run_id',
        'draw_id',
        'number',
        'feature_vector',
        'target_vector',
        'dataset_role',
        'generated_at',
        'checksum',
    ];

    protected $casts = [
        'feature_vector' => 'array',
        'target_vector' => 'array',
        'generated_at' => 'datetime',
    ];

    public function featureSetVersion(): BelongsTo
    {
        return $this->belongsTo(FeatureSetVersion::class);
    }

    public function featureBuildRun(): BelongsTo
    {
        return $this->belongsTo(FeatureBuildRun::class);
    }

    public function draw(): BelongsTo
    {
        return $this->belongsTo(Draw::class);
    }
}
