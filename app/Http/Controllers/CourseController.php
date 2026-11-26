<?php

namespace App\Http\Controllers;

use App\Services\CourseService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class CourseController extends Controller
{
    public function __construct(protected CourseService $service) {}

    public function index(Request $request): JsonResponse
    {
        return ApiResponse::success(
            $this->service->getCourses($request),
            'Course retrieved successfully.'
        );
    }

    public function store(Request $request): JsonResponse
    {
        return ApiResponse::created(
            $this->service->createCourse($request),
            'Course created successfully.'
        );
    }

    public function show(int|string $id): JsonResponse
    {
        return ApiResponse::success($this->service->find($id));
    }

    public function update(Request $request, int|string $id): JsonResponse
    {
        return ApiResponse::success(
            $this->service->updateCourse(request: $request, id: $id),
            'Course updated successfully.'
        );
    }

    public function import(Request $request): JsonResponse
    {
        $result = $this->service->importCourses($request);

        return ApiResponse::success(
            $result,
            "Courses uploaded successfully: {$result['created']} created, {$result['updated']} updated."
        );
    }

    public function downloadTemplate(): BinaryFileResponse
    {
        return $this->service->downloadTemplate();
    }

    public function destroy(int|string $id): JsonResponse
    {
        $this->service->deleteCourse($id);

        return ApiResponse::deleted('Course deleted successfully.');
    }
}
