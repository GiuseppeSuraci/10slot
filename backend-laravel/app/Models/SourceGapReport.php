<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SourceGapReport extends Model
{
    use HasFactory;
    use HasUuids;

    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id','data_source_id','source_sync_run_id','gap_start_ts','gap_end_ts','expected_draws_count',
        'missing_draws_count','status','payload_json',
    ];

    protected $casts = [
        'gap_start_ts' => 'datetime',
        'gap_end_ts' => 'datetime',
        'payload_json' => 'array',
    ];

    public function dataSource(): BelongsTo
    {
        return $this->belongsTo(DataSource::class);
    }

    public function sourceSyncRun(): BelongsTo
    {
        return $this->belongsTo(SourceSyncRun::class);
    }
}
