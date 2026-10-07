<?php

namespace App\Http\Controllers;

use App\Services\ExamTypeService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class ExamTypeController extends Controller
{
    public function __construct(
        protected ExamTypeService $service
    ) {}

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        //
        return ApiResponse::success(
            $this->service->getExamTypes($request),
            "Exam type successfully retrieved"
        );
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
        return ApiResponse::created(
            $this->service->createExamType($request),
            "Exam type successfully created"
        );
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        return ApiResponse::success(
            $this->service->find($id),
            'Exam type successfuly retrieved'
        );
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        return ApiResponse::success(
            $this->service->updateExamType($id, $request),
            "Exam type successfully updated"
        );
    }

    /**
     * Remove the specified resource from storage.
     */
    function destroy(string | int $id){
        $this->service->deleteExamType($id);
        return ApiResponse::deleted(
            "Exam type successfully deleted"
        );
    }
}
