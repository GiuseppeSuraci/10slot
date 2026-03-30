<?php

namespace App\Http\Controllers\Api;

use App\Repositories\DataSourceHealthCheckRepository;
use App\Repositories\DataSourceRepository;
use App\Repositories\SourceSyncCheckpointRepository;
use App\Repositories\SourceSyncRunRepository;
use App\Services\Ingest\SourceHealthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class DataSourceController extends Controller
{
    public function __construct(
        private readonly DataSourceRepository $dataSourceRepository,
        private readonly SourceHealthService $sourceHealthService,
        private readonly DataSourceHealthCheckRepository $dataSourceHealthCheckRepository,
        private readonly SourceSyncCheckpointRepository $sourceSyncCheckpointRepository,
        private readonly SourceSyncRunRepository $sourceSyncRunRepository,
    ) {
    }

    public function index(): JsonResponse
    {
        $sources = $this->dataSourceRepository->allActive()->map(function ($source) {
            $health = $this->dataSourceHealthCheckRepository->latestForSource($source->id);
            $checkpoint = $this->sourceSyncCheckpointRepository->findBySourceAndType($source->id, 'incremental_sync');
            $latestSync = $this->sourceSyncRunRepository->latestForSource($source->id);
            $parserStatus = $this->sourceHealthService->parserStatus($source);

            return [
                'id' => $source->id,
                'code' => $source->code,
                'name' => $source->name,
                'source_type' => $source->source_type,
                'base_url' => $source->base_url,
                'parse_config' => $source->parse_config,
                'latest_health' => $health,
                'latest_checkpoint' => $checkpoint,
                'latest_sync' => $latestSync,
                'parser_status' => $parserStatus,
            ];
        });

        return response()->json(['data' => $sources]);
    }

    public function show(int $id): JsonResponse
    {
        $source = $this->dataSourceRepository->findByIdOrFail($id);

        return response()->json([
            'data' => [
                'source' => $source,
                'latest_health' => $this->dataSourceHealthCheckRepository->latestForSource($source->id),
                'latest_checkpoint' => $this->sourceSyncCheckpointRepository->findBySourceAndType($source->id, 'incremental_sync'),
                'latest_sync' => $this->sourceSyncRunRepository->latestForSource($source->id),
                'parser_status' => $this->sourceHealthService->parserStatus($source),
            ],
        ]);
    }

    public function healthCheck(int $id, Request $request): JsonResponse
    {
        $source = $this->dataSourceRepository->findByIdOrFail($id);
        $health = $this->sourceHealthService->check($source);

        return response()->json([
            'status' => 'completed',
            'data' => $health,
        ], 202);
    }

    public function probeJson(int $id): JsonResponse
    {
        $source = $this->dataSourceRepository->findByIdOrFail($id);

        return response()->json([
            'status' => 'completed',
            'data' => $this->sourceHealthService->probeJson($source),
        ], 202);
    }

    public function parserStatus(int $id): JsonResponse
    {
        $source = $this->dataSourceRepository->findByIdOrFail($id);

        return response()->json([
            'data' => $this->sourceHealthService->parserStatus($source),
        ]);
    }
}
