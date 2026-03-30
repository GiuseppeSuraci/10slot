<?php

namespace Database\Seeders;

use App\Models\DataSource;
use Illuminate\Database\Seeder;

class DataSourceSeeder extends Seeder
{
    public function run(): void
    {
        DataSource::query()->updateOrCreate(
            ['code' => 'local_demo_json'],
            [
                'name' => 'Local Demo JSON Importer',
                'source_type' => 'local_json',
                'base_url' => null,
                'parse_config' => ['format' => 'json'],
                'is_active' => true,
            ]
        );

        DataSource::query()->updateOrCreate(
            ['code' => 'local_demo_csv'],
            [
                'name' => 'Local Demo CSV Importer',
                'source_type' => 'local_csv',
                'base_url' => null,
                'parse_config' => ['format' => 'csv'],
                'is_active' => true,
            ]
        );

        DataSource::query()->updateOrCreate(
            ['code' => 'official_10elotto_v1'],
            [
                'name' => 'Official 10eLotto Configured Source',
                'source_type' => 'official_http_json',
                'base_url' => 'http://nginx/api/dev-official-source',
                'auth_config' => [
                    'type' => 'none',
                ],
                'parse_config' => [
                    'strategy' => 'json_draws_v1',
                    'health_path' => 'health',
                    'range_path' => 'draws',
                    'latest_path' => 'draws/latest',
                    'bootstrap_start_ts' => '2026-03-29T10:00:00+01:00',
                    'timeout_seconds' => 10,
                    'retry_times' => 2,
                    'reliability_level' => 'mock',
                ],
                'is_active' => false,
            ]
        );

        DataSource::query()->updateOrCreate(
            ['code' => 'official_10elotto_json_v1'],
            [
                'name' => 'Official 10eLotto JSON POST Technical Source',
                'source_type' => 'official_web_json',
                'base_url' => 'https://www.lotto-italia.it/del/estrazioni-e-vincite/10-e-lotto-estrazioni-ogni-5.json',
                'auth_config' => [
                    'type' => 'none',
                ],
                'parse_config' => [
                    'adapter' => 'official_json_post',
                    'parser_strategy' => 'lotto_italia_ogni5_json_v1',
                    'base_url' => 'https://www.lotto-italia.it/del/estrazioni-e-vincite/10-e-lotto-estrazioni-ogni-5.json',
                    'http_method' => 'POST',
                    'timeout_seconds' => 15,
                    'retry_attempts' => 3,
                    'retry_backoff_ms' => 500,
                    'headers' => [
                        'Content-Type' => 'application/json',
                        'Accept' => 'application/json',
                        'User-Agent' => 'TenLotto5MQuantEngine/1.0',
                    ],
                    'date_format' => 'Ymd',
                    'progressivo_min' => 1,
                    'progressivo_max' => 288,
                    'stop_after_consecutive_empty' => 3,
                    'max_progressivi_per_run' => 24,
                    'historical_backfill_max_days_per_run' => 30,
                    'historical_backfill_stop_after_empty_days' => 7,
                    'store_response_debug' => false,
                    'bootstrap_start_ts' => '2026-03-29T00:00:00+01:00',
                    'reliability_level' => 'semi_official',
                ],
                'is_active' => true,
            ]
        );
    }
}
