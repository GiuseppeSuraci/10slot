<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActiveMonitorEvent extends Model
{
    use HasFactory;
    use HasUuids;

    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'active_model_registry_id',
        'monitor_type',
        'severity',
        'summary_json',
        'status',
        'observed_at',
    ];

    protected $casts = [
        'summary_json' => 'array',
        'observed_at' => 'datetime',
    ];

    public function activeModelRegistry(): BelongsTo
    {
        return $this->belongsTo(ActiveModelRegistry::class);
    }
}
