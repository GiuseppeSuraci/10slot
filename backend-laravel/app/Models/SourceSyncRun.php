<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SourceSyncRun extends Model
{
    use HasFactory;
    use HasUuids;

    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id','data_source_id','sync_type','sync_scope','requested_start_ts','requested_end_ts',
        'actual_start_ts','actual_end_ts','status','fetched_count','inserted_count','updated_count',
        'rejected_count','duplicate_count','gap_count','quality_score','checksum','error_summary',
        'quality_summary_json','meta','started_at','finished_at',
    ];

    protected $casts = [
        'requested_start_ts' => 'datetime',
        'requested_end_ts' => 'datetime',
        'actual_start_ts' => 'datetime',
        'actual_end_ts' => 'datetime',
        'quality_summary_json' => 'array',
        'meta' => 'array',
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
    ];

    public function dataSource(): BelongsTo
    {
        return $this->belongsTo(DataSource::class);
    }

    public function issues(): HasMany
    {
        return $this->hasMany(DataQualityIssue::class);
    }
}
