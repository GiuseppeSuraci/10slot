<?php

namespace App\Http\Controllers\Api;

use App\Services\Ingest\IngestDrawService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class DrawIngestController extends Controller
{
    public function __construct(private readonly IngestDrawService $ingestDrawService)
    {
    }

    public function ingestLocalJson(Request $request): JsonResponse
    {
        $result = $this->ingestDrawService->ingestFromJsonEnvelope($request->all(), (string) $request->attributes->get('request_id'));

        return response()->json($result, 202);
    }

    public function ingestLocalCsv(Request $request): JsonResponse
    {
        $result = $this->ingestDrawService->ingestFromCsvEnvelope($request->all(), (string) $request->attributes->get('request_id'));

        return response()->json($result, 202);
    }
}
