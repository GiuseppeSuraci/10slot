<?php

namespace Tests\Feature;

use App\Models\Draw;
use Database\Seeders\DataSourceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DrawIngestApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DataSourceSeeder::class);

        Http::fake([
            '*' => Http::response([
                'status' => 'ok',
                'payload' => ['valid' => true, 'errors' => []],
            ], 200),
        ]);
    }

    public function test_local_json_ingest_persists_draws_and_numbers(): void
    {
        $payload = json_decode(file_get_contents(base_path('tests/Fixtures/draws_batch.json')), true, 512, JSON_THROW_ON_ERROR);

        $response = $this->postJson('/api/ingest/draws/local-json', $payload);

        $response->assertStatus(202)
            ->assertJsonPath('summary.inserted_count', 2);

        $this->assertDatabaseCount('draws', 2);
        $this->assertDatabaseCount('draw_numbers', 40);
    }

    public function test_local_json_ingest_is_idempotent(): void
    {
        $payload = json_decode(file_get_contents(base_path('tests/Fixtures/draws_batch.json')), true, 512, JSON_THROW_ON_ERROR);

        $this->postJson('/api/ingest/draws/local-json', $payload)->assertStatus(202);
        $response = $this->postJson('/api/ingest/draws/local-json', $payload);

        $response->assertStatus(202)
            ->assertJsonPath('summary.inserted_count', 0)
            ->assertJsonPath('summary.duplicate_count', 2);

        $this->assertDatabaseCount('draws', 2);
    }

    public function test_invalid_payload_is_rejected_inside_run_summary(): void
    {
        $payload = json_decode(file_get_contents(base_path('tests/Fixtures/draws_batch.json')), true, 512, JSON_THROW_ON_ERROR);
        $payload['payload']['draws'][0]['numbers'] = [1, 1, 2];

        $response = $this->postJson('/api/ingest/draws/local-json', $payload);

        $response->assertStatus(202)
            ->assertJsonPath('summary.rejected_count', 1);
    }

    public function test_local_csv_ingest_works(): void
    {
        $response = $this->postJson('/api/ingest/draws/local-csv', [
            'contract_version' => 'v1',
            'request_id' => 'csv-request-001',
            'payload' => [
                'source_code' => 'local_demo_csv',
                'csv_content' => file_get_contents(base_path('tests/Fixtures/draws_batch.csv')),
            ],
            'meta' => ['origin' => 'phpunit'],
        ]);

        $response->assertStatus(202)
            ->assertJsonPath('summary.inserted_count', 1);
    }

    public function test_draws_endpoint_lists_saved_draws(): void
    {
        $payload = json_decode(file_get_contents(base_path('tests/Fixtures/draws_batch.json')), true, 512, JSON_THROW_ON_ERROR);
        $this->postJson('/api/ingest/draws/local-json', $payload)->assertStatus(202);

        $draw = Draw::query()->firstOrFail();

        $this->getJson('/api/draws')
            ->assertOk()
            ->assertJsonPath('total', 2);

        $this->getJson('/api/draws/'.$draw->id)
            ->assertOk()
            ->assertJsonPath('id', $draw->id);
    }
}
