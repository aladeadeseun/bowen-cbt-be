<?php

namespace App\Services;

use App\Models\User;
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

    public function createUser(
        array $data
    ): User {
        $role = $data['role'] ?? null;

        unset($data['role']);

        $user = $this->model->create([
            ...$data,
            'password' => Hash::make(
                $data['password']
            ),
        ]);

        if ($role) {
            $user->assignRole($role);
        }

        return $user->load('roles');
    }

    public function updateUser(
        int $id,
        array $data
    ): User {
        $user = $this->model->findOrFail($id);

        $role = $data['role'] ?? null;

        unset($data['role']);

        if (
            isset($data['password']) &&
            $data['password']
        ) {
            $data['password'] = Hash::make(
                $data['password']
            );
        } else {
            unset($data['password']);
        }

        $user->update($data);

        if ($role) {
            $user->syncRoles([$role]);
        }

        return $user->fresh('roles');
    }
}