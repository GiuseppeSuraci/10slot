<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LlmFeatureToggle extends Model
{
    use HasFactory;

    protected $fillable = [
        'feature_code',
        'name',
        'is_enabled',
        'provider_id',
        'model_id',
        'config',
    ];

    protected $casts = [
        'is_enabled' => 'boolean',
        'config' => 'array',
    ];
}
