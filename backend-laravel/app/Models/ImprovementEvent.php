<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImprovementEvent extends Model
{
    use HasFactory;
    use HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'candidate_id',
        'previous_run_id',
        'current_run_id',
        'event_type',
        'significance',
        'summary_json',
    ];

    protected $casts = [
        'summary_json' => 'array',
    ];

    public function currentRun(): BelongsTo
    {
        return $this->belongsTo(BacktestRun::class, 'current_run_id');
    }

    public function previousRun(): BelongsTo
    {
        return $this->belongsTo(BacktestRun::class, 'previous_run_id');
    }
}
