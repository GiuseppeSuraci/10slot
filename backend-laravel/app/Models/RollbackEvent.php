<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RollbackEvent extends Model
{
    use HasFactory;
    use HasUuids;

    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'from_model_registry_id',
        'to_model_registry_id',
        'active_model_registry_id',
        'trigger_type',
        'observed_degradation_json',
        'rollback_reason',
        'executed_at',
    ];

    protected $casts = [
        'observed_degradation_json' => 'array',
        'executed_at' => 'datetime',
    ];

    public function fromModel(): BelongsTo
    {
        return $this->belongsTo(ModelRegistry::class, 'from_model_registry_id');
    }

    public function toModel(): BelongsTo
    {
        return $this->belongsTo(ModelRegistry::class, 'to_model_registry_id');
    }

    public function activeModelRegistry(): BelongsTo
    {
        return $this->belongsTo(ActiveModelRegistry::class);
    }
}
