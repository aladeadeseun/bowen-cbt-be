<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\SchoolClassService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class SchoolClassController extends Controller
{
    public function __construct(
        protected SchoolClassService $service
    ) {}

    public function index(Request $request)
    {
        $perPage = min(
            (int) $request->input('per_page', 20),
            100
        );

        return ApiResponse::paginated(
            $this->service->getClasses($perPage)
        );
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'code' => ['required', 'string', 'max:50', 'unique:classes,code'],
            'section' => ['required', 'in:JSS,SS'],
            'level_order' => ['required', 'integer', 'between:1,6'],
            'is_active' => ['boolean'],
        ]);

        return ApiResponse::created(
            $this->service->create($data),
            'Class created successfully.'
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
            'code' => [
                'sometimes',
                'string',
                'max:50',
                "unique:classes,code,{$id}",
            ],
            'section' => ['sometimes', 'in:JSS,SS'],
            'level_order' => ['sometimes', 'integer', 'between:1,6'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        return ApiResponse::success(
            $this->service->update($id, $data),
            'Class updated successfully.'
        );
    }

    public function destroy(int $id)
    {
        $this->service->delete($id);

        return ApiResponse::deleted();
    }
}