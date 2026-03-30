<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DataSource extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'source_type',
        'base_url',
        'auth_config',
        'parse_config',
        'is_active',
    ];

    protected $casts = [
        'auth_config' => 'array',
        'parse_config' => 'array',
        'is_active' => 'boolean',
    ];

    public function ingestRuns(): HasMany
    {
        return $this->hasMany(IngestRun::class);
    }

    public function featureBuildRuns(): HasMany
    {
        return $this->hasMany(FeatureBuildRun::class);
    }

    public function sourceSyncRuns(): HasMany
    {
        return $this->hasMany(SourceSyncRun::class);
    }

    public function sourceSyncCheckpoints(): HasMany
    {
        return $this->hasMany(SourceSyncCheckpoint::class);
    }

    public function healthChecks(): HasMany
    {
        return $this->hasMany(DataSourceHealthCheck::class);
    }
}
