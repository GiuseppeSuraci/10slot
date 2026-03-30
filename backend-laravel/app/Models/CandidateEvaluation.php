<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CandidateEvaluation extends Model
{
    use HasFactory;
    use HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'model_registry_id',
        'latest_backtest_run_id',
        'latest_improvement_event_id',
        'evaluation_status',
        'governance_score',
        'promotable_score',
        'stability_score',
        'benchmark_score',
        'confidence_score',
        'decision_hint',
        'decision_reason',
        'gates_json',
        'summary_json',
        'evaluated_at',
    ];

    protected $casts = [
        'gates_json' => 'array',
        'summary_json' => 'array',
        'evaluated_at' => 'datetime',
    ];

    public function modelRegistry(): BelongsTo
    {
        return $this->belongsTo(ModelRegistry::class);
    }

    public function latestBacktestRun(): BelongsTo
    {
        return $this->belongsTo(BacktestRun::class, 'latest_backtest_run_id');
    }

    public function latestImprovementEvent(): BelongsTo
    {
        return $this->belongsTo(ImprovementEvent::class, 'latest_improvement_event_id');
    }

    public function approvalRequests(): HasMany
    {
        return $this->hasMany(ApprovalRequest::class);
    }
}
