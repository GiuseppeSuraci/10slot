<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DriftAlert extends Model
{
    use HasFactory;
    use HasUuids;

    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'active_model_registry_id',
        'alert_level',
        'alert_type',
        'observed_metrics_json',
        'baseline_metrics_json',
        'delta_json',
        'recommendation_json',
        'status',
    ];

    protected $casts = [
        'observed_metrics_json' => 'array',
        'baseline_metrics_json' => 'array',
        'delta_json' => 'array',
        'recommendation_json' => 'array',
    ];

    public function activeModelRegistry(): BelongsTo
    {
        return $this->belongsTo(ActiveModelRegistry::class);
    }
}
