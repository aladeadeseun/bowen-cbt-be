<?php

namespace App\Services;

use App\Models\Subject;

class SubjectService extends BaseService
{
    public function __construct(
        protected Subject $subject
    ) {
        $this->model = $subject;

        $this->defaultRelations = [
            'classSubjects.schoolClass',
        ];
    }

    public function paginateSubjects(
        int $perPage = 20,
        ?string $search = null
    ) {
        $query = $this->model
            ->with($this->defaultRelations)
            ->withCount([
                'questions',
                'exams',
                'studentSubjects',
            ]);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%");
            });
        }

        return $query
            ->latest()
            ->paginate($perPage);
    }
}