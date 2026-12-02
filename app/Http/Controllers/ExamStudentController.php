<?php

namespace App\Http\Controllers;

use App\Services\ExamStudentService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ExamStudentController extends Controller
{
    public function __construct(protected ExamStudentService $service) {}

    public function index(int|string $id): JsonResponse
    {
        return ApiResponse::success($this->service->getExamStudents($id), 'Exam students retrieved successfully.');
    }

    public function candidates(Request $request, int|string $id): JsonResponse
    {
        return ApiResponse::success($this->service->getCandidates($request, $id), 'Students retrieved successfully.');
    }

    public function store(Request $request, int|string $id): JsonResponse
    {
        $result = $this->service->addStudents($request, $id);

        return ApiResponse::success($result, "{$result['added']} student(s) added to the exam.");
    }

    public function storeByGroup(Request $request, int|string $id): JsonResponse
    {
        $result = $this->service->addStudentsByGroup($request, $id);

        return ApiResponse::success($result, "{$result['added']} student(s) added to the exam.");
    }

    public function destroy(Request $request, int|string $id): JsonResponse
    {
        $result = $this->service->removeStudents($request, $id);

        return ApiResponse::success($result, "{$result['removed']} student(s) removed from the exam.");
    }

    public function downloadTemplate(): BinaryFileResponse
    {
        return $this->service->downloadTemplate();
    }

    public function import(Request $request, int|string $id): JsonResponse
    {
        $result = $this->service->importStudents($request, $id);

        return ApiResponse::success($result, "{$result['added']} student(s) added to the exam.");
    }
}
