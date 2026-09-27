<?php

namespace App\Http\Controllers;

use App\Services\ExamQuestionService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class ExamQuestionController extends Controller
{
    public function __construct(
        protected ExamQuestionService $service
    ) {}

    function index(Request $request, string | int $exam_id){
        return ApiResponse::paginated(
            $this->service->paginateExamQuestions($request, $exam_id)
        );
    }

    function update(Request $request, string | int $exam_id){
        return ApiResponse::success(
            $this->service->addQuestionToExam($request, $exam_id)
        );
    }
}
