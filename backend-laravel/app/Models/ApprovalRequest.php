<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApprovalRequest extends Model
{
    use HasFactory;
    use HasUuids;

    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'model_registry_id',
        'candidate_evaluation_id',
        'request_type',
        'status',
        'requested_at',
        'expires_at',
        'requested_by',
        'decided_by',
        'decided_at',
        'decision_reason',
        'context_json',
    ];

    protected $casts = [
        'requested_at' => 'datetime',
        'expires_at' => 'datetime',
        'decided_at' => 'datetime',
        'context_json' => 'array',
    ];

    public function modelRegistry(): BelongsTo
    {
        return $this->belongsTo(ModelRegistry::class);
    }

    public function candidateEvaluation(): BelongsTo
    {
        return $this->belongsTo(CandidateEvaluation::class);
    }
}
