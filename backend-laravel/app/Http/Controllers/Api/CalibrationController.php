<?php

namespace App\Http\Controllers\Api;

use App\Repositories\CalibrationRunRepository;
use App\Services\Training\CalibrationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class CalibrationController extends Controller
{
    public function __construct(
        private readonly CalibrationService $calibrationService,
        private readonly CalibrationRunRepository $calibrationRunRepository,
    ) {
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'training_run_id' => ['required', 'uuid', 'exists:training_runs,id'],
            'calibration_method' => ['required', 'string'],
        ]);

        return response()->json(
            $this->calibrationService->create(
                (string) $validated['training_run_id'],
                (string) $validated['calibration_method'],
                (string) $request->attributes->get('request_id'),
            ),
            201
        );
    }

    public function show(string $id): JsonResponse
    {
        return response()->json($this->calibrationRunRepository->findOrFail($id));
    }
}
