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

    public function promote(Request $request, string | int $id)
    {
        return ApiResponse::success(
            $this->service->promoteStudent(currentEnrollmentId:$id, request:$request),
            'Student promoted successfully.'
        );
    }

    public function enroll(Request $request){
        return ApiResponse::created(
            $this->service->enrollStudent($request),
            "Student successfully enrolled"
        );   
    }

    function getStudentEnrollment(Request $request){
        return ApiResponse::paginated(
            $this->service->getEnrollments($request)
        );
    }
}