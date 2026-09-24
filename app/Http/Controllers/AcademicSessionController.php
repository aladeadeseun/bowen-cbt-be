<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\AcademicSessionService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class AcademicSessionController extends Controller
{
    public function __construct(
        protected AcademicSessionService $service
    ) {}

    public function index(Request $request)
    {
        $perPage = min(
            (int) $request->input('per_page', 20),
            100
        );

        return ApiResponse::paginated(
            $this->service->paginateSessions($perPage)
        );
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'code' => ['required', 'string', 'max:50', 'unique:academic_sessions,code'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'is_current' => ['boolean'],
            'is_active' => ['boolean'],
        ]);

        $session = $this->service->createSession($data);

        return ApiResponse::created(
            $session,
            'Academic session created successfully.'
        );
    }

    public function show(int $id)
    {
        return ApiResponse::success(
            $this->service->find($id),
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
                "unique:academic_sessions,code,{$id}",
            ],
            'starts_at' => ['sometimes', 'date'],
            'ends_at' => ['sometimes', 'date'],
            'is_current' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        return ApiResponse::success(
            $this->service->updateSession($id, $data),
            'Academic session updated successfully.'
        );
    }

    public function setCurrent(int $id)
    {
        return ApiResponse::success(
            $this->service->setCurrent($id),
            'Academic session set as current successfully.'
        );
    }

    public function destroy(int $id)
    {
        $this->service->delete($id);

        return ApiResponse::deleted();
    }
}