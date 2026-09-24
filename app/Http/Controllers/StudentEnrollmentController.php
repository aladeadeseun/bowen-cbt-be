<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\StudentEnrollmentService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class StudentEnrollmentController extends Controller
{
    public function __construct(
        protected StudentEnrollmentService $service
    ) {}

    public function promote(Request $request, int $id)
    {
        $data = $request->validate([
            'academic_session_id' => [
                'required',
                'exists:academic_sessions,id',
            ],
            'class_id' => [
                'required',
                'exists:classes,id',
            ],
        ]);

        return ApiResponse::success(
            $this->service->promoteStudent(
                $id,
                $data['academic_session_id'],
                $data['class_id']
            ),
            'Student promoted successfully.'
        );
    }
}