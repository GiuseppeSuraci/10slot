<?php

namespace App\Repositories;

use App\Models\Draw;

class DrawRepository
{
    public function count(): int
    {
        return Draw::query()->count();
    }

    public function findByTimestampOrChecksumOrOfficialProgressivo(string $drawTimestamp, string $rowChecksum, ?string $drawDate = null, ?int $officialProgressivo = null): ?Draw
    {
        return Draw::query()
            ->where('draw_ts', $drawTimestamp)
            ->orWhere('row_checksum', $rowChecksum)
            ->when(
                $drawDate !== null && $officialProgressivo !== null,
                fn ($query) => $query->orWhere(fn ($nested) => $nested
                    ->whereDate('draw_date', $drawDate)
                    ->where('official_progressivo_giornaliero', $officialProgressivo))
            )
            ->first();
    }

    public function maxLocalProgressiveIndex(): int
    {
        return (int) (Draw::query()->max('local_progressive_index') ?? 0);
    }

    public function latestOfficialProgressivoForDate(int $dataSourceId, string $drawDate): ?int
    {
        return Draw::query()
            ->where('data_source_id', $dataSourceId)
            ->whereDate('draw_date', $drawDate)
            ->max('official_progressivo_giornaliero');
    }

    public function earliestDrawDateForSource(int $dataSourceId): ?string
    {
        return Draw::query()
            ->where('data_source_id', $dataSourceId)
            ->orderBy('draw_date')
            ->value('draw_date');
    }
}
