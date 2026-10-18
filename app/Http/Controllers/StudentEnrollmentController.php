<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Services\StudentEnrollmentService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class StudentEnrollmentController extends Controller
{
    public function __construct(
        protected StudentEnrollmentService $service
    ) {}

    function reAssignStudent(Request $request){

        return ApiResponse::success(
            $this->service->reassignStudents($request),
            'Students successfully reassigned to the new class/session.',
            200
        );
    }

    function getStudentForReAssignment(Request $request, int | string $class_id){
        return ApiResponse::success(
            $this->service->getStudentForReAssignment($request, $class_id),
            "Student re-assignment successfully."
        );
    }

    function getStudentEnrollment(Request $request, string | int $class_id){
        return ApiResponse::success(
            $this->service->getEnrollments($request, $class_id),
            "Student successfully retrieved."
        );
    }

    function changeStatus(Request $request, string | int $class_id){
        //
        $this->service->changeStatus($request, $class_id);

        return ApiResponse::success(
            null,
            'Students status successfully changed.',
            200
        );
    }

    function reversePromotion(Request $request, string $current_enrollment_id){
        $this->service->reversePromotion($request, $current_enrollment_id);

        return ApiResponse::success(
            null,
            'Promotion successfully reversed. Student has been moved back to their previous class.',
            200
        );
    }

    function getStudentForPromotion(Request $request, string | int $class_id){
        return ApiResponse::success(
            $this->service->getStudentForPromotion($class_id),
            "Student retrieved for promotion successfully."
        );
    }

    function promoteStudents(Request $request, string $next_class_id){
        return ApiResponse::success(
            $this->service->promoteStudents($request, $next_class_id),
            "Students promoted successfully!"
        );
    }
}