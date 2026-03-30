<?php

namespace App\Http\Controllers\Api;

use App\Models\Draw;
use App\Services\Draws\DrawAnalyticsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class DrawController extends Controller
{
    public function __construct(
        private readonly DrawAnalyticsService $drawAnalyticsService,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $draws = Draw::query()
            ->latest('draw_ts')
            ->paginate((int) $request->integer('per_page', 20));

        $summary = [
            'total_draws' => Draw::query()->count(),
            'first_draw_ts' => Draw::query()->orderBy('draw_ts')->value('draw_ts'),
            'last_draw_ts' => Draw::query()->orderByDesc('draw_ts')->value('draw_ts'),
        ];

        return response()->json(array_merge($draws->toArray(), [
            'summary' => $summary,
        ]));
    }

    public function analytics(): JsonResponse
    {
        return response()->json($this->drawAnalyticsService->summary());
    }

    public function show(Draw $draw): JsonResponse
    {
        $draw->load(['numbers' => fn ($query) => $query->orderBy('number_group')->orderBy('position')]);

        return response()->json($draw);
    }
}
