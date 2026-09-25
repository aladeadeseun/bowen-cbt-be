<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ExamAnswerService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class ExamAnswerController extends Controller
{
    public function __construct(
        protected ExamAnswerService $service
    ) {}

    public function store(
        Request $request,
        int $attemptId
    ) {
        $data = $request->validate([
            'question_id' => [
                'required',
                'exists:questions,id',
            ],
            'question_option_id' => [
                'nullable',
                'exists:question_options,id',
            ],
            'answer_text' => [
                'nullable',
                'string',
            ],
        ]);

        return ApiResponse::success(
            $this->service->saveAnswer(
                $attemptId,
                $data['question_id'],
                $data['question_option_id'] ?? null,
                $data['answer_text'] ?? null
            ),
            'Answer saved successfully.'
        );
    }
}