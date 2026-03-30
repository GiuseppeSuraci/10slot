<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HousekeepingRun extends Model
{
    use HasFactory;
    use HasUuids;

    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'run_type',
        'status',
        'summary_json',
        'started_at',
        'finished_at',
    ];

    protected $casts = [
        'summary_json' => 'array',
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
    ];
}
