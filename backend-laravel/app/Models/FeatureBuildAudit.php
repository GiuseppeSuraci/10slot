<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FeatureBuildAudit extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'feature_build_run_id',
        'action',
        'payload_json',
        'created_at',
    ];

    protected $casts = [
        'payload_json' => 'array',
        'created_at' => 'datetime',
    ];

    public function featureBuildRun(): BelongsTo
    {
        return $this->belongsTo(FeatureBuildRun::class);
    }
}
