<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SystemSetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'group_key',
        'setting_key',
        'setting_value',
        'value_type',
        'is_secret',
        'description',
        'updated_by',
    ];

    protected $casts = [
        'setting_value' => 'array',
        'is_secret' => 'boolean',
    ];
}
