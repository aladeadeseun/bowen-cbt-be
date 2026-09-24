<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\SubjectService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class SubjectController extends Controller
{
    public function __construct(
        protected SubjectService $service
    ) {}

    public function index(Request $request)
    {
        return ApiResponse::paginated(
            $this->service->paginateSubjects(
                min((int) $request->input('per_page', 20), 100),
                $request->input('search')
            )
        );
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'code' => ['required', 'string', 'max:50', 'unique:subjects,code'],
            'description' => ['nullable', 'string'],
            'is_active' => ['boolean'],
        ]);

        return ApiResponse::created(
            $this->service->create($data),
            'Subject created successfully.'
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
            'name' => ['sometimes', 'string', 'max:150'],
            'code' => [
                'sometimes',
                'string',
                'max:50',
                "unique:subjects,code,{$id}",
            ],
            'description' => ['nullable', 'string'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        return ApiResponse::success(
            $this->service->update($id, $data),
            'Subject updated successfully.'
        );
    }

    public function destroy(int $id)
    {
        $this->service->delete($id);

        return ApiResponse::deleted();
    }
}