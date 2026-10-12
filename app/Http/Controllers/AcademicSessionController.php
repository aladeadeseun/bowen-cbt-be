<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Services\AcademicSessionService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class AcademicSessionController extends Controller
{
    public function __construct(
        protected AcademicSessionService $service
    ) {}

    public function index(Request $request)
    {
        return ApiResponse::success(
            $this->service->getSessions($request),
            "Academic session successfully retrieved"
        );
    }

    public function store(Request $request)
    {
        return ApiResponse::created(
            $this->service->createSession($request),
            'Academic session created successfully.'
        );
    }

    public function show(string | int $id)
    {
        return ApiResponse::success(
            $this->service->find($id),
            'Academic session successfuly retrieved'
        );
    }

    public function update(Request $request, string | int $id)
    {
        return ApiResponse::success(
            $this->service->updateSession($id, $request),
            'Academic session updated successfully.'
        );
    }

    public function setCurrent(string | int $id)
    {
        return ApiResponse::success(
            $this->service->setCurrent($id),
            'Academic session set as current successfully.'
        );
    }

    // function destroy(string | int $id){
    //     $this->service->delete($id);
    //     return ApiResponse::deleted(
    //         "Academic session successfully deleted"
    //     );
    // }

    function getCurrentSession(){
        return ApiResponse::success(
            $this->service->getCurrentAcademicSession(),
            "Current academic session successfully retrieved."
        );
    }
}