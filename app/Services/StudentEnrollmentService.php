<?php

namespace App\Services;

use App\Models\Student;
use App\Models\StudentEnrollment;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class StudentEnrollmentService extends BaseService
{
    public function __construct(
        protected StudentEnrollment $enrollment
    ) {
        $this->model = $enrollment;

        $this->defaultRelations = [
            'student',
            'academicSession',
            'schoolClass',
            'subjects',
        ];
    }

    public function paginateEnrollments(
        int $perPage = 20,
        ?int $sessionId = null,
        ?int $classId = null
    ) {
        $query = $this->model->with(
            $this->defaultRelations
        );

        if ($sessionId) {
            $query->where(
                'academic_session_id',
                $sessionId
            );
        }

        if ($classId) {
            $query->where(
                'class_id',
                $classId
            );
        }

        return $query
            ->latest()
            ->paginate($perPage);
    }

    public function enrollStudent(
        array $data
    ): StudentEnrollment {
        return DB::transaction(function () use ($data) {
            return $this->model->create($data);
        });
    }

    public function promoteStudent(
        int $enrollmentId,
        int $newSessionId,
        int $newClassId
    ): StudentEnrollment {
        return DB::transaction(function () use (
            $enrollmentId,
            $newSessionId,
            $newClassId
        ) {
            $current = $this->model
                ->with('student')
                ->findOrFail($enrollmentId);

            if ($current->status !== 'active') {
                throw new RuntimeException(
                    'Only an active enrollment can be promoted.'
                );
            }

            $existing = $this->model
                ->where('student_id', $current->student_id)
                ->where(
                    'academic_session_id',
                    $newSessionId
                )
                ->first();

            if ($existing) {
                throw new RuntimeException(
                    'Student already has an enrollment for this academic session.'
                );
            }

            $current->update([
                'status' => 'promoted',
            ]);

            return $this->model->create([
                'student_id' => $current->student_id,
                'academic_session_id' => $newSessionId,
                'class_id' => $newClassId,
                'enrolled_at' => now(),
                'status' => 'active',
                'promoted_from_enrollment_id' => $current->id,
            ]);
        });
    }

    public function withdraw(
        int $id
    ): StudentEnrollment {
        $enrollment = $this->model->findOrFail($id);

        $enrollment->update([
            'status' => 'withdrawn',
        ]);

        return $enrollment->fresh();
    }
}