<?php

namespace App\Services;

use App\Models\SchoolClass;

class SchoolClassService extends BaseService
{
    public function __construct(
        protected SchoolClass $schoolClass
    ) {
        $this->model = $schoolClass;

        $this->defaultRelations = [
            'enrollments.student',
            'classSubjects.subject',
        ];
    }

    public function getClasses(
        int $perPage = 20
    ) {
        return $this->model
            ->with([
                'classSubjects.subject',
            ])
            ->withCount('enrollments')
            ->orderBy('level_order')
            ->paginate($perPage);
    }
}