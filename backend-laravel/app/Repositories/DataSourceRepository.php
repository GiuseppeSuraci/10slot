<?php

namespace App\Repositories;

use App\Models\DataSource;

class DataSourceRepository
{
    public function allActive()
    {
        return DataSource::query()->where('is_active', true)->orderBy('id')->get();
    }

    public function findByIdOrFail(int $id): DataSource
    {
        return DataSource::query()->where('is_active', true)->findOrFail($id);
    }

    public function findByCodeOrFail(string $code): DataSource
    {
        return DataSource::query()
            ->where('code', $code)
            ->where('is_active', true)
            ->firstOrFail();
    }
}
