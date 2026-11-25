<?php

namespace App\Http\Controllers;

use App\Services\LecturerCourseAssignmentService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LecturerCourseAssignmentController extends Controller
{
    public function __construct(protected LecturerCourseAssignmentService $service) {}

    public function index(Request $request): JsonResponse
    {
        return ApiResponse::paginated($this->service->paginateAssignments($request));
    }

    public function store(Request $request): JsonResponse
    {
        return ApiResponse::success(
            $this->service->assignLecturer($request),
            'Lecturer successfully assigned to the course.'
        );
    }

    public function destroy(int|string $id): JsonResponse
    {
        $this->service->removeAssignment($id);

        return ApiResponse::deleted('Lecturer removed from the course.');
    }

    public function myCourses(Request $request): JsonResponse
    {
        return ApiResponse::success($this->service->myCourses($request));
    }

    public function lecturers(): JsonResponse
    {
        return ApiResponse::success($this->service->getAssignableLecturers());
    }
}
