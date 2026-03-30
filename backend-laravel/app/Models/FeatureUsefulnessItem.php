<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FeatureUsefulnessItem extends Model
{
    use HasFactory;
    use HasUuids;

    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id', 'feature_usefulness_run_id', 'feature_name', 'feature_group', 'usefulness_score',
        'stability_score', 'redundancy_score', 'null_ratio', 'recommendation', 'summary_json',
    ];

    protected $casts = [
        'summary_json' => 'array',
        'usefulness_score' => 'float',
        'stability_score' => 'float',
        'redundancy_score' => 'float',
        'null_ratio' => 'float',
    ];

    public function usefulnessRun(): BelongsTo
    {
        return $this->belongsTo(FeatureUsefulnessRun::class, 'feature_usefulness_run_id');
    }
}
