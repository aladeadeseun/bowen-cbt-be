<?php

namespace App\Http\Controllers;

use App\Services\DepartmentService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DepartmentController extends Controller
{
    public function __construct(protected DepartmentService $service) {}

    public function index(Request $request): JsonResponse
    {
        return ApiResponse::success(
            $this->service->getDepartments($request),
            'Department retrieved successfully.'
        );
    }

    public function store(Request $request): JsonResponse
    {
        return ApiResponse::created(
            $this->service->createDepartment($request),
            'Department created successfully.'
        );
    }

    public function show(int|string $id): JsonResponse
    {
        return ApiResponse::success($this->service->find($id));
    }

    public function update(Request $request, int|string $id): JsonResponse
    {
        return ApiResponse::success(
            $this->service->updateDepartment(request: $request, id: $id),
            'Department updated successfully.'
        );
    }

    public function destroy(int|string $id): JsonResponse
    {
        $this->service->deleteDepartment($id);

        return ApiResponse::deleted('Department deleted successfully.');
    }
}
