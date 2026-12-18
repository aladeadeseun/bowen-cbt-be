<?php

namespace App\Services;

use App\Enums\ModuleEnum;
use App\Enums\Permissions\StudentEnum;
use App\Enums\StudentEnrollmentEnum;
use App\Exception\AppException;
use App\Exception\ValidationBagsException;
use App\Models\AcademicSession;
use App\Models\Level;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Utility\Helper;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class StudentEnrollmentService extends BaseService
{
    public function __construct(
        protected StudentEnrollment $enrollment
    ) {
        parent::__construct(
            ...Helper::getPermissionArg(ModuleEnum::STUDENTS)
        );
        $this->model = $enrollment;

        $this->defaultRelations = [];
    }

    /** Relations returned with every enrollment row. */
    private const LIST_RELATIONS = [
        'student:id,first_name,last_name,middle_name,matric_number,photo,department_id',
        'student.department:id,name,code',
        'academicSession:id,name',
        'level:id,name,sequence_level',
    ];

    /**
     * Optional `department_id` query filter, applied through the student's department.
     */
    private function filterByDepartment(Builder $query, Request $request): Builder
    {
        $departmentId = Helper::isNumeric($request->input('department_id'), false);

        if ($departmentId) {
            $query->whereHas('student', fn (Builder $q) => $q->where('department_id', $departmentId));
        }

        return $query;
    }

    /**
     * The last level a student can be promoted to (e.g. 600 Level for MBBS).
     */
    private function highestLevelSequence(): int
    {
        return (int) Level::withoutTrashed()->max('sequence_level');
    }

    public function getEnrollments(Request $request, string|int $level_id)
    {
        $this->checkPermission(StudentEnum::CHANGE_STATUS->value);

        $query = $this->model->newQuery()
            ->with(self::LIST_RELATIONS)
            ->select('id', 'student_id', 'level_id', 'academic_session_id', 'status')
            ->where('level_id', $level_id);

        return $this->filterByDepartment($query, $request)->get();
    }

    /**
     * Move newly added students (not promoted ones) to a different level, department, or both.
     * Level is on the enrollment; department (and so faculty) is on the student.
     */
    public function reassignStudents(Request $request)
    {
        $this->checkPermission(StudentEnum::REASSIGN_STUDENT->value);

        $validated = $request->validate([
            'enrollment_ids' => 'required|array|min:1',
            'enrollment_ids.*' => 'integer|exists:student_enrollments,id',
            'level_id' => ['nullable', 'required_without:department_id', 'integer', Rule::exists('levels', 'id')->withoutTrashed()],
            'department_id' => ['nullable', 'required_without:level_id', 'integer', Rule::exists('departments', 'id')->withoutTrashed()],
        ], [
            'level_id.required_without' => 'Select a new level, a new department, or both.',
            'department_id.required_without' => 'Select a new level, a new department, or both.',
        ], ['level_id' => 'level', 'department_id' => 'department']);

        $levelId = $validated['level_id'] ?? null;
        $departmentId = $validated['department_id'] ?? null;

        // Only re-assign recently uploaded students
        $enrollments = StudentEnrollment::select('id', 'student_id')
            ->whereIn('id', $validated['enrollment_ids'])
            ->whereNull('promoted_from_enrollment_id')
            ->get();

        DB::transaction(function () use ($enrollments, $levelId, $departmentId) {
            if ($levelId) {
                StudentEnrollment::whereIn('id', $enrollments->pluck('id'))->update(['level_id' => $levelId]);
            }

            if ($departmentId) {
                Student::whereIn('id', $enrollments->pluck('student_id'))->update(['department_id' => $departmentId]);
            }
        });

        return $enrollments->map(fn (StudentEnrollment $e) => ['id' => $e->id])->values();
    }

    public function changeStatus(Request $request, string|int $level_id)
    {
        $level = Level::findOrFail($level_id);

        $this->checkPermission(StudentEnum::CHANGE_STATUS->value);

        $validated = $request->validate([
            'enrollment_ids' => 'required|array',
            'enrollment_ids.*' => 'exists:student_enrollments,id',
            'status' => [
                'bail',
                'required',
                'in:active,withdrawn,graduated,transferred',
            ],
        ]);

        if ($validated['status'] === StudentEnrollmentEnum::PROMOTED) {
            throw new AppException('You are not permitted to change to this status.');
        }
        // Perform bulk update efficiently
        StudentEnrollment::whereIn('id', $validated['enrollment_ids'])
            ->where('level_id', $level->id)
            ->update(['status' => $validated['status']]);
    }

    public function reversePromotion(Request $request, int|string $currentEnrollmentId)
    {
        $this->checkPermission(StudentEnum::WITHDRAWN_PROMOTION->value);

        $currentEnrollmentId = Helper::isNumeric($currentEnrollmentId);

        return DB::transaction(function () use ($currentEnrollmentId) {
            // 1. Find the erroneous active enrollment
            $currentEnrollment = StudentEnrollment::findOrFail($currentEnrollmentId);

            // Safety check: ensure this record actually came from a promotion
            if (! $currentEnrollment->promoted_from_enrollment_id) {
                throw new AppException(
                    "This student's enrollment was not a result of a promotion, so it cannot be reversed this way."
                );
            }

            // 2. Find the previous enrollment record it was promoted from
            $previousEnrollment = StudentEnrollment::findOrFail($currentEnrollment->promoted_from_enrollment_id);

            // 3. Reactivate the previous enrollment
            $previousEnrollment->update([
                'status' => StudentEnrollmentEnum::ACTIVE->value,
            ]);

            // 4. Delete the erroneous promotion record
            // (Note: Use delete() if no CBT exams/scores have been tied to this new session yet.
            // If exams have been written, consider setting status to 'cancelled' instead of deleting).
            // $currentEnrollment->delete();
            $currentEnrollment->update([
                'status' => StudentEnrollmentEnum::CANCELLED->value,
            ]);
        });
    }

    public function promoteStudents(Request $request, string|int $next_level_id)
    {
        $this->checkPermission(StudentEnum::PROMOTE_STUDENT->value);

        // I use scope here, the definition is in the Academic Session
        // $currentAcadSession = AcademicSession::select()->current()->first();

        // 1. Automatically fetch the current active academic session
        $currentAcadSession = AcademicSession::getCurrentAcademicSession(true);

        $request->merge(['next_level_id' => $next_level_id]);

        // Expecting an array of enrollment IDs and the target level
        $validated = $request->validate([
            'next_level_id' => [
                'required',
                'numeric',
                Rule::exists('levels', 'id')->withoutTrashed(),
            ],
            // 'student_ids' => 'required|array',
            'enrollment_ids' => 'required|array',
            'enrollment_ids.*' => 'numeric|exists:student_enrollments,id',
        ]);

        $currentSession = explode('/', $currentAcadSession->name);

        if (
            count($currentSession) !== 2
            || ! is_numeric($currentSession[0])
            || ! is_numeric($currentSession[1])
            || ((intval($currentSession[1] - intval($currentSession[0]))) !== 1)
        ) {
            throw new AppException('Invalid current session '.$currentAcadSession->name);
        }

        $currentSession = intval($currentSession[1]);

        $nextLevel = Level::withoutTrashed()
            ->select('id', 'name', 'sequence_level')
            ->findOrFail($validated['next_level_id']);

        $highestSequence = $this->highestLevelSequence();

        // get all enrollment and group by current academic session and level
        $enrollments = StudentEnrollment::with([
            'student:id,first_name,last_name',
            'level:id,sequence_level,name',
            'academicSession:id,name',
        ])
            ->whereIn('id', $validated['enrollment_ids'])
            ->get();
        $errors = [];

        $mapper = [];

        foreach ($enrollments as $e) {

            // limit error count to 10
            if (count($errors) > 10) {
                break;
            }

            if (! $e->student) {
                $errors[$e->id] = (
                    'Student not found'
                );

                continue;
            }

            $stdName = ($e->student->last_name ?? 'Unknown').' '.($e->student->first_name ?? 'Unknown');

            // dd($e->status, StudentEnrollmentEnum::ACTIVE->value);

            if ($e->status !== StudentEnrollmentEnum::ACTIVE->value) {
                $errors[$e->id] = ([
                    "{$stdName} status is ".$e->status.'. Only active student enrollment can be promoted.',
                ]);

                continue;
            }
            if (! $e->level) {
                $errors[$e->id] = [
                    $stdName.' current level cannot be determined.',
                ];

                continue;
            }
            if ($e->level->sequence_level >= $highestSequence) {
                $errors[$e->id] = [
                    $stdName.' is already in '.$e->level->name.', the final level, and cannot be promoted. Change the status to graduated instead.',
                ];

                continue;
            }
            if (($e->level->sequence_level + 1) !== $nextLevel->sequence_level) {
                $errors[$e->id] = [
                    $stdName.' can only be promoted to the level directly above '.$e->level->name.'.',
                ];

                continue;
            }

            if (! $e->academicSession) {
                $errors[$e->id] = [
                    "cannot find current admission session for {$stdName}",
                ];

                continue;
            }

            $years = explode('/', $e->academicSession->name);

            if (
                count($years) !== 2
                || ! is_numeric($years[0])
                || ! is_numeric($years[1])
                || ((intval($years[1] - intval($years[0]))) !== 1)
            ) {
                $errors[$e->id] = [
                    "{$stdName} has an invalid current session ".$e->academicSession->name,
                ];

                continue;
            }

            if ($currentSession <= intval($years[1])) {
                $errors[$e->id] = [
                    "You cannot promote {$stdName} to the same session.",
                ];

                continue;
            }
            $mapper[$e->id] = $e->student->id;
        }// end foreach

        if (count($errors) > 0) {
            throw new ValidationBagsException('Promotion errors', $errors);
        }

        $currentAcademicSessionId = $currentAcadSession->id;
        $nextLevelId = $nextLevel->id;

        DB::transaction(function () use ($mapper, $currentAcademicSessionId, $nextLevelId) {
            foreach ($mapper as $enrollmentId => $studentId) {

                // Mark old enrollment as promoted
                StudentEnrollment::where('id', $enrollmentId)
                    ->update(['status' => StudentEnrollmentEnum::PROMOTED]);

                // Create new enrollment record
                StudentEnrollment::create([
                    'student_id' => $studentId,
                    'academic_session_id' => $currentAcademicSessionId,
                    'level_id' => $nextLevelId,
                    'status' => 'active',
                    'promoted_from_enrollment_id' => $enrollmentId,
                    'enrolled_at' => now(),
                ]);
            }
        });

        return array_keys($mapper);
    }

    public function getStudentForPromotion(Request $request, string|int $level_id): array
    {
        $this->checkPermission(StudentEnum::PROMOTE_STUDENT->value);

        $level = Level::findOrFail($level_id);

        $query = StudentEnrollment::query()
            ->with(self::LIST_RELATIONS)
            ->select('id', 'student_id', 'level_id', 'academic_session_id', 'promoted_from_enrollment_id')
            ->where('level_id', $level->id)
            ->where('status', StudentEnrollmentEnum::ACTIVE);

        return [
            'enrollments' => $this->filterByDepartment($query, $request)->get(),
            // empty when the level is the final level
            'nextLevel' => Level::select('id', 'name')
                ->where('sequence_level', $level->sequence_level + 1)
                ->withoutTrashed()
                ->get(),
        ];
    }

    public function getStudentForReAssignment(Request $request, string|int $level_id)
    {
        $this->checkPermission(StudentEnum::REASSIGN_STUDENT->value);

        $level = Level::findOrFail($level_id);

        $currentAcademicSession = AcademicSession::getCurrentAcademicSession(false);

        if (! $currentAcademicSession) {
            return [];
        }

        $query = StudentEnrollment::query()
            ->with(self::LIST_RELATIONS)
            ->select('id', 'student_id', 'level_id', 'academic_session_id', 'promoted_from_enrollment_id')
            ->where('level_id', $level->id)
            ->whereNull('promoted_from_enrollment_id');

        return $this->filterByDepartment($query, $request)->get();
    }
}
