<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Draw extends Model
{
    use HasFactory;

    protected $fillable = [
        'ingest_run_id',
        'data_source_id',
        'draw_ts',
        'draw_date',
        'draw_time',
        'official_progressivo_giornaliero',
        'max_progressivo_giornaliero',
        'local_progressive_index',
        'numbers_json',
        'numbers_sorted_json',
        'overtime_numbers_json',
        'overtime_numbers_count',
        'numbers_count',
        'special_number',
        'double_special_number',
        'gong_number',
        'is_special_contest',
        'row_checksum',
        'source_name',
        'source_payload_json',
        'ingest_status',
        'validation_status',
        'is_valid',
    ];

    protected $casts = [
        'draw_ts' => 'datetime',
        'draw_date' => 'date',
        'numbers_json' => 'array',
        'numbers_sorted_json' => 'array',
        'overtime_numbers_json' => 'array',
        'source_payload_json' => 'array',
        'is_special_contest' => 'boolean',
        'is_valid' => 'boolean',
    ];

    public function ingestRun(): BelongsTo
    {
        return $this->belongsTo(IngestRun::class);
    }

    public function numbers(): HasMany
    {
        return $this->hasMany(DrawNumber::class);
    }

    public function featureValues(): HasMany
    {
        return $this->hasMany(FeatureValue::class);
    }
}
