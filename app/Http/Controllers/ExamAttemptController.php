<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Services\ExamAttemptService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class ExamAttemptController extends Controller
{
    public function __construct(
        protected ExamAttemptService $service
    ) {}

    public function start(Request $request, string | int $exam_id)
    {
        /*
         * In the real exam API, student_id should NOT be
         * trusted from React. It should come from the
         * authenticated exam session/credential.
         */
        $attempt = $this->service->startExam($request, $exam_id, null, $request->ip());

        return ApiResponse::success(
            $attempt,
            'Exam started successfully.'
        );
    }

    public function submit(Request $request, string | int $exam_attempt_id) {
        $this->service->submit($request, $exam_attempt_id, $request->ip());

        return ApiResponse::success(null, 'Exam submitted successfully.');
    }

    public function rePermit(int $id)
    {
        return ApiResponse::success(
            $this->service->rePermit($id),
            'Exam attempt re-permitted successfully.'
        );
    }

    public function show(int $id)
    {
        return ApiResponse::success(
            $this->service->find($id)
        );
    }

    function saveExamQuestionOption(Request $request, string | int $attempt_id, int | string $question_id){
        //saveExamQuestionOption(Request $request, )
        $this->service->saveExamQuestionOption($request, $attempt_id, $question_id);

        return ApiResponse::success(
            null,
            "Question answer successfully saved."
        );
    }
}