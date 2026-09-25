<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\StudentSubjectService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class StudentSubjectController extends Controller
{
    public function __construct(
        protected StudentSubjectService $service
    ) {}

    function studentSubject(Request $request){
        return ApiResponse::success(
            $this->service->getStudentSubjects($request),
            "Student subject successfully retrieved"
        );
    }

    public function assignSubjectToStudent(Request $request, string | int $id)
    {
        //student_enrollment_id
        //subject_id
        //subject_id
        return ApiResponse::success(
            $this->service->assignSubjectToStudent($request),
            'Subject successfully assigned to student.'
        );
    }

    function deleteSubjectAssignToStudent(string | int $id){
        $this->service->delete($id);
        return ApiResponse::deleted("Subject assign to student successfully deleted.");
    }
}