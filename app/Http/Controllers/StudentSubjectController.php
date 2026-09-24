<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\StudentEnrollmentService;
use App\Services\StudentSubjectService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class StudentSubjectController extends Controller
{
    public function __construct(
        protected StudentSubjectService $service
    ) {}

    function studentSubject(Request $request){
        //paginateStudentSubjects
        $perPage = min(
            (int) $request->input('per_page', 20),
            100
        );

        return ApiResponse::paginated(
            $this->service->paginateStudentSubjects(
                $perPage,
                $request->input("enrollment_id")
            )
        );
    }

    public function assignSubject(Request $request, int $id)
    {
        //student_enrollment_id
        //subject_id
        //subject_id
        $data = $request->validate([
            'student_enrollment_id' => [
                'required',
                'exists:student_enrollments,id',
            ],
            'subject_id' => [
                'required',
                'exists:subjects,id',
            ],
        ]);

        return ApiResponse::success(
            $this->service->assignSubject($data),
            'Subject successfully assigned to student.'
        );
    }
}