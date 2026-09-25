<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ExamAttemptService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class ExamAttemptController extends Controller
{
    public function __construct(
        protected ExamAttemptService $service
    ) {}

    public function start(Request $request)
    {
        $data = $request->validate([
            'exam_id' => [
                'required',
                'exists:exams,id',
            ],
            'student_id' => [
                'required',
                'exists:students,id',
            ],
            'exam_credential_id' => [
                'nullable',
                'exists:exam_credentials,id',
            ],
        ]);

        /*
         * In the real exam API, student_id should NOT be
         * trusted from React. It should come from the
         * authenticated exam session/credential.
         */
        $attempt = $this->service->startExam(
            $data['exam_id'],
            $data['student_id'],
            $data['exam_credential_id'] ?? null,
            $request->ip()
        );

        return ApiResponse::success(
            $attempt,
            'Exam started successfully.'
        );
    }

    public function submit(
        Request $request,
        int $id
    ) {
        return ApiResponse::success(
            $this->service->submitExam(
                $id,
                $request->ip()
            ),
            'Exam submitted successfully.'
        );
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
}