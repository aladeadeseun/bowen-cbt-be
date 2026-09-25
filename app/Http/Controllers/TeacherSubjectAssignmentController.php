<?php

namespace App\Http\Controllers\Api;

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
        return ApiResponse::success(
            $this->service->paginateTeacherAssignments($request)
        );
    }

    public function assignTeacher(Request $request)
    {
        return ApiResponse::success(
            $this->service->assignTeacher($request),
            'Subject successfully assigned.'
        );
    }
}