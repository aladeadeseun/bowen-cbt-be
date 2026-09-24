<?php

namespace App\Services;

use App\Models\Student;

class StudentService extends BaseService
{
    public function __construct(
        protected Student $student
    ) {
        $this->model = $student;

        $this->defaultRelations = [
            'enrollments.academicSession',
            'enrollments.schoolClass',
        ];
    }

    public function paginateStudents(
        int $perPage = 20,
        ?string $search = null
    ) {
        $query = $this->model
            ->with([
                'enrollments.academicSession',
                'enrollments.schoolClass',
            ]);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('student_number', 'like', "%{$search}%")
                    ->orWhere('first_name', 'like', "%{$search}%")
                    ->orWhere('middle_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%");
            });
        }

        return $query
            ->latest()
            ->paginate($perPage);
    }

    public function createStudent(array $data): Student
    {
        return $this->model->create($data);
    }

    public function updateStudent(
        int $id,
        array $data
    ): Student {
        $student = $this->model->findOrFail($id);

        $student->update($data);

        return $student->fresh($this->defaultRelations);
    }

    public function getCurrentEnrollment(
        int $studentId
    ) {
        return $this->model
            ->findOrFail($studentId)
            ->enrollments()
            ->where('status', 'active')
            ->with([
                'academicSession',
                'schoolClass',
                'subjects',
            ])
            ->latest('enrolled_at')
            ->first();
    }
}