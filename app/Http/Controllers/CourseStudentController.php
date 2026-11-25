<?php

namespace App\Http\Controllers;

use App\Services\CourseStudentService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CourseStudentController extends Controller
{
    public function __construct(protected CourseStudentService $service) {}

    public function index(int|string $course): JsonResponse
    {
        return ApiResponse::success($this->service->getCourseStudents($course), 'Course students retrieved successfully.');
    }

    public function candidates(Request $request, int|string $course): JsonResponse
    {
        return ApiResponse::success($this->service->getCandidates($request, $course), 'Students retrieved successfully.');
    }

    public function store(Request $request, int|string $course): JsonResponse
    {
        return ApiResponse::success($this->service->addStudents($request, $course), 'Students added to course successfully.');
    }

    public function destroy(Request $request, int|string $course): JsonResponse
    {
        return ApiResponse::success($this->service->removeStudents($request, $course), 'Students removed from course successfully.');
    }
}
