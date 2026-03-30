<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ModelRegistry extends Model
{
    use HasFactory;
    use HasUuids;

    public $incrementing = false;

    protected $table = 'model_registry';

    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'training_run_id',
        'model_name',
        'model_version',
        'algorithm_family',
        'algorithm_name',
        'stage',
        'is_active',
        'storage_uri',
        'signature_json',
        'training_metrics',
        'benchmark_metrics',
        'promotion_decision',
        'promotion_reason',
        'promoted_at',
        'retired_at',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'signature_json' => 'array',
        'training_metrics' => 'array',
        'benchmark_metrics' => 'array',
        'promoted_at' => 'datetime',
        'retired_at' => 'datetime',
    ];

    public function trainingRun(): BelongsTo
    {
        return $this->belongsTo(TrainingRun::class);
    }

    public function backtestRuns(): HasMany
    {
        return $this->hasMany(BacktestRun::class);
    }

    public function candidateEvaluation(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(CandidateEvaluation::class);
    }

    public function activeEntries(): HasMany
    {
        return $this->hasMany(ActiveModelRegistry::class);
    }

    public function governanceActions(): HasMany
    {
        return $this->hasMany(GovernanceAction::class);
    }

    public function approvalRequests(): HasMany
    {
        return $this->hasMany(ApprovalRequest::class);
    }

    public function shadowRuns(): HasMany
    {
        return $this->hasMany(ShadowRun::class);
    }

    public function rollbackEventsFrom(): HasMany
    {
        return $this->hasMany(RollbackEvent::class, 'from_model_registry_id');
    }

    public function rollbackEventsTo(): HasMany
    {
        return $this->hasMany(RollbackEvent::class, 'to_model_registry_id');
    }
}
