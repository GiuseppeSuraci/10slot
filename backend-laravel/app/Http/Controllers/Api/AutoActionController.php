<?php

namespace App\Http\Controllers\Api;

use App\Repositories\AutoActionEventRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class AutoActionController extends Controller
{
    public function __construct(
        private readonly AutoActionEventRepository $autoActionEventRepository,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        return response()->json(
            $this->autoActionEventRepository->paginate((int) $request->integer('per_page', 20))
        );
    }
}
