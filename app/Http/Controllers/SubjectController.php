<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Services\SubjectService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class SubjectController extends Controller
{
    public function __construct(
        protected SubjectService $service
    ) {}

    public function index(Request $request)
    {
        return ApiResponse::success($this->service->getSubjects($request));
    }

    public function store(Request $request)
    {
        return ApiResponse::created(
            $this->service->createSubject($request),
            'Subject created successfully.'
        );
    }

    public function show(int $id)
    {
        return ApiResponse::success(
            $this->service->find($id)
        );
    }

    public function update(Request $request, int $id)
    {
        return ApiResponse::success(
            $this->service->updateSubject(id:$id, request:$request),
            'Subject updated successfully.'
        );
    }

    public function destroy(int $id)
    {
        $this->service->deleteSubject($id);
        return ApiResponse::deleted();
    }
}