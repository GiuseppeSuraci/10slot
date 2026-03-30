<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ActiveModelRegistry extends Model
{
    use HasFactory;
    use HasUuids;

    public $incrementing = false;

    protected $table = 'active_model_registry';

    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'model_registry_id',
        'activated_at',
        'deactivated_at',
        'activation_reason',
        'deactivation_reason',
        'state',
        'baseline_metrics_json',
    ];

    protected $casts = [
        'activated_at' => 'datetime',
        'deactivated_at' => 'datetime',
        'baseline_metrics_json' => 'array',
    ];

    public function modelRegistry(): BelongsTo
    {
        return $this->belongsTo(ModelRegistry::class);
    }

    public function shadowRuns(): HasMany
    {
        return $this->hasMany(ShadowRun::class);
    }

    public function monitorEvents(): HasMany
    {
        return $this->hasMany(ActiveMonitorEvent::class);
    }
}
