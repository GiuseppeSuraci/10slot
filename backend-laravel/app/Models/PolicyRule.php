<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PolicyRule extends Model
{
    use HasFactory;
    use HasUuids;

    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'policy_group',
        'policy_key',
        'policy_value',
        'value_type',
        'description',
        'is_active',
    ];

    protected $casts = [
        'policy_value' => 'array',
        'is_active' => 'boolean',
    ];
}
