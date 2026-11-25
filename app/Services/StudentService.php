<?php

namespace App\Services;

use App\Enums\ModuleEnum;
use App\Enums\Permissions\StudentEnum;
use App\Exception\ImportException;
use App\Exports\StudentsTemplateExport;
use App\Imports\StudentsImport;
use App\Models\Student;
use App\Rules\ActiveCurrentSession;
use App\Utility\Helper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\Validators\ValidationException;

class StudentService extends BaseService
{
    /** Relations returned with every student so the FE can show department, faculty, level and session. */
    private const DETAIL_RELATIONS = [
        'department:id,name,code,faculty_id',
        'department.faculty:id,name,code',
        'latestEnrollment.academicSession:id,name',
        'latestEnrollment.level:id,name,sequence_level',
    ];

    public function __construct(
        protected Student $student
    ) {

        parent::__construct(
            ...Helper::getPermissionArg(ModuleEnum::STUDENTS)
        );

        $this->model = $student;

        $this->defaultRelations = [];
    }

    public function paginateStudents(Request $request)
    {

        $this->checkPermission(StudentEnum::VIEW_STUDENT->value);

        $query = $this->model
            ->with(self::DETAIL_RELATIONS);

        // Filter by latest enrollment session & level
        $academicSessionId = Helper::isNumeric($request->input('academic_session_id'), false);
        $levelId = Helper::isNumeric($request->input('level_id'), false);

        if ($academicSessionId || $levelId) {
            $query->whereHas('latestEnrollment', function ($q) use ($academicSessionId, $levelId) {
                if ($academicSessionId) {
                    $q->where('academic_session_id', $academicSessionId);
                }
                if ($levelId) {
                    $q->where('level_id', $levelId);
                }
            });
        }

        // Filter by department, or by every department in a faculty
        $departmentId = Helper::isNumeric($request->input('department_id'), false);
        $facultyId = Helper::isNumeric($request->input('faculty_id'), false);

        if ($departmentId) {
            $query->where('department_id', $departmentId);
        } elseif ($facultyId) {
            $query->whereHas('department', fn ($q) => $q->where('faculty_id', $facultyId));
        }

        $search = $request->input('search');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('matric_number', 'like', "%{$search}%")
                    ->orWhere('first_name', 'like', "%{$search}%")
                    ->orWhere('middle_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%");
            });
        }

        return $query->latest()
            ->paginate($this->getPerPage($request));
    }

    public function createStudent(Request $request): Student
    {
        $this->checkPermission(StudentEnum::CREATE_STUDENT->value);

        $this->normaliseMatricNumber($request);

        $data = $request->validate([
            'matric_number' => [
                'required',
                'string',
                'max:50',
                'unique:students,matric_number',
            ],
            'department_id' => ['required', 'integer', Rule::exists('departments', 'id')->withoutTrashed()],
            'first_name' => ['required', 'string', 'max:100'],
            'middle_name' => ['nullable', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'gender' => ['required', 'in:male,female'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:300'],
            'level_id' => ['required', 'integer', Rule::exists('levels', 'id')->withoutTrashed()],
            'academic_session_id' => [
                'required',
                'exists:academic_sessions,id',
                new ActiveCurrentSession,
            ],
        ], [], ['department_id' => 'department', 'level_id' => 'level']);

        $data['password'] = Hash::make('123456');

        // dd($data);

        return DB::transaction(function () use ($data) {

            $academicSessionId = $data['academic_session_id'];
            $levelId = $data['level_id'];
            $student = $this->model->create($data);

            $student->enrollments()->create([
                'academic_session_id' => $academicSessionId,
                'level_id' => $levelId,
                'enrolled_at' => now(),
            ]);

            return $student->fresh(self::DETAIL_RELATIONS);
        });
    }

    public function updateStudent(int $id, Request $request): Student
    {

        $this->checkPermission(StudentEnum::EDIT_STUDENT->value);

        $student = $this->model->findOrFail($id);

        $this->normaliseMatricNumber($request);

        $data = $request->validate([
            'first_name' => ['sometimes', 'string', 'max:100'],
            'middle_name' => ['nullable', 'string', 'max:100'],
            'last_name' => ['sometimes', 'string', 'max:100'],
            'dob' => ['nullable', 'date'],
            'gender' => ['sometimes', 'in:male,female'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string'],
            'matric_number' => [
                'sometimes',
                'string',
                'max:50',
                Rule::unique('students', 'matric_number')->ignore($student->id),
            ],
            'department_id' => ['sometimes', 'integer', Rule::exists('departments', 'id')->withoutTrashed()],
        ], [], ['department_id' => 'department']);

        $student->update($data);

        return $student->fresh([
            'department:id,name,code,faculty_id',
            'department.faculty:id,name,code',
            'latestEnrollment.academicSession:id,name',
            'latestEnrollment.level:id,name,sequence_level',
        ]);
    }

    public function getCurrentEnrollment(int $studentId)
    {
        return $this->model
            ->findOrFail($studentId)
            ->enrollments()
            ->where('status', 'active')
            ->with([
                'academicSession',
                'level',
                'courses',
            ])
            ->latest('enrolled_at')
            ->first();
    }

    public function importStudent(Request $request)
    {

        $this->checkPermission(StudentEnum::UPLOAD_STUDENT->value);

        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,csv,xls'],
            'academic_session_id' => [
                'required',
                'exists:academic_sessions,id',
                new ActiveCurrentSession,
            ],
            'level_id' => ['required', Rule::exists('levels', 'id')->withoutTrashed()],
            'department_id' => ['required', Rule::exists('departments', 'id')->withoutTrashed()],
        ], [], ['department_id' => 'department', 'level_id' => 'level']);

        $studentImport = new StudentsImport(
            (int) $request->input('academic_session_id'),
            (int) $request->input('level_id'),
            (int) $request->input('department_id')
        );

        try {
            Excel::import($studentImport, $request->file('file'));

            return $this->model
                ->with(self::DETAIL_RELATIONS)
                ->whereIn('id', $studentImport->getStudentIdArray())->get();

        } catch (ValidationException $e) {
            // Catches spreadsheet row-level validation errors
            $failures = $e->failures();

            $errors = [];
            $index = 0;
            foreach ($failures as $failure) {
                $errors['row'.($index++)] = ["Row {$failure->row()} (".implode(', ', $failure->errors()).')'];

                if ($index > 10) {
                    break;
                }
            }

            // return response()->json([
            //     'message' => 'The Excel file contains validation errors.',
            //     'errors' => $errors,
            // ], 422);

            throw new ImportException(
                // msg:"Import completed with errors. {$import->importedCount} row(s) imported, " . count($import->errors) . ' row(s) failed.',
                msg: 'The Excel file contains validation errors.',
                errors: $errors,
                importedCount: $studentImport->getImportCount()
            );

        } catch (\Exception $e) {
            throw $e;
        }
    }

    public function downloadTemplate()
    {
        $this->checkPermission(StudentEnum::UPLOAD_STUDENT->value);

        return Excel::download(new StudentsTemplateExport, 'student_import_template.xlsx');
    }

    /**
     * Matric numbers are stored uppercase without surrounding spaces, e.g. "mmu/24/001 " becomes "MMU/24/001".
     */
    private function normaliseMatricNumber(Request $request): void
    {
        if ($request->filled('matric_number')) {
            $request->merge(['matric_number' => Helper::convertToUpperCase($request->input('matric_number'))]);
        }
    }
}
