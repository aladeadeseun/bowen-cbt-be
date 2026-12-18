<?php

namespace App\Services;

use App\Enums\ModuleEnum;
use App\Enums\Permissions\CourseEnum;
use App\Enums\SemesterTypeEnum;
use App\Exception\AppException;
use App\Exception\ImportException;
use App\Exports\CoursesTemplateExport;
use App\Imports\CoursesImport;
use App\Models\Course;
use App\Models\Department;
use App\Models\Level;
use App\Models\Semester;
use App\Utility\Helper;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class CourseService extends BaseService
{
    public function __construct(protected Course $course)
    {
        parent::__construct(...Helper::getPermissionArg(ModuleEnum::COURSE));

        $this->model = $course;

        $this->defaultRelations = ['level:id,name,sequence_level', 'semester:id,name,sequence', 'departments:id,name,code,faculty_id'];
    }

    /**
     * Courses are used as dropdown data across the app, so viewing is not permission-gated.
     * Optional filters: faculty_id, department_id, level_id, semester_id, search (code or title).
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

        if ($request->filled('semester_id')) {
            $query->where('semester_id', $request->integer('semester_id'));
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
     * Downloads the Excel template for bulk course upload.
     */
    public function downloadTemplate(): BinaryFileResponse
    {
        $this->checkPermission(CourseEnum::CREATE_COURSE->value);

        return Excel::download(new CoursesTemplateExport, 'course_upload_template.xlsx');
    }

    /**
     * Creates courses from the first sheet of an uploaded Excel file; an existing code updates that course.
     * Every row is validated first and nothing is saved if any row is invalid.
     *
     * @return array{created: int, updated: int}
     */
    public function importCourses(Request $request): array
    {
        $this->checkPermission(CourseEnum::CREATE_COURSE->value);

        $request->validate(['file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:5120']]);

        $rows = Excel::toCollection(new CoursesImport, $request->file('file'))->first() ?? collect();

        if ($rows->isEmpty()) {
            throw new AppException('The uploaded file has no course rows.');
        }

        $missing = array_diff(CoursesTemplateExport::HEADINGS, array_keys($rows->first()->toArray()));
        if ($missing !== []) {
            throw new AppException('The file is missing these columns: '.implode(', ', $missing).'. Download a new template.');
        }

        // courses are taught in regular semesters only; a resit period (ERP) takes courses from any of them
        $semesterIds = Semester::where('type', SemesterTypeEnum::REGULAR->value)->pluck('id', 'name')->mapWithKeys(fn ($id, $name) => [strtolower(trim($name)) => $id]);
        $levelIds = Level::pluck('id', 'name')->mapWithKeys(fn ($id, $name) => [strtolower(trim($name)) => $id]);
        $departmentIds = Department::pluck('id', 'code')->mapWithKeys(fn ($id, $code) => [strtoupper(trim($code)) => $id]);
        $existingCodes = $this->model->pluck('id', 'code');

        $prepared = [];
        $errors = [];
        $seenCodes = [];

        foreach ($rows as $index => $row) {
            $rowNumber = $index + 2;

            $departmentCodes = collect(preg_split('/[,;]/', (string) $row['department_codes']))
                ->map(fn ($c) => strtoupper(trim($c)))->filter()->unique()->values();
            $unknownDepartments = $departmentCodes->reject(fn ($c) => $departmentIds->has($c));

            $data = [
                'code' => $this->normaliseCode(trim((string) $row['code'])),
                'title' => Helper::convertToUpperCase(trim((string) $row['title'])),
                'level_id' => $levelIds->get(strtolower(trim((string) $row['level']))),
                'semester_id' => $semesterIds->get(strtolower(trim((string) $row['semester']))),
                'units' => $row['units'],
                'department_ids' => $departmentCodes->map(fn ($c) => $departmentIds->get($c))->filter()->values()->all(),
            ];

            $validator = Validator::make($data, [
                'code' => ['required', 'string', 'max:20', 'regex:/^[A-Z]{2,5}(-[A-Z]{2,5})?:? \d{3}[A-Z]?$/'],
                'title' => ['required', 'string', 'max:200'],
                'level_id' => ['required'],
                'semester_id' => ['required'],
                'units' => ['required', 'integer', 'between:0,20'],
                'department_ids' => ['required', 'array', 'min:1'],
            ], [
                'code.regex' => 'invalid course code (use a format such as GST 111, ANA: 201 or BUI-LIB 101)',
                'level_id.required' => "unknown level \"{$row['level']}\"",
                'semester_id.required' => "unknown semester \"{$row['semester']}\"",
                'department_ids.*' => 'at least one valid department code is required',
            ]);

            $rowErrors = $validator->errors()->all();

            if ($unknownDepartments->isNotEmpty()) {
                $rowErrors[] = 'unknown department code(s): '.$unknownDepartments->implode(', ');
            }

            if (is_string($data['code']) && isset($seenCodes[$data['code']])) {
                $rowErrors[] = "course code {$data['code']} is repeated (first on row {$seenCodes[$data['code']]})";
            }

            if ($rowErrors !== []) {
                $errors['row'.count($errors)] = ["Row {$rowNumber} (".implode(', ', $rowErrors).')'];
            } else {
                $seenCodes[$data['code']] = $rowNumber;
                $prepared[] = $data;
            }

            if (count($errors) >= 10) {
                break;
            }
        }

        if ($errors !== []) {
            throw new ImportException(msg: 'The Excel file contains validation errors. No course was saved.', errors: $errors, importedCount: 0);
        }

        $hasUpdates = collect($prepared)->contains(fn ($d) => $existingCodes->has($d['code']));
        if ($hasUpdates) {
            $this->checkPermission(CourseEnum::EDIT_COURSE->value);
        }

        return DB::transaction(function () use ($prepared, $existingCodes) {
            $created = 0;
            $updated = 0;

            foreach ($prepared as $data) {
                $course = $this->model->newQuery()->updateOrCreate(
                    ['code' => $data['code']],
                    collect($data)->except('department_ids')->all()
                );
                $course->departments()->sync($data['department_ids']);

                $existingCodes->has($data['code']) ? $updated++ : $created++;
            }

            return ['created' => $created, 'updated' => $updated];
        });
    }

    /**
     * Normalises the course code so "ana201", "ANA201" and "ana 201" are all stored as "ANA 201".
     */
    private function normaliseCode(mixed $code): mixed
    {
        if (! is_string($code)) {
            return $code;
        }

        // "bui - lib101" -> "BUI-LIB 101", "ana:201" -> "ANA: 201": drop spaces, then one space before the number
        $code = preg_replace('/\s+/', '', strtoupper(trim($code)));

        return preg_replace('/^([A-Z]+(?:-[A-Z]+)?:?)(\d+[A-Z]?)$/', '$1 $2', $code);
    }

    /**
     * @return array{code: string, title: string, level_id: int, semester_id: int, units: int, department_ids: array<int>}
     */
    private function validateCourse(Request $request, ?int $ignoreId = null): array
    {
        $request->merge([
            'code' => $this->normaliseCode($request->input('code')),
            'title' => Helper::convertToUpperCase($request->input('title')),
        ]);

        return $request->validate([
            'code' => [
                'required', 'string', 'max:20', 'regex:/^[A-Z]{2,5}(-[A-Z]{2,5})?:? \d{3}[A-Z]?$/',
                Rule::unique('courses', 'code')->withoutTrashed()->ignore($ignoreId),
            ],
            'title' => ['required', 'string', 'max:200'],
            'level_id' => ['required', 'integer', Rule::exists('levels', 'id')->withoutTrashed()],
            'semester_id' => [
                'required', 'integer',
                // a resit period (ERP) has no courses of its own
                Rule::exists('semesters', 'id')->withoutTrashed()->where('type', SemesterTypeEnum::REGULAR->value),
            ],
            'units' => ['required', 'integer', 'between:0,20'],
            'department_ids' => ['required', 'array', 'min:1'],
            'department_ids.*' => ['integer', 'distinct', Rule::exists('departments', 'id')->withoutTrashed()],
        ], [
            'code.regex' => 'Invalid course code. Use a format such as GST 111, ANA: 201 or BUI-LIB 101.',
            'department_ids.required' => 'Select at least one department offering this course.',
            'semester_id.exists' => 'Select the regular semester the course is taught in. Resit periods such as ERP take courses from any semester.',
        ], [
            'level_id' => 'level',
            'semester_id' => 'semester',
            'department_ids' => 'departments',
        ]);
    }
}
