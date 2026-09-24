<?php

namespace App\Services;

use App\Models\AcademicSession;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class AcademicSessionService extends BaseService
{
    public function __construct(
        protected AcademicSession $academicSession
    ) {
        $this->model = $academicSession;

        $this->defaultRelations = [
            'enrollments',
            'classSubjects',
        ];
    }

    public function paginateSessions(
        int $perPage = 20
    ): LengthAwarePaginator {
        return $this->model
            ->withCount([
                'enrollments',
                'classSubjects',
                'exams',
            ])
            ->latest()
            ->paginate($perPage);
    }

    public function createSession(array $data): AcademicSession
    {
        return $this->model->create($data);
    }

    public function updateSession(
        int $id,
        array $data
    ): AcademicSession {
        $session = $this->model->findOrFail($id);

        $session->update($data);

        return $session->fresh();
    }

    public function setCurrent(
        int $id
    ): AcademicSession {
        $session = $this->model->findOrFail($id);

        $this->model
            ->whereKeyNot($id)
            ->update(['is_current' => false]);

        $session->update([
            'is_current' => true,
            'is_active' => true,
        ]);

        return $session->fresh();
    }
}