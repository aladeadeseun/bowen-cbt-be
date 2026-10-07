<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Services\UserService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function __construct(
        protected UserService $service
    ) {}

    public function index(Request $request)
    {
        return ApiResponse::paginated(
            $this->service->paginateUsers($request)
        );
    }

    public function store(Request $request)
    {
        return ApiResponse::created(
            $this->service->createUser($request),
            'User created successfully.'
        );
    }

    public function show(int $id)
    {
        return ApiResponse::success(
            $this->service->find($id)
        );
    }

    public function update(Request $request, string | int $id)
    {
        return ApiResponse::success(
            $this->service->updateUser($request, $id),
            'User updated successfully.'
        );
    }

    function toggleStaffAccount(Request $request, string $id){
        $user = $this->service->toggleStaffAccount($request, $id);

        return ApiResponse::success(
            $user, "User account successfully ".($user->active ? "enabled" : "disabled")
        );
    }

    function savePermission(Request $request, string $id){
        return ApiResponse::success(
            $this->service->savePermission($request, $id),
            "User permission successfully saved"
        );
        
        //$this->successResponse(...$this->userService->savePermission($request, $id));
    }


    function getPermissions(Request $request){
        return ApiResponse::success(
            $this->service->getPermissions($request),
            "Permission successfully retrieved"
        );
        //return $this->successResponse(...);
    }

    function getUserPermission(Request $request, string $id){
        return ApiResponse::success(
            $this->service->getUserPermission($request, $id),
            "User permission successfully retrieved"
        );
    }

    function resetUserPassword(Request $request, string $id){
        return ApiResponse::success(
            $this->service->resetPassword($request, $id),
            "User password reset successful."
        );
    }
}