<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TrainingModelRanking extends Model
{
    use HasFactory;
    use HasUuids;

    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'ranking_scope',
        'feature_set_version_id',
        'algorithm_family',
        'champion_training_run_id',
        'ranking_json',
    ];

    protected $casts = [
        'ranking_json' => 'array',
    ];

    public function championTrainingRun(): BelongsTo
    {
        return $this->belongsTo(TrainingRun::class, 'champion_training_run_id');
    }

    public function featureSetVersion(): BelongsTo
    {
        return $this->belongsTo(FeatureSetVersion::class);
    }
}
