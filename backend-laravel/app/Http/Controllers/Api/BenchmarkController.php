<?php

namespace App\Http\Controllers\Api;

use App\Repositories\BenchmarkRepository;
use App\Services\Training\BenchmarkService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class BenchmarkController extends Controller
{
    public function __construct(
        private readonly BenchmarkRepository $benchmarkRepository,
        private readonly BenchmarkService $benchmarkService,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        return response()->json(
            $this->benchmarkRepository->paginate((int) $request->integer('per_page', 20))
        );
    }

    public function seedDefaults(): JsonResponse
    {
        return response()->json([
            'status' => 'ok',
            'benchmarks' => $this->benchmarkService->seedDefaults(),
        ], 201);
    }
}
