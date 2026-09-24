<?php

namespace App\Services;

use App\Models\TeacherSubjectAssignment;

class TeacherSubjectAssignmentService extends BaseService
{
    public function __construct(
        protected TeacherSubjectAssignment $assignment
    ) {
        $this->model = $assignment;

        $this->defaultRelations = [
            'user',
            'subject',
            'schoolClass',
            'academicSession',
        ];
    }

    public function paginateAssignments(
        int $perPage = 20,
        ?int $userId = null,
        ?int $subjectId = null,
        ?int $classId = null
    ) {
        $query = $this->model->with(
            $this->defaultRelations
        );

        if ($userId) {
            $query->where('user_id', $userId);
        }

        if ($subjectId) {
            $query->where('subject_id', $subjectId);
        }

        if ($classId) {
            $query->where('class_id', $classId);
        }

        return $query
            ->latest()
            ->paginate($perPage);
    }

    public function assignTeacher(
        array $data
    ): TeacherSubjectAssignment {
        return $this->model->create($data);
    }
}