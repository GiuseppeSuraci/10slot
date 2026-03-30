<?php

namespace Database\Seeders;

use App\Models\SystemSetting;
use Illuminate\Database\Seeder;

class SystemSettingSeeder extends Seeder
{
    public function run(): void
    {
        SystemSetting::query()->updateOrCreate(
            ['group_key' => 'ingest', 'setting_key' => 'default_timezone'],
            [
                'setting_value' => ['value' => 'Europe/Rome'],
                'value_type' => 'string',
                'description' => 'Default timezone for draw normalization',
            ]
        );

        SystemSetting::query()->updateOrCreate(
            ['group_key' => 'contracts', 'setting_key' => 'quant_contract_version'],
            [
                'setting_value' => ['value' => 'v1'],
                'value_type' => 'string',
                'description' => 'Active Laravel to Quant Service contract version',
            ]
        );

        foreach ([
            'expected_draw_interval_minutes' => 5,
            'retention_days_orchestration_logs' => 30,
            'retention_days_monitor_events' => 30,
            'retention_days_run_reports_noncritical' => 60,
        ] as $settingKey => $value) {
            SystemSetting::query()->updateOrCreate(
                ['group_key' => 'ingest', 'setting_key' => $settingKey],
                [
                    'setting_value' => ['value' => $value],
                    'value_type' => 'integer',
                    'description' => 'Phase 11 ingest/system retention configuration',
                ]
            );
        }
    }
}
