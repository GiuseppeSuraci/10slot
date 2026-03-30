<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LlmProvider extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'provider_type',
        'base_url',
        'auth_config',
        'status',
    ];

    protected $casts = [
        'auth_config' => 'array',
    ];

    public function models(): HasMany
    {
        return $this->hasMany(LlmModel::class);
    }
}
