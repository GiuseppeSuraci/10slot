<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PromotionWorkflowEvent extends Model
{
    use HasFactory;
    use HasUuids;

    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'model_registry_id',
        'candidate_evaluation_id',
        'approval_request_id',
        'shadow_run_id',
        'event_type',
        'from_state',
        'to_state',
        'event_reason',
        'payload_json',
    ];

    protected $casts = [
        'payload_json' => 'array',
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

    public function shadowRun(): BelongsTo
    {
        return $this->belongsTo(ShadowRun::class);
    }
}
