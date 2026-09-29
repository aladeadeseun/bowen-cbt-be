<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Services\SchoolClassService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class SchoolClassController extends Controller
{
    public function __construct(
        protected SchoolClassService $service
    ) {}

    public function index(Request $request)
    {
        return ApiResponse::success(
            $this->service->getClasses($request),
            "Class retrieved successfully"
        );
    }

    public function store(Request $request)
    {
        return ApiResponse::created(
            $this->service->createClass($request),
            'Class created successfully.'
        );
    }

    public function show(string | int $id)
    {
        return ApiResponse::success(
            $this->service->find($id)
        );
    }

    public function update(Request $request, string | int $id)
    {
        return ApiResponse::success(
            $this->service->updateClass(request:$request, id:$id),
            'Class updated successfully.'
        );
    }

    /**
     * Remove the specified resource from storage.
     */
    function destroy(string | int $id){
        
        $this->service->deleteClass($id);

        return ApiResponse::deleted(
            "Class successfully deleted"
        );
    }
}