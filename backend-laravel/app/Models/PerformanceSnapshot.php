<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PerformanceSnapshot extends Model
{
    use HasFactory;
    use HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'candidate_id',
        'active_candidate_id',
        'source_run_type',
        'source_run_id',
        'snapshot_date',
        'key_metrics_json',
        'stability_json',
        'benchmark_position_json',
    ];

    protected $casts = [
        'snapshot_date' => 'date',
        'key_metrics_json' => 'array',
        'stability_json' => 'array',
        'benchmark_position_json' => 'array',
    ];
}
