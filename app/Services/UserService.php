<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class UserService extends BaseService
{
    public function __construct(
        protected User $user
    ) {
        $this->model = $user;
    }

    public function paginateUsers(
        int $perPage = 20,
        ?string $search = null,
        ?string $role = null
    ) {
        $query = $this->model->with('roles');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($role) {
            $query->role($role);
        }

        return $query
            ->latest()
            ->paginate($perPage);
    }

    public function createUser(Request $request): User {
        
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'phone' => ['required', 'string', 'max:15', 'min:11', 'unique:users,phone'],
            'is_active' => ['boolean'],
        ]);

        $user = $this->model->create([
            ...$data,
            'password' => Hash::make(
                $data['password']
            ),
        ]);

        return $user;
    }

    public function updateUser(Request $request, string | int $id,): User {

        $user = $this->model->findOrFail($id);

        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
        ]);

        $user->update($data);

        return $user->fresh();
    }
}