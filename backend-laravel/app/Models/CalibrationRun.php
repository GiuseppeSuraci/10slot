<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CalibrationRun extends Model
{
    use HasFactory;
    use HasUuids;

    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'training_run_id',
        'calibration_method',
        'status',
        'metrics_before_json',
        'metrics_after_json',
        'artifact_uri',
    ];

    protected $casts = [
        'metrics_before_json' => 'array',
        'metrics_after_json' => 'array',
    ];

    public function trainingRun(): BelongsTo
    {
        return $this->belongsTo(TrainingRun::class);
    }
}
