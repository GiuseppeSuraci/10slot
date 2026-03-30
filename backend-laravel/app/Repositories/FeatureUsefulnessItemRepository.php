<?php

namespace App\Repositories;

use App\Models\FeatureUsefulnessItem;

class FeatureUsefulnessItemRepository
{
    public function persistMany(array $rows): void
    {
        $serializedRows = array_map(static function (array $row): array {
            $row['summary_json'] = isset($row['summary_json']) ? json_encode($row['summary_json'], JSON_THROW_ON_ERROR) : null;

            return $row;
        }, $rows);

        foreach (array_chunk($serializedRows, 500) as $chunk) {
            FeatureUsefulnessItem::query()->insert($chunk);
        }
    }
}
