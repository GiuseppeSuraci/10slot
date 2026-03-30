<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Benchmark extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'benchmark_type',
        'description',
        'params',
        'status',
        'is_default',
    ];

    protected $casts = [
        'params' => 'array',
        'is_default' => 'boolean',
    ];
}
