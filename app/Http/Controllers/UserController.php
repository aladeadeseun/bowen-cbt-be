<?php

namespace App\Http\Controllers\Api;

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
            $this->service->paginateUsers(
                min((int) $request->input('per_page', 20), 100),
                $request->input('search'),
                $request->input('role')
            )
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
}