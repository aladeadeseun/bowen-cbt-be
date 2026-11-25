<?php

namespace App\Http\Controllers;

use App\Services\LevelService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LevelController extends Controller
{
    public function __construct(protected LevelService $service) {}

    public function index(Request $request): JsonResponse
    {
        return ApiResponse::success(
            $this->service->getLevels($request),
            'Level retrieved successfully.'
        );
    }

    public function store(Request $request): JsonResponse
    {
        return ApiResponse::created(
            $this->service->createLevel($request),
            'Level created successfully.'
        );
    }

    public function show(int|string $id): JsonResponse
    {
        return ApiResponse::success($this->service->find($id));
    }

    public function update(Request $request, int|string $id): JsonResponse
    {
        return ApiResponse::success(
            $this->service->updateLevel(request: $request, id: $id),
            'Level updated successfully.'
        );
    }

    public function destroy(int|string $id): JsonResponse
    {
        $this->service->deleteLevel($id);

        return ApiResponse::deleted('Level deleted successfully.');
    }
}
