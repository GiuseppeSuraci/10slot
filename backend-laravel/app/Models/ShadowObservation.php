<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShadowObservation extends Model
{
    use HasFactory;
    use HasUuids;

    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'shadow_run_id',
        'observed_draw_id',
        'observed_at',
        'active_payload_json',
        'candidate_payload_json',
        'comparison_json',
    ];

    protected $casts = [
        'observed_at' => 'datetime',
        'active_payload_json' => 'array',
        'candidate_payload_json' => 'array',
        'comparison_json' => 'array',
    ];

    public function shadowRun(): BelongsTo
    {
        return $this->belongsTo(ShadowRun::class);
    }

    public function observedDraw(): BelongsTo
    {
        return $this->belongsTo(Draw::class, 'observed_draw_id');
    }
}
