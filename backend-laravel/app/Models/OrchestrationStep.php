<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrchestrationStep extends Model
{
    use HasFactory;
    use HasUuids;

    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'orchestration_run_id',
        'step_key',
        'status',
        'started_at',
        'finished_at',
        'payload_json',
        'result_json',
        'error_message',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
        'payload_json' => 'array',
        'result_json' => 'array',
    ];

    public function orchestrationRun(): BelongsTo
    {
        return $this->belongsTo(OrchestrationRun::class);
    }
}
