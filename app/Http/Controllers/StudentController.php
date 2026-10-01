<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Services\StudentService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class StudentController extends Controller
{
    public function __construct(
        protected StudentService $service
    ) {}

    public function index(Request $request)
    {
        return ApiResponse::paginated(
            $this->service->paginateStudents($request)
        );
    }

    public function store(Request $request)
    {
        return ApiResponse::created(
            $this->service->createStudent($request),
            'Student created successfully.'
        );
    }

    public function show(int $id)
    {
        return ApiResponse::success(
            $this->service->find($id)
        );
    }

    public function currentEnrollment(int $id)
    {
        return ApiResponse::success(
            $this->service->getCurrentEnrollment($id)
        );
    }

    public function update(Request $request, int $id)
    {
        return ApiResponse::success(
            $this->service->updateStudent($id, $request),
            'Student updated successfully.'
        );
    }

    function importStudent(Request $request){
        $this->service->importStudent($request);

        return ApiResponse::success(
            null,
            "Students imported and enrolled successfully!",
            200
        );
    }

    function downloadTemplate(){
        return $this->service->downloadTemplate();
    }
}