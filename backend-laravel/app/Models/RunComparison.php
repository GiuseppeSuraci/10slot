<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RunComparison extends Model
{
    use HasFactory;
    use HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'comparison_name',
        'comparison_scope',
        'primary_run_id',
        'secondary_run_id',
        'comparison_json',
    ];

    protected $casts = [
        'comparison_json' => 'array',
    ];

    public function primaryRun(): BelongsTo
    {
        return $this->belongsTo(BacktestRun::class, 'primary_run_id');
    }

    public function secondaryRun(): BelongsTo
    {
        return $this->belongsTo(BacktestRun::class, 'secondary_run_id');
    }
}
