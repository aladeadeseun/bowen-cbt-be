<?php

namespace App\Http\Controllers;

use App\Services\SemesterService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SemesterController extends Controller
{
    public function __construct(protected SemesterService $service) {}

    public function index(Request $request): JsonResponse
    {
        return ApiResponse::success(
            $this->service->getSemesters($request),
            'Semester retrieved successfully.'
        );
    }

    public function store(Request $request): JsonResponse
    {
        return ApiResponse::created(
            $this->service->createSemester($request),
            'Semester created successfully.'
        );
    }

    public function show(int|string $id): JsonResponse
    {
        return ApiResponse::success($this->service->find($id));
    }

    public function update(Request $request, int|string $id): JsonResponse
    {
        return ApiResponse::success(
            $this->service->updateSemester(request: $request, id: $id),
            'Semester updated successfully.'
        );
    }

    public function destroy(int|string $id): JsonResponse
    {
        $this->service->deleteSemester($id);

        return ApiResponse::deleted('Semester deleted successfully.');
    }
}
