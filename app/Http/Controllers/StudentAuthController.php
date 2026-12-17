<?php

namespace App\Http\Controllers;

use App\Services\StudentAuthService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class StudentAuthController extends Controller
{
    //
    public function __construct(private StudentAuthService $service) {}

    public function login(Request $request)
    {
        return ApiResponse::success(
            $this->service->login($request),
            'You have being successfully logged in'
        );
    }

    public function logout(Request $request)
    {
        $this->service->logout($request);

        return ApiResponse::success(
            null, 'You have been successfully logged out.'
        );
    }

    public function dashboard(Request $request)
    {
        return ApiResponse::success(
            $this->service->dashboard($request),
            'Exam successfully retrieved.'
        );
    }

    public function history(Request $request)
    {
        return ApiResponse::success(
            $this->service->history($request),
            'Exam history retrieved.'
        );
    }
}
