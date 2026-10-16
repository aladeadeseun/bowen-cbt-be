<?php

namespace App\Http\Controllers;

use App\Services\StudentAuthService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class StudentAuthController extends Controller
{
    //
    function __construct(private StudentAuthService $service)
    {}

    function login(Request $request){
        return ApiResponse::success(
            $this->service->login($request),
            "You have being successfully logged in"
        );
    }

    function logout(Request $request){
        $this->service->logout($request);

        return ApiResponse::success(
            null, "You have been successfully logged out."
        );
    }

    function dashboard(Request $request){
        return ApiResponse::success(
            $this->service->dashboard($request),
            "Exam successfully retrieved."
        );
    }
}
