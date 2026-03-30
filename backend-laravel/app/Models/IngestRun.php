<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class IngestRun extends Model
{
    use HasFactory;
    use HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'data_source_id',
        'run_type',
        'started_at',
        'finished_at',
        'status',
        'requested_range_start',
        'requested_range_end',
        'fetched_count',
        'inserted_count',
        'updated_count',
        'rejected_count',
        'error_summary',
        'payload_checksum',
        'meta',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
        'requested_range_start' => 'datetime',
        'requested_range_end' => 'datetime',
        'meta' => 'array',
    ];

    public function dataSource(): BelongsTo
    {
        return $this->belongsTo(DataSource::class);
    }

    public function draws(): HasMany
    {
        return $this->hasMany(Draw::class);
    }
}
