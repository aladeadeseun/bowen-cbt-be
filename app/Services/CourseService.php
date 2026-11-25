<?php

namespace App\Services;

use App\Enums\ModuleEnum;
use App\Enums\Permissions\CourseEnum;
use App\Enums\Semester;
use App\Exception\AppException;
use App\Models\Course;
use App\Utility\Helper;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CourseService extends BaseService
{
    public function __construct(protected Course $course)
    {
        parent::__construct(...Helper::getPermissionArg(ModuleEnum::COURSE));

        $this->model = $course;

        $this->defaultRelations = ['level:id,name,sequence_level', 'departments:id,name,code,faculty_id'];
    }

    /**
     * Courses are used as dropdown data across the app, so viewing is not permission-gated.
     * Optional filters: faculty_id, department_id, level_id, semester, search (code or title).
     */
    public function getCourses(Request $request): Collection
    {
        $query = $this->model->newQuery()
            ->with($this->defaultRelations)
            ->withCount(['questions', 'exams']);

        if ($request->filled('department_id')) {
            $query->whereHas('departments', fn (Builder $q) => $q->where('departments.id', $request->integer('department_id')));
        } elseif ($request->filled('faculty_id')) {
            $query->whereHas('departments', fn (Builder $q) => $q->where('departments.faculty_id', $request->integer('faculty_id')));
        }

        if ($request->filled('level_id')) {
            $query->where('level_id', $request->integer('level_id'));
        }

        if ($request->filled('semester')) {
            $query->where('semester', $request->integer('semester'));
        }

        if ($request->filled('search')) {
            $search = '%'.trim($request->input('search')).'%';
            $query->where(fn (Builder $q) => $q->where('code', 'like', $search)->orWhere('title', 'like', $search));
        }

        return $query->orderBy('code')->get();
    }

    public function createCourse(Request $request): Course
    {
        $this->checkPermission(CourseEnum::CREATE_COURSE->value);

        $data = $this->validateCourse($request);

        return DB::transaction(function () use ($data) {
            $course = $this->createWithUnique(collect($data)->except('department_ids')->all(), 'code', $data['code']);

            $course->departments()->sync($data['department_ids']);

            return $course->load($this->defaultRelations)->loadCount(['questions', 'exams']);
        });
    }

    public function updateCourse(Request $request, int|string $id): Course
    {
        $this->checkPermission(CourseEnum::EDIT_COURSE->value);

        $course = $this->model->findOrFail($id);

        $data = $this->validateCourse($request, $course->id);

        return DB::transaction(function () use ($course, $data) {
            $course->update(collect($data)->except('department_ids')->all());

            $course->departments()->sync($data['department_ids']);

            return $course->fresh()->load($this->defaultRelations)->loadCount(['questions', 'exams']);
        });
    }

    public function deleteCourse(int|string $id): void
    {
        $this->checkPermission(CourseEnum::DELETE_COURSE->value);

        $course = $this->model->withCount(['questions', 'exams'])->findOrFail($id);

        if ($course->questions_count > 0 || $course->exams_count > 0) {
            throw new AppException('Course already has questions or exams and cannot be deleted.');
        }

        $course->delete();
    }

    /**
     * Normalises the course code so "ana201", "ANA201" and "ana 201" are all stored as "ANA 201".
     */
    private function normaliseCode(mixed $code): mixed
    {
        if (! is_string($code)) {
            return $code;
        }

        $code = preg_replace('/\s+/', '', strtoupper(trim($code)));

        return preg_replace('/^([A-Z]+)(\d+[A-Z]?)$/', '$1 $2', $code);
    }

    /**
     * @return array{code: string, title: string, level_id: int, semester: int, units: int, department_ids: array<int>}
     */
    private function validateCourse(Request $request, ?int $ignoreId = null): array
    {
        $request->merge([
            'code' => $this->normaliseCode($request->input('code')),
            'title' => Helper::convertToUpperCase($request->input('title')),
        ]);

        return $request->validate([
            'code' => [
                'required', 'string', 'max:20', 'regex:/^[A-Z]{2,5} \d{3}[A-Z]?$/',
                Rule::unique('courses', 'code')->withoutTrashed()->ignore($ignoreId),
            ],
            'title' => ['required', 'string', 'max:200'],
            'level_id' => ['required', 'integer', Rule::exists('levels', 'id')->withoutTrashed()],
            'semester' => ['required', 'integer', Rule::enum(Semester::class)],
            'units' => ['required', 'integer', 'between:0,20'],
            'department_ids' => ['required', 'array', 'min:1'],
            'department_ids.*' => ['integer', 'distinct', Rule::exists('departments', 'id')->withoutTrashed()],
        ], [
            'code.regex' => 'Invalid course code. Use a format such as ANA 201 or GST 101.',
            'department_ids.required' => 'Select at least one department offering this course.',
        ], [
            'level_id' => 'level',
            'department_ids' => 'departments',
        ]);
    }
}
