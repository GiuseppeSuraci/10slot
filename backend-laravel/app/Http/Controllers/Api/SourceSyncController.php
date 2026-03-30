<?php

namespace App\Http\Controllers\Api;

use App\Repositories\SourceSyncRunRepository;
use App\Services\Ingest\BackfillService;
use App\Services\Ingest\SourceSyncService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class SourceSyncController extends Controller
{
    public function __construct(
        private readonly SourceSyncRunRepository $sourceSyncRunRepository,
        private readonly SourceSyncService $sourceSyncService,
        private readonly BackfillService $backfillService,
    ) {
    }

    public function index(): JsonResponse
    {
        return response()->json($this->sourceSyncRunRepository->paginated());
    }

    public function show(string $id): JsonResponse
    {
        return response()->json(['data' => $this->sourceSyncRunRepository->findOrFail($id)]);
    }

    public function store(Request $request): JsonResponse
    {
        return $this->incremental($request);
    }

    public function incremental(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'data_source_id' => ['required', 'integer', 'exists:data_sources,id'],
            'force' => ['nullable', 'boolean'],
        ]);

        $result = $this->sourceSyncService->incremental(
            dataSourceId: (int) $validated['data_source_id'],
            force: (bool) ($validated['force'] ?? false),
            meta: ['origin' => 'api_incremental_sync'],
        );

        return response()->json($result, 202);
    }

    public function backfill(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'data_source_id' => ['required', 'integer', 'exists:data_sources,id'],
            'start_ts' => ['required', 'date'],
            'end_ts' => ['required', 'date', 'after_or_equal:start_ts'],
        ]);

        $result = $this->backfillService->backfill(
            (int) $validated['data_source_id'],
            (string) $validated['start_ts'],
            (string) $validated['end_ts'],
            ['origin' => 'api_backfill_sync'],
        );

        return response()->json($result, 202);
    }

    public function gapBackfill(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'data_source_id' => ['required', 'integer', 'exists:data_sources,id'],
            'gap_report_id' => ['nullable', 'string', 'exists:source_gap_reports,id'],
            'start_ts' => ['nullable', 'date'],
            'end_ts' => ['nullable', 'date'],
        ]);

        $result = $this->backfillService->gapBackfill(
            dataSourceId: (int) $validated['data_source_id'],
            gapReportId: $validated['gap_report_id'] ?? null,
            startTs: $validated['start_ts'] ?? null,
            endTs: $validated['end_ts'] ?? null,
            meta: ['origin' => 'api_gap_backfill_sync'],
        );

        return response()->json($result, 202);
    }

    public function discoverProgressivi(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'data_source_id' => ['required', 'integer', 'exists:data_sources,id'],
            'date' => ['required', 'string'],
        ]);

        $result = $this->sourceSyncService->discoverProgressivi(
            (int) $validated['data_source_id'],
            (string) $validated['date'],
        );

        return response()->json([
            'status' => 'completed',
            'data' => $result,
        ], 202);
    }
}
