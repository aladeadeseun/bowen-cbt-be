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
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'phone' => ['required', 'string', 'max:15', 'min:11', 'unique:users,phone'],
            'is_active' => ['boolean'],
            'role' => [
                'required',
                'in:super_admin,admin,teacher',
            ],
        ]);

        return ApiResponse::created(
            $this->service->createUser($data),
            'User created successfully.'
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
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
        ]);

        return ApiResponse::success(
            $this->service->updateUser($id, $data),
            'User updated successfully.'
        );
    }
}