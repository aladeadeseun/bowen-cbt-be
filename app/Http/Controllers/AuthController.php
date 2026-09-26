<?php

namespace App\Http\Controllers;

use App\Services\AuthService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    function __construct(private AuthService $service)
    {}

    function currentUser(){

        return ApiResponse::success(
            $this->service->currentUser(),
            "Request successful",
        );
    }


    function login(Request $request){
        //[, "Password successfully changed.", 200];
        return ApiResponse::success(
            $this->service->login($request),
            "Login successful"
        );
    }

    function logout(Request $request){
        
        $this->service->logout($request);

        return ApiResponse::success(
            null, "You are successfully logged out"
        );
    }

    function changePassword(Request $request){
        
        return ApiResponse::success(
            $this->service->changePassword($request),
            "Password changed successfully"
        );
    }
}