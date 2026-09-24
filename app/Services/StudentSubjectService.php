<?php

namespace App\Services;

use App\Models\StudentSubject;

class StudentSubjectService extends BaseService
{
    public function __construct(
        protected StudentSubject $studentSubject
    ) {
        $this->model = $studentSubject;

        $this->defaultRelations = [
            'studentEnrollment.student',
            'studentEnrollment.schoolClass',
            'subject',
        ];
    }

    public function assignSubject(
        array $data
    ): StudentSubject {
        return $this->model->create($data);
    }

    public function paginateStudentSubjects(
        int $perPage = 20,
        ?int $enrollmentId = null
    ) {
        $query = $this->model->with(
            $this->defaultRelations
        );

        if ($enrollmentId) {
            $query->where(
                'student_enrollment_id',
                $enrollmentId
            );
        }

        return $query
            ->latest()
            ->paginate($perPage);
    }
}