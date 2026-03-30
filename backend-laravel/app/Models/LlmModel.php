<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LlmModel extends Model
{
    use HasFactory;

    protected $fillable = [
        'llm_provider_id',
        'code',
        'name',
        'context_window',
        'supports_json',
        'supports_tools',
        'status',
    ];

    protected $casts = [
        'supports_json' => 'boolean',
        'supports_tools' => 'boolean',
    ];

    public function provider(): BelongsTo
    {
        return $this->belongsTo(LlmProvider::class, 'llm_provider_id');
    }
}
