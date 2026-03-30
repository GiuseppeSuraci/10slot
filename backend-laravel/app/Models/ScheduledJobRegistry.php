<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ScheduledJobRegistry extends Model
{
    use HasFactory;
    use HasUuids;

    protected $table = 'scheduled_jobs_registry';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'job_key',
        'title',
        'description',
        'schedule_expression',
        'is_enabled',
        'last_run_at',
        'next_run_at',
        'last_status',
        'last_summary_json',
    ];

    protected $casts = [
        'is_enabled' => 'boolean',
        'last_run_at' => 'datetime',
        'next_run_at' => 'datetime',
        'last_summary_json' => 'array',
    ];
}
