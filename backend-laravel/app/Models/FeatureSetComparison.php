<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FeatureSetComparison extends Model
{
    use HasFactory;
    use HasUuids;

    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id', 'primary_feature_set_version_id', 'secondary_feature_set_version_id', 'comparison_scope', 'comparison_json',
    ];

    protected $casts = [
        'comparison_json' => 'array',
    ];

    public function primaryFeatureSetVersion(): BelongsTo
    {
        return $this->belongsTo(FeatureSetVersion::class, 'primary_feature_set_version_id');
    }

    public function secondaryFeatureSetVersion(): BelongsTo
    {
        return $this->belongsTo(FeatureSetVersion::class, 'secondary_feature_set_version_id');
    }
}
