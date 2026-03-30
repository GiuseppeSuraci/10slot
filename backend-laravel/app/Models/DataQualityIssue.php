<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DataQualityIssue extends Model
{
    use HasFactory;
    use HasUuids;

    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id','data_source_id','source_sync_run_id','issue_type','severity','draw_id','draw_ts',
        'issue_key','summary','payload_json','status','detected_at',
    ];

    protected $casts = [
        'payload_json' => 'array',
        'draw_ts' => 'datetime',
        'detected_at' => 'datetime',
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
