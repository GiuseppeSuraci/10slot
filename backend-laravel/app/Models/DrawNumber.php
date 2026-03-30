<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DrawNumber extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'draw_id',
        'number_group',
        'number',
        'position',
        'is_sorted',
        'created_at',
    ];

    protected $casts = [
        'is_sorted' => 'boolean',
        'created_at' => 'datetime',
    ];

    public function draw(): BelongsTo
    {
        return $this->belongsTo(Draw::class);
    }
}
