<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TrainingModelComparison extends Model
{
    use HasFactory;
    use HasUuids;

    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'comparison_scope',
        'primary_training_run_id',
        'secondary_training_run_id',
        'comparison_json',
        'champion_training_run_id',
    ];

    protected $casts = [
        'comparison_json' => 'array',
    ];

    public function primaryTrainingRun(): BelongsTo
    {
        return $this->belongsTo(TrainingRun::class, 'primary_training_run_id');
    }

    public function secondaryTrainingRun(): BelongsTo
    {
        return $this->belongsTo(TrainingRun::class, 'secondary_training_run_id');
    }

    public function championTrainingRun(): BelongsTo
    {
        return $this->belongsTo(TrainingRun::class, 'champion_training_run_id');
    }
}
