<?php

namespace App\Http\Controllers;

use App\Services\QuestionService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class QuestionController extends Controller
{
    public function __construct(
        protected QuestionService $service
    ) {}

    public function index(Request $request)
    {
        return ApiResponse::paginated(
            $this->service->paginateQuestions($request),
            'Question fetched successfully'
        );
    }

    public function store(Request $request)
    {
        $this->service->createQuestion($request);

        return ApiResponse::created(
            null,
            'Question created successfully.'
        );
    }

    public function update(Request $request, string|int $id)
    {
        $this->service->updateQuestion($id, $request);

        return ApiResponse::success(
            null,
            'Question updated successfully.'
        );
    }

    public function uploadImage(Request $request)
    {
        return ApiResponse::success(
            $this->service->uploadImage($request),
            'Image successfully uploaded'
        );
    }

    public function getDateFilter(int|string $course_id)
    {
        return ApiResponse::success(
            $this->service->getDateFilter($course_id),
            'Date filter retrieved successfully.'
        );
    }

    public function getTopics(Request $request, int|string $course_id)
    {
        return ApiResponse::success($this->service->getTopics($request, $course_id), 'Topics retrieved successfully.');
    }

    public function getQuestionCourses(Request $request, string $from)
    {
        return ApiResponse::success(
            $this->service->getQuestionCourses($request, $from),
            'Courses retrieved successfully.'
        );
    }

    public function getOneQuestion(Request $request, string $id)
    {
        return ApiResponse::success(
            $this->service->getOneQuestion($request, $id),
            'Question retrieved successfully'
        );
    }

    public function toggleQuestion(Request $request, string $id)
    {
        $question = $this->service->toggleQuestion($request, $id);

        return ApiResponse::success(
            $question,
            'Question successfully '.($question->is_active ? 'activated.' : 'de-activated.')
        );
    }

    public function import(Request $request): JsonResponse
    {
        $result = $this->service->importQuestions($request);

        $message = "{$result['created']} question(s) added.";
        if ($result['skipped'] > 0) {
            $message .= " {$result['skipped']} skipped as duplicates.";
        }

        return ApiResponse::success($result, $message);
    }

    public function downloadTemplate(Request $request): BinaryFileResponse
    {
        return $this->service->downloadTemplate($request);
    }
}
