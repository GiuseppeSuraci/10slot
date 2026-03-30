<?php

namespace App\Http\Controllers\Api;

use App\Repositories\ModelRegistryRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class ModelRegistryController extends Controller
{
    public function __construct(private readonly ModelRegistryRepository $modelRegistryRepository)
    {
    }

    public function index(Request $request): JsonResponse
    {
        return response()->json(
            $this->modelRegistryRepository->paginate((int) $request->integer('per_page', 20))
        );
    }

    public function show(string $id): JsonResponse
    {
        return response()->json($this->modelRegistryRepository->findOrFail($id));
    }
}
