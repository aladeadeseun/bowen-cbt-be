<?php

namespace App\Http\Controllers;

use App\Services\StudentEnrollmentService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class StudentEnrollmentController extends Controller
{
    public function __construct(
        protected StudentEnrollmentService $service
    ) {}

    public function reAssignStudent(Request $request)
    {

        return ApiResponse::success(
            $this->service->reassignStudents($request),
            'Students successfully reassigned to the new level.',
            200
        );
    }

    public function getStudentForReAssignment(Request $request, int|string $level_id)
    {
        return ApiResponse::success(
            $this->service->getStudentForReAssignment($request, $level_id),
            'Student re-assignment successfully.'
        );
    }

    public function getStudentEnrollment(Request $request, string|int $level_id)
    {
        return ApiResponse::success(
            $this->service->getEnrollments($request, $level_id),
            'Student successfully retrieved.'
        );
    }

    public function changeStatus(Request $request, string|int $level_id)
    {
        //
        $this->service->changeStatus($request, $level_id);

        return ApiResponse::success(
            null,
            'Students status successfully changed.',
            200
        );
    }

    public function reversePromotion(Request $request, string $current_enrollment_id)
    {
        $this->service->reversePromotion($request, $current_enrollment_id);

        return ApiResponse::success(
            null,
            'Promotion successfully reversed. Student has been moved back to their previous level.',
            200
        );
    }

    public function getStudentForPromotion(Request $request, string|int $level_id)
    {
        return ApiResponse::success(
            $this->service->getStudentForPromotion($request, $level_id),
            'Student retrieved for promotion successfully.'
        );
    }

    public function promoteStudents(Request $request, string $next_level_id)
    {
        return ApiResponse::success(
            $this->service->promoteStudents($request, $next_level_id),
            'Students promoted successfully!'
        );
    }
}
