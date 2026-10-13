<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Services\QuestionService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class QuestionController extends Controller
{
    public function __construct(
        protected QuestionService $service
    ) {}

    public function index(Request $request)
    {
        return ApiResponse::paginated(
            $this->service->paginateQuestions($request),
            "Question fetched successfully"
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

    public function update(Request $request, string | int $id)
    {
        $this->service->updateQuestion($id, $request);

        return ApiResponse::success(
            null,
            'Question updated successfully.'
        );
    }

    public function uploadImage(Request $request){
        return ApiResponse::success(
            $this->service->uploadImage($request),
            "Image successfully uploaded"
        );
    }

    public function getDateFilter(int | string $class_id, int | string $subject_id){
        return ApiResponse::success(
            $this->service->getDateFilter(class_id:$class_id, subject_id:$subject_id),
            "Date filter retrieved successfully."
        );
    }

    function getClassAndSubject(Request $request, string $from){
        return ApiResponse::success(
            $this->service->getClassAndSubject($request, $from),
            "Subject and class retrieved successfully."
        );
    }

    function getOneQuestion(Request $request, string $id){
        return ApiResponse::success(
            $this->service->getOneQuestion($request, $id),
            "Question retrieved successfully"
        );
    }

    function toggleQuestion(Request $request, string $id){
        $question = $this->service->toggleQuestion($request, $id);
        return ApiResponse::success(
            $question,
            "Question successfully ".($question->is_active ? "activated." : "de-activated.")
        );
    }
}