<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OrchestrationRun extends Model
{
    use HasFactory;
    use HasUuids;

    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'orchestration_type',
        'status',
        'started_at',
        'finished_at',
        'triggered_by',
        'trigger_context_json',
        'summary_json',
        'error_summary',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
        'trigger_context_json' => 'array',
        'summary_json' => 'array',
    ];

    public function steps(): HasMany
    {
        return $this->hasMany(OrchestrationStep::class);
    }

    public function autoActions(): HasMany
    {
        return $this->hasMany(AutoActionEvent::class);
    }
}
