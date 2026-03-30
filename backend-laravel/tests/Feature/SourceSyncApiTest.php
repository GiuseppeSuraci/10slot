<?php

namespace Tests\Feature;

use App\Models\DataSource;
use App\Models\DataSourceHealthCheck;
use App\Models\DataQualityIssue;
use App\Models\Draw;
use App\Models\SourceGapReport;
use App\Models\SourceSyncCheckpoint;
use App\Services\Governance\ScheduledJobService;
use App\Services\Ingest\SourceSyncService;
use Carbon\CarbonImmutable;
use Database\Seeders\DataSourceSeeder;
use Database\Seeders\SystemSettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SourceSyncApiTest extends TestCase
{
    use RefreshDatabase;

    protected DataSource $officialSource;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DataSourceSeeder::class);
        $this->seed(SystemSettingSeeder::class);
        $this->officialSource = DataSource::query()->where('code', 'official_10elotto_json_v1')->firstOrFail();
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-03-30 02:10:00', 'Europe/Rome'));
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    public function test_registration_source_official_json_post(): void
    {
        $this->assertSame('official_web_json', $this->officialSource->source_type);
        $this->assertSame('official_json_post', $this->officialSource->parse_config['adapter']);
        $this->assertSame(288, $this->officialSource->parse_config['progressivo_max']);
    }

    public function test_json_probe_succeeds(): void
    {
        $this->fakeJsonPostSourceForDate('20260330', [1 => $this->validJsonResponse('20260330', 1, '2026-03-30T00:05:00+02:00')]);

        $this->postJson('/api/data-sources/'.$this->officialSource->id.'/probe-json')
            ->assertStatus(202)
            ->assertJsonPath('data.availability', 'online')
            ->assertJsonPath('data.parser_version', 'lotto_italia_ogni5_json_v1')
            ->assertJsonPath('data.compatibility_score', 1);
    }

    public function test_discover_progressivi(): void
    {
        $this->fakeJsonPostSourceForDate('20260330', [
            1 => $this->validJsonResponse('20260330', 1, '2026-03-30T00:05:00+02:00'),
            2 => $this->validJsonResponse('20260330', 2, '2026-03-30T00:10:00+02:00'),
            3 => $this->validJsonResponse('20260330', 3, '2026-03-30T00:15:00+02:00'),
        ]);

        $this->postJson('/api/source-sync-runs/discover-progressivi', [
            'data_source_id' => $this->officialSource->id,
            'date' => '2026-03-30',
        ])
            ->assertStatus(202)
            ->assertJsonPath('data.valid_progressivi.0', 1)
            ->assertJsonPath('data.valid_progressivi.2', 3)
            ->assertJsonPath('data.stop_reason', 'consecutive_empty_threshold_reached');
    }

    public function test_if_today_has_no_draws_it_starts_from_progressivo_one(): void
    {
        $this->fakeJsonPostSourceForDate('20260330', [
            1 => $this->validJsonResponse('20260330', 1, '2026-03-30T00:05:00+02:00'),
        ]);

        $this->postJson('/api/source-sync-runs/incremental', [
            'data_source_id' => $this->officialSource->id,
        ])->assertStatus(202)
            ->assertJsonPath('summary.initial_official_progressivo', 1)
            ->assertJsonPath('summary.successful_official_progressivi.0', 1);
    }

    public function test_if_today_has_last_official_progressivo_it_starts_from_plus_one(): void
    {
        $this->createExistingDraw('2026-03-30T00:10:00+02:00', 2);
        $this->fakeJsonPostSourceForDate('20260330', [
            3 => $this->validJsonResponse('20260330', 3, '2026-03-30T00:15:00+02:00'),
            4 => $this->validJsonResponse('20260330', 4, '2026-03-30T00:20:00+02:00'),
        ]);

        $this->postJson('/api/source-sync-runs/incremental', [
            'data_source_id' => $this->officialSource->id,
        ])->assertStatus(202)
            ->assertJsonPath('summary.initial_official_progressivo', 3)
            ->assertJsonPath('summary.successful_official_progressivi.0', 3);
    }

    public function test_incremental_sync_updates_checkpoint(): void
    {
        $this->fakeJsonPostSourceForDate('20260330', [
            1 => $this->validJsonResponse('20260330', 1, '2026-03-30T00:05:00+02:00'),
            2 => $this->validJsonResponse('20260330', 2, '2026-03-30T00:10:00+02:00'),
        ]);

        $this->postJson('/api/source-sync-runs/incremental', [
            'data_source_id' => $this->officialSource->id,
        ])->assertStatus(202)
            ->assertJsonPath('summary.inserted_count', 2)
            ->assertJsonPath('summary.final_official_progressivo_attempted', 5)
            ->assertJsonPath('summary.stop_reason', 'max_empty_reached');

        $checkpoint = SourceSyncCheckpoint::query()->firstOrFail();
        $this->assertSame('incremental_sync', $checkpoint->checkpoint_type);
        $this->assertSame('2026-03-29T22:10:00.000000Z', $checkpoint->last_synced_ts?->toJSON());
    }

    public function test_if_next_progressivo_does_not_exist_yet_it_stops_without_error(): void
    {
        $this->createExistingDraw('2026-03-30T00:10:00+02:00', 2);
        $this->fakeJsonPostSourceForDate('20260330', []);

        $this->postJson('/api/source-sync-runs/incremental', [
            'data_source_id' => $this->officialSource->id,
        ])->assertStatus(202)
            ->assertJsonPath('status', 'completed')
            ->assertJsonPath('summary.inserted_count', 0)
            ->assertJsonPath('summary.stop_reason', 'no_new_draw');
    }

    public function test_if_multiple_new_progressivi_exist_it_saves_all_of_them(): void
    {
        $this->createExistingDraw('2026-03-30T00:10:00+02:00', 2);
        $this->fakeJsonPostSourceForDate('20260330', [
            3 => $this->validJsonResponse('20260330', 3, '2026-03-30T00:15:00+02:00'),
            4 => $this->validJsonResponse('20260330', 4, '2026-03-30T00:20:00+02:00'),
            5 => $this->validJsonResponse('20260330', 5, '2026-03-30T00:25:00+02:00'),
        ]);

        $this->postJson('/api/source-sync-runs/incremental', [
            'data_source_id' => $this->officialSource->id,
        ])->assertStatus(202)
            ->assertJsonPath('summary.inserted_count', 3)
            ->assertJsonPath('summary.successful_official_progressivi', [3, 4, 5]);
    }

    public function test_change_of_day_restarts_progressivo_from_one(): void
    {
        $this->createExistingDraw('2026-03-29T23:55:00+02:00', 288, '2026-03-29');
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-03-30 02:10:00', 'Europe/Rome'));

        $this->fakeJsonPostSourceForDate('20260330', [
            1 => $this->validJsonResponse('20260330', 1, '2026-03-30T00:05:00+02:00'),
        ]);

        $this->postJson('/api/source-sync-runs/incremental', [
            'data_source_id' => $this->officialSource->id,
        ])->assertStatus(202)
            ->assertJsonPath('summary.initial_official_progressivo', 1);
    }

    public function test_incremental_sync_never_exceeds_288(): void
    {
        $this->createExistingDraw('2026-03-30T23:55:00+02:00', 288);

        Http::fake([
            'https://www.lotto-italia.it/del/estrazioni-e-vincite/10-e-lotto-estrazioni-ogni-5.json' => function () {
                $this->fail('The adapter should not request progressivo > 288.');
            },
        ]);

        $this->postJson('/api/source-sync-runs/incremental', [
            'data_source_id' => $this->officialSource->id,
        ])->assertStatus(202)
            ->assertJsonPath('summary.initial_official_progressivo', 289)
            ->assertJsonPath('summary.stop_reason', 'max_progressivo_reached');
    }

    public function test_draw_is_saved_with_full_official_payload_fields_and_overtime_numbers(): void
    {
        $this->fakeJsonPostSourceForDate('20260330', [
            1 => $this->validJsonResponse('20260330', 1, '2026-03-30T00:05:00+02:00'),
        ]);

        $this->postJson('/api/source-sync-runs/incremental', [
            'data_source_id' => $this->officialSource->id,
        ])->assertStatus(202);

        $draw = Draw::query()->firstOrFail();
        $this->assertSame(1, $draw->official_progressivo_giornaliero);
        $this->assertCount(15, $draw->overtime_numbers_json ?? []);
        $this->assertSame(15, $draw->overtime_numbers_count);
        $this->assertSame(36, $draw->special_number);
        $this->assertSame(37, $draw->double_special_number);
        $this->assertNull($draw->gong_number);
        $this->assertFalse($draw->is_special_contest);
        $this->assertDatabaseCount('draw_numbers', 35);
        $this->assertDatabaseHas('draw_numbers', ['draw_id' => $draw->id, 'number_group' => 'main', 'position' => 1, 'number' => 1]);
        $this->assertDatabaseHas('draw_numbers', ['draw_id' => $draw->id, 'number_group' => 'overtime', 'position' => 1, 'number' => 21]);
    }

    public function test_unique_draw_date_official_progressivo_works_via_duplicate_skip(): void
    {
        $this->createExistingDraw('2026-03-30T00:05:00+02:00', 1);
        $this->fakeJsonPostSourceForDate('20260330', [
            1 => $this->validJsonResponse('20260330', 1, '2026-03-30T00:05:00+02:00'),
        ]);

        $this->postJson('/api/source-sync-runs/backfill', [
            'data_source_id' => $this->officialSource->id,
            'start_ts' => '2026-03-30T00:05:00+02:00',
            'end_ts' => '2026-03-30T00:05:00+02:00',
        ])->assertStatus(202)
            ->assertJsonPath('summary.duplicate_count', 1);

        $this->assertSame(1, Draw::query()->count());
    }

    public function test_gap_detection_creates_gap_issue(): void
    {
        $this->fakeJsonPostSourceForDate('20260330', [
            1 => $this->validJsonResponse('20260330', 1, '2026-03-30T00:05:00+02:00'),
            3 => $this->validJsonResponse('20260330', 3, '2026-03-30T00:15:00+02:00'),
        ]);

        $this->postJson('/api/source-sync-runs/backfill', [
            'data_source_id' => $this->officialSource->id,
            'start_ts' => '2026-03-30T00:05:00+02:00',
            'end_ts' => '2026-03-30T00:15:00+02:00',
        ])->assertStatus(202);

        $this->assertDatabaseHas('data_quality_issues', ['issue_type' => 'gap_detection']);
        $this->assertDatabaseCount('source_gap_reports', 1);
    }

    public function test_invalid_overtime_count_fails_validation(): void
    {
        $this->fakeJsonPostSourceForDate('20260330', [
            1 => $this->validJsonResponse('20260330', 1, '2026-03-30T00:05:00+02:00', overtimeCount: 14),
        ]);

        $this->postJson('/api/source-sync-runs/incremental', [
            'data_source_id' => $this->officialSource->id,
        ])->assertStatus(202)
            ->assertJsonPath('summary.rejected_count', 1);
    }

    public function test_progressivo_greater_than_288_fails_validation(): void
    {
        $this->fakeJsonPostSourceForDate('20260330', [
            1 => $this->validJsonResponse('20260330', 289, '2026-03-30T00:05:00+02:00'),
        ]);

        $this->postJson('/api/source-sync-runs/backfill', [
            'data_source_id' => $this->officialSource->id,
            'start_ts' => '2026-03-30T00:05:00+02:00',
            'end_ts' => '2026-03-30T00:05:00+02:00',
        ])->assertStatus(202)
            ->assertJsonPath('summary.rejected_count', 1);
    }

    public function test_special_number_out_of_range_fails_validation(): void
    {
        $this->fakeJsonPostSourceForDate('20260330', [
            1 => $this->validJsonResponse('20260330', 1, '2026-03-30T00:05:00+02:00', specialNumber: 99),
        ]);

        $this->postJson('/api/source-sync-runs/incremental', [
            'data_source_id' => $this->officialSource->id,
        ])->assertStatus(202)
            ->assertJsonPath('summary.rejected_count', 1);
    }

    public function test_parse_failure_creates_quality_issue(): void
    {
        $this->fakeJsonPostSourceForDate('20260330', [
            1 => ['unexpected' => 'shape'],
        ]);

        $this->postJson('/api/source-sync-runs/backfill', [
            'data_source_id' => $this->officialSource->id,
            'start_ts' => '2026-03-30T00:05:00+02:00',
            'end_ts' => '2026-03-30T00:05:00+02:00',
        ])->assertStatus(202);

        $this->assertDatabaseHas('data_quality_issues', ['issue_type' => 'format_changed']);
    }

    public function test_format_changed_returns_degraded_parser_status(): void
    {
        Http::fake([
            'https://www.lotto-italia.it/del/estrazioni-e-vincite/10-e-lotto-estrazioni-ogni-5.json' => Http::response('<html>changed</html>', 200),
        ]);

        $this->postJson('/api/data-sources/'.$this->officialSource->id.'/probe-json')
            ->assertStatus(202)
            ->assertJsonPath('data.availability', 'format_changed');

        $this->getJson('/api/data-sources/'.$this->officialSource->id.'/parser-status')
            ->assertOk()
            ->assertJsonPath('data.health_status', 'format_changed');
    }

    public function test_source_health_check_persists_status(): void
    {
        $this->fakeJsonPostSourceForDate('20260330', [1 => $this->validJsonResponse('20260330', 1, '2026-03-30T00:05:00+02:00')]);

        $this->postJson('/api/data-sources/'.$this->officialSource->id.'/health-check')
            ->assertStatus(202)
            ->assertJsonPath('data.status', 'online');

        $this->assertDatabaseCount('data_source_health_checks', 1);
        $this->assertSame('online', DataSourceHealthCheck::query()->firstOrFail()->status);
    }

    public function test_sync_gap_backfill_and_quality_summary_endpoints_work(): void
    {
        $this->fakeJsonPostSourceForDate('20260330', [
            1 => $this->validJsonResponse('20260330', 1, '2026-03-30T00:05:00+02:00'),
            3 => $this->validJsonResponse('20260330', 3, '2026-03-30T00:15:00+02:00'),
        ]);

        $this->postJson('/api/source-sync-runs/backfill', [
            'data_source_id' => $this->officialSource->id,
            'start_ts' => '2026-03-30T00:05:00+02:00',
            'end_ts' => '2026-03-30T00:15:00+02:00',
        ])->assertStatus(202);

        $gapReport = SourceGapReport::query()->firstOrFail();

        $this->fakeJsonPostSourceForDate('20260330', [
            2 => $this->validJsonResponse('20260330', 2, '2026-03-30T00:10:00+02:00'),
        ]);

        $this->postJson('/api/source-sync-runs/gap-backfill', [
            'data_source_id' => $this->officialSource->id,
            'gap_report_id' => $gapReport->id,
        ])->assertStatus(202);

        $this->getJson('/api/data-quality/summary')
            ->assertOk()
            ->assertJsonPath('data.latest_sync_summary.parser_version', 'lotto_italia_ogni5_json_v1');
    }

    public function test_official_incremental_sync_job_is_scheduled_every_two_minutes(): void
    {
        $this->assertSame('*/2 * * * *', app(ScheduledJobService::class)->defaults()['official_incremental_sync']['schedule_expression']);
    }

    public function test_historical_backfill_job_is_registered_and_disabled_by_default(): void
    {
        $job = app(ScheduledJobService::class)->all()->firstWhere('job_key', 'official_historical_backfill');

        $this->assertNotNull($job);
        $this->assertSame('20 4 * * *', $job->schedule_expression);
        $this->assertFalse($job->is_enabled);
    }

    public function test_backward_historical_backfill_scans_previous_days_until_empty_threshold(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-03-30 03:10:00', 'Europe/Rome'));

        $this->createExistingDraw('2026-03-30T00:10:00+02:00', 2, '2026-03-30');

        $this->fakeJsonPostSource(function (Request $request) {
            $payload = $request->data();
            $requestedDate = $payload['data'] ?? null;
            $progressivo = (int) ($payload['progressivoGiornaliero'] ?? 0);

            if ($requestedDate === '20260329' && $progressivo === 1) {
                return Http::response($this->validJsonResponse('20260329', 1, '2026-03-29T00:05:00+01:00'), 200);
            }

            return Http::response($this->emptyJsonResponse(), 200);
        });

        $result = app(SourceSyncService::class)->backfillHistoricalUntilUnavailable($this->officialSource->id, [
            'origin' => 'phpunit_backward_backfill',
        ]);

        $this->assertSame('completed', $result['status']);
        $this->assertSame('2026-03-29', $result['initial_backfill_date']);
        $this->assertSame('max_empty_days_reached', $result['stop_reason']);
        $this->assertContains('2026-03-29', $result['days_with_data']);
        $this->assertContains('2026-03-28', $result['days_without_data']);
        $this->assertGreaterThanOrEqual(1, $result['inserted_total']);
        $this->assertDatabaseHas('draws', [
            'data_source_id' => $this->officialSource->id,
            'draw_date' => '2026-03-29',
            'official_progressivo_giornaliero' => 1,
        ]);
    }

    /**
     * @param  array<int, array<string, mixed>>  $responses
     */
    private function fakeJsonPostSourceForDate(string $date, array $responses): void
    {
        $this->fakeJsonPostSource(function (Request $request) use ($date, $responses) {
            $payload = $request->data();
            $requestedDate = $payload['data'] ?? null;
            $progressivo = (int) ($payload['progressivoGiornaliero'] ?? 0);

            if ($requestedDate !== $date) {
                return Http::response($this->emptyJsonResponse(), 200);
            }

            if (array_key_exists($progressivo, $responses)) {
                return Http::response($responses[$progressivo], 200);
            }

            return Http::response($this->emptyJsonResponse(), 200);
        });
    }

    /**
     * @param  callable(Request):\Illuminate\Http\Client\Response  $callback
     */
    private function fakeJsonPostSource(callable $callback): void
    {
        Http::fake([
            'https://www.lotto-italia.it/del/estrazioni-e-vincite/10-e-lotto-estrazioni-ogni-5.json' => $callback,
        ]);
    }

    private function createExistingDraw(string $timestamp, int $officialProgressivo, ?string $drawDate = null): Draw
    {
        $drawAt = CarbonImmutable::parse($timestamp);

        return Draw::query()->create([
            'data_source_id' => $this->officialSource->id,
            'draw_ts' => $drawAt,
            'draw_date' => $drawDate ?? $drawAt->toDateString(),
            'draw_time' => $drawAt->format('H:i:s'),
            'official_progressivo_giornaliero' => $officialProgressivo,
            'local_progressive_index' => $officialProgressivo,
            'numbers_json' => range(1, 20),
            'numbers_sorted_json' => range(1, 20),
            'overtime_numbers_json' => range(21, 35),
            'overtime_numbers_count' => 15,
            'numbers_count' => 20,
            'special_number' => 36,
            'double_special_number' => 37,
            'gong_number' => null,
            'is_special_contest' => false,
            'row_checksum' => hash('sha256', sprintf('existing-%s-%d', $drawAt->toIso8601String(), $officialProgressivo)),
            'source_name' => 'phpunit',
            'source_payload_json' => ['official_progressivo_giornaliero' => $officialProgressivo],
            'ingest_status' => 'completed',
            'validation_status' => 'valid',
            'is_valid' => true,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validJsonResponse(string $date, int $progressivo, string $timestamp, int $overtimeCount = 15, ?int $specialNumber = 36): array
    {
        $epochMillis = CarbonImmutable::parse($timestamp)->utc()->timestamp * 1000;

        return [
            'data' => $epochMillis,
            'progressivoGiornaliero' => $progressivo,
            'massimoProgressivoGiornaliero' => 288,
            'numeriEstratti' => array_map(static fn (int $value) => (string) $value, range(1, 20)),
            'numeriEstrattiOvertime' => array_map(static fn (int $value) => (string) $value, range(21, 20 + $overtimeCount)),
            'numeroSpeciale' => $specialNumber,
            'doppioNumeroSpeciale' => 37,
            'numeroGongEstratto' => null,
            'concorsoSpeciale' => false,
            'dateString' => $date,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function emptyJsonResponse(): array
    {
        return [
            'data' => null,
            'progressivoGiornaliero' => 0,
            'numeriEstratti' => [],
            'numeriEstrattiOvertime' => [],
            'numeroSpeciale' => null,
            'doppioNumeroSpeciale' => null,
            'numeroGongEstratto' => null,
            'concorsoSpeciale' => false,
        ];
    }
}
