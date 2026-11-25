<?php

namespace App\Services;

use App\Enums\ModuleEnum;
use App\Enums\Permissions\CourseEnum;
use App\Enums\StudentEnrollmentEnum;
use App\Models\AcademicSession;
use App\Models\Course;
use App\Models\StudentEnrollment;
use App\Utility\Helper;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Admins add students to courses (no self-registration). Assignments are per enrollment, so per academic session.
 */
class CourseStudentService extends BaseService
{
    private const ENROLLMENT_RELATIONS = [
        'student:id,first_name,last_name,middle_name,matric_number,photo,department_id',
        'student.department:id,name,code',
        'level:id,name,sequence_level',
    ];

    public function __construct(protected Course $course)
    {
        parent::__construct(...Helper::getPermissionArg(ModuleEnum::COURSE));

        $this->model = $course;
    }

    /**
     * Students added to the course for the current academic session.
     */
    public function getCourseStudents(int|string $courseId): Collection
    {
        $this->checkPermission(CourseEnum::ASSIGN_STUDENTS->value);

        $course = $this->model->findOrFail($courseId);
        $session = AcademicSession::getCurrentAcademicSession(true);

        return $course->enrollments()
            ->with(self::ENROLLMENT_RELATIONS)
            ->where('student_enrollments.academic_session_id', $session->id)
            ->get();
    }

    /**
     * Active current-session students not yet on the course.
     * Without `search`: students in the course's level and departments (the default list, pre-ticked on the FE).
     * With `search`: any student matching matric number or name, for carry-overs and cross-department students.
     */
    public function getCandidates(Request $request, int|string $courseId): Collection
    {
        $this->checkPermission(CourseEnum::ASSIGN_STUDENTS->value);

        $course = $this->model->with('departments:id')->findOrFail($courseId);
        $session = AcademicSession::getCurrentAcademicSession(true);

        $query = $this->activeEnrollments($session->id)
            ->with(self::ENROLLMENT_RELATIONS)
            ->whereDoesntHave('courses', fn (Builder $q) => $q->where('courses.id', $course->id));

        $search = trim((string) $request->input('search'));

        if ($search !== '') {
            $query->whereHas('student', fn (Builder $q) => $q
                ->where('matric_number', 'like', "%{$search}%")
                ->orWhere('first_name', 'like', "%{$search}%")
                ->orWhere('last_name', 'like', "%{$search}%"))
                ->limit(50);
        } else {
            $query->where('level_id', $course->level_id)
                ->whereHas('student', fn (Builder $q) => $q->whereIn('department_id', $course->departments->pluck('id')));
        }

        return $query->get();
    }

    /**
     * Adds students to the course. Only active enrollments in the current session are accepted.
     *
     * @return array<int> the enrollment ids that are now on the course
     */
    public function addStudents(Request $request, int|string $courseId): array
    {
        $this->checkPermission(CourseEnum::ASSIGN_STUDENTS->value);

        $course = $this->model->findOrFail($courseId);
        $session = AcademicSession::getCurrentAcademicSession(true);

        $validated = $request->validate([
            'enrollment_ids' => ['required', 'array', 'min:1'],
            'enrollment_ids.*' => ['integer', 'distinct'],
        ]);

        $ids = $this->activeEnrollments($session->id)
            ->whereIn('id', $validated['enrollment_ids'])
            ->pluck('id')
            ->all();

        DB::transaction(fn () => $course->enrollments()->syncWithoutDetaching($ids));

        return $ids;
    }

    /**
     * Removes students from the course.
     *
     * @return array<int> the enrollment ids removed
     */
    public function removeStudents(Request $request, int|string $courseId): array
    {
        $this->checkPermission(CourseEnum::ASSIGN_STUDENTS->value);

        $course = $this->model->findOrFail($courseId);

        $validated = $request->validate([
            'enrollment_ids' => ['required', 'array', 'min:1'],
            'enrollment_ids.*' => ['integer'],
        ]);

        $course->enrollments()->detach($validated['enrollment_ids']);

        return $validated['enrollment_ids'];
    }

    private function activeEnrollments(int $sessionId): Builder
    {
        return StudentEnrollment::query()
            ->where('academic_session_id', $sessionId)
            ->where('status', StudentEnrollmentEnum::ACTIVE->value);
    }
}
