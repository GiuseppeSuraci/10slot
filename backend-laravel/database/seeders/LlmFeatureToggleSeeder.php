<?php

namespace Database\Seeders;

use App\Models\LlmFeatureToggle;
use Illuminate\Database\Seeder;

class LlmFeatureToggleSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['feature_code' => 'reports_summary', 'name' => 'Reports Summary'],
            ['feature_code' => 'run_explanations', 'name' => 'Run Explanations'],
            ['feature_code' => 'dashboard_commentary', 'name' => 'Dashboard Commentary'],
        ] as $toggle) {
            LlmFeatureToggle::query()->updateOrCreate(
                ['feature_code' => $toggle['feature_code']],
                [
                    'name' => $toggle['name'],
                    'is_enabled' => false,
                    'config' => ['mode' => 'disabled_by_default'],
                ]
            );
        }
    }
}
