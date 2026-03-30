<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AutoActionEvent extends Model
{
    use HasFactory;
    use HasUuids;

    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'action_type',
        'model_registry_id',
        'candidate_evaluation_id',
        'approval_request_id',
        'orchestration_run_id',
        'action_status',
        'reason',
        'context_json',
    ];

    protected $casts = [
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

    public function approvalRequest(): BelongsTo
    {
        return $this->belongsTo(ApprovalRequest::class);
    }

    public function orchestrationRun(): BelongsTo
    {
        return $this->belongsTo(OrchestrationRun::class);
    }
}
