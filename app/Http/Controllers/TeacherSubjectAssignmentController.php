<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Services\TeacherSubjectAssignmentService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class TeacherSubjectAssignmentController extends Controller
{
    public function __construct(
        protected TeacherSubjectAssignmentService $service
    ) {}

    function index(Request $request){
        return ApiResponse::paginated(
            $this->service->paginateTeacherAssignments($request)
        );
    }

    public function assignTeacher(Request $request)
    {
        return ApiResponse::success(
            $this->service->assignTeacher($request),
            'Teacher successfully assigned the selected subject.'
        );
    }

    function mySubjects(Request $request){
        return ApiResponse::success(
            $this->service->teacherSubjects($request)
        );
    }

    function getAllStaffTeacher(){
        return ApiResponse::success(
            $this->service->getAllStaffTeacher()
        );
    }
}