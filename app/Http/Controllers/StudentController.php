<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\StudentService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class StudentController extends Controller
{
    public function __construct(
        protected StudentService $service
    ) {}

    public function index(Request $request)
    {
        $perPage = min(
            (int) $request->input('per_page', 20),
            100
        );

        return ApiResponse::paginated(
            $this->service->paginateStudents(
                $perPage,
                $request->input('search')
            )
        );
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'student_number' => [
                'required',
                'string',
                'max:50',
                'unique:students,student_number',
            ],
            'first_name' => ['required', 'string', 'max:100'],
            'middle_name' => ['nullable', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'dob' => ['nullable', 'date'],
            'gender' => ['nullable', 'in:male,female'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'address' => ['nullable', 'string'],
            'is_active' => ['boolean'],
        ]);

        return ApiResponse::created(
            $this->service->createStudent($data),
            'Student created successfully.'
        );
    }

    public function show(int $id)
    {
        return ApiResponse::success(
            $this->service->find($id)
        );
    }

    public function currentEnrollment(int $id)
    {
        return ApiResponse::success(
            $this->service->getCurrentEnrollment($id)
        );
    }

    public function update(Request $request, int $id)
    {
        $data = $request->validate([
            'first_name' => ['sometimes', 'string', 'max:100'],
            'middle_name' => ['nullable', 'string', 'max:100'],
            'last_name' => ['sometimes', 'string', 'max:100'],
            'dob' => ['nullable', 'date'],
            'gender' => ['nullable', 'in:male,female'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => [
                'nullable',
                'required',
                'string',
                'max:70',
                'unique:users,email',
            ],
            'address' => ['nullable', 'string'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        return ApiResponse::success(
            $this->service->updateStudent($id, $data),
            'Student updated successfully.'
        );
    }

    public function destroy(int $id)
    {
        $this->service->delete($id);

        return ApiResponse::deleted(
            'Student deleted successfully.'
        );
    }
}