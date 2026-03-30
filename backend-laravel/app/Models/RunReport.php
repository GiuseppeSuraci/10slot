<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RunReport extends Model
{
    use HasFactory;
    use HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'run_type',
        'run_id',
        'report_kind',
        'summary_json',
        'llm_summary_json',
    ];

    protected $casts = [
        'summary_json' => 'array',
        'llm_summary_json' => 'array',
    ];
}
