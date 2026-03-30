<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class HealthApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_health_endpoint_returns_ok(): void
    {
        $response = $this->getJson('/api/health');

        $response->assertOk()
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('service', 'laravel-orchestrator');
    }

    public function test_dependencies_endpoint_returns_dependency_statuses(): void
    {
        Http::fake([
            '*' => Http::response(['status' => 'ok'], 200),
        ]);

        $response = $this->getJson('/api/health/dependencies');

        $response->assertOk()
            ->assertJsonStructure([
                'status',
                'dependencies' => ['database', 'redis', 'quant_service'],
            ]);
    }
}
