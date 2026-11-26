<?php

namespace App\Services;

use App\Enums\ModuleEnum;
use App\Enums\Permissions\LecturerEnum;
use App\Enums\UserType;
use App\Models\LecturerCourseAssignment;
use App\Models\User;
use App\Utility\Helper;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Assigns lecturers (staff users) to courses. A course can have several lecturers.
 */
class LecturerCourseAssignmentService extends BaseService
{
    public function __construct(protected LecturerCourseAssignment $assignment)
    {
        parent::__construct(...Helper::getPermissionArg(ModuleEnum::LECTURER));

        $this->model = $assignment;

        $this->defaultRelations = [
            'course:id,code,title,level_id,semester_id', 'course.semester:id,name,sequence',
            'course.level:id,name',
            'course.departments:id,name,code',
            'lecturer:id,name',
        ];
    }

    /**
     * Optional filters: course_id, level_id, department_id, semester_id, search (lecturer name).
     */
    public function paginateAssignments(Request $request): LengthAwarePaginator
    {
        $this->checkPermission(LecturerEnum::VIEW_LECTURER->value);

        $query = $this->model->newQuery()->with($this->defaultRelations);

        if ($request->filled('course_id')) {
            $query->where('course_id', $request->integer('course_id'));
        }

        $query->whereHas('course', function (Builder $q) use ($request) {
            if ($request->filled('level_id')) {
                $q->where('level_id', $request->integer('level_id'));
            }
            if ($request->filled('semester_id')) {
                $q->where('semester_id', $request->integer('semester_id'));
            }
            if ($request->filled('department_id')) {
                $q->whereHas('departments', fn (Builder $d) => $d->where('departments.id', $request->integer('department_id')));
            }
        });

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->whereHas('lecturer', fn (Builder $q) => $q->where('name', 'like', "%{$search}%"));
        }

        return $query->latest()->paginate($this->getPerPage($request));
    }

    /**
     * Creates the assignment, or updates the question permissions if the lecturer already has the course.
     */
    public function assignLecturer(Request $request): LecturerCourseAssignment
    {
        $this->checkPermission(LecturerEnum::ASSIGN_LECTURER->value);

        $data = $request->validate([
            'lecturer_id' => [
                'required', 'integer',
                Rule::exists('users', 'id')->where('is_active', true)->whereNot('user_type', UserType::ADMIN->value),
            ],
            'course_id' => ['required', 'integer', Rule::exists('courses', 'id')->withoutTrashed()],
            'can_create_questions' => ['required', 'boolean'],
            'can_edit_questions' => ['required', 'boolean'],
        ], [], ['lecturer_id' => 'lecturer', 'course_id' => 'course']);

        $assignment = $this->model->updateOrCreate(
            ['lecturer_id' => $data['lecturer_id'], 'course_id' => $data['course_id']],
            $data
        );

        return $assignment->load($this->defaultRelations);
    }

    public function removeAssignment(int|string $id): void
    {
        $this->checkPermission(LecturerEnum::ASSIGN_LECTURER->value);

        $this->model->findOrFail($id)->delete();
    }

    /**
     * Courses assigned to the logged-in lecturer.
     */
    public function myCourses(Request $request): Collection
    {
        return $this->model->newQuery()
            ->with($this->defaultRelations)
            ->where('lecturer_id', $request->user()->id)
            ->latest()
            ->get();
    }

    /**
     * Active non-admin staff that can be assigned to courses.
     */
    public function getAssignableLecturers(): Collection|array
    {
        if (! $this->checkPermission(LecturerEnum::ASSIGN_LECTURER->value, false)) {
            return [];
        }

        return User::select('name', 'id')
            ->where('user_type', '<>', UserType::ADMIN->value)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
    }
}
