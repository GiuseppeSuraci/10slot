<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FeatureUsefulnessRun extends Model
{
    use HasFactory;
    use HasUuids;

    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id', 'feature_set_version_id', 'source_training_run_id', 'source_backtest_run_id',
        'status', 'method', 'summary_json',
    ];

    protected $casts = [
        'summary_json' => 'array',
    ];

    public function featureSetVersion(): BelongsTo
    {
        return $this->belongsTo(FeatureSetVersion::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(FeatureUsefulnessItem::class);
    }
}
