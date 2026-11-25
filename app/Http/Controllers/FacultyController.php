<?php

namespace App\Http\Controllers;

use App\Services\FacultyService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FacultyController extends Controller
{
    public function __construct(protected FacultyService $service) {}

    public function index(Request $request): JsonResponse
    {
        return ApiResponse::success(
            $this->service->getFaculties($request),
            'Faculty retrieved successfully.'
        );
    }

    public function store(Request $request): JsonResponse
    {
        return ApiResponse::created(
            $this->service->createFaculty($request),
            'Faculty created successfully.'
        );
    }

    public function show(int|string $id): JsonResponse
    {
        return ApiResponse::success($this->service->find($id));
    }

    public function update(Request $request, int|string $id): JsonResponse
    {
        return ApiResponse::success(
            $this->service->updateFaculty(request: $request, id: $id),
            'Faculty updated successfully.'
        );
    }

    public function destroy(int|string $id): JsonResponse
    {
        $this->service->deleteFaculty($id);

        return ApiResponse::deleted('Faculty deleted successfully.');
    }
}
