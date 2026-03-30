<?php

namespace App\Http\Controllers\Api;

use App\Repositories\DataQualityIssueRepository;
use App\Repositories\SourceGapReportRepository;
use App\Services\Ingest\SourceSyncService;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;

class DataQualityController extends Controller
{
    public function __construct(
        private readonly DataQualityIssueRepository $dataQualityIssueRepository,
        private readonly SourceGapReportRepository $sourceGapReportRepository,
        private readonly SourceSyncService $sourceSyncService,
    ) {
    }

    public function issues(): JsonResponse
    {
        return response()->json($this->dataQualityIssueRepository->paginated());
    }

    public function showIssue(string $id): JsonResponse
    {
        return response()->json(['data' => $this->dataQualityIssueRepository->findOrFail($id)]);
    }

    public function summary(): JsonResponse
    {
        return response()->json(['data' => $this->sourceSyncService->qualitySummary()]);
    }

    public function gaps(): JsonResponse
    {
        return response()->json($this->sourceGapReportRepository->listLatest());
    }
}
