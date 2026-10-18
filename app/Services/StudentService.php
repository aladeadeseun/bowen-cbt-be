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
class StudentService extends BaseService
{
    public function __construct(
        protected Student $student
    ) {

        parent::__construct(
            ...Helper::getPermissionArg(ModuleEnum::STUDENTS)
        );
        
        $this->model = $student;

        $this->defaultRelations = [];
    }

    public function paginateStudents(Request $request) {

        $this->checkPermission(StudentEnum::VIEW_STUDENT->value);

        $query = $this->model
        ->with([
            'latestEnrollment.academicSession:id,name',
            'latestEnrollment.class:id,name',
        ]);

        // Filter by Active Enrollment Session & Class
        $academicSessionId  = Helper::isNumeric($request->input('academic_session_id'), false);
        $classId            = Helper::isNumeric($request->input('class_id'), false);

        if($academicSessionId || $classId){
            $query->whereHas('latestEnrollment', function ($q) use ($academicSessionId, $classId) {
                if ($academicSessionId) {
                    $q->where('academic_session_id', $academicSessionId);
                }
                if ($classId) {
                    $q->where('class_id', $classId);
                }
            });
        }
        
        $search = $request->input('search');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('student_number', 'like', "%{$search}%")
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

        $data = $request->validate([
            'student_number' => [
                'required',
                'string',
                'max:50',
                'unique:students,student_number',
            ],
            'first_name' => ['required', 'string', 'max:100'],
            'middle_name' => ['nullable', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'gender' => ['required', 'in:male,female'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:300'],
            'class_id' => ["required", 'integer', 'exists:classes,id'],
            'academic_session_id' => [ 
                'required', 
                'exists:academic_sessions,id', 
                new ActiveCurrentSession
            ],
        ]);

        $data['password'] = Hash::make("123456");

        //dd($data);

        return DB::transaction(function() use ($data){

            $academicSessionId = $data['academic_session_id'];
            $classId = $data['class_id'];
            $student = $this->model->create($data);

            $student->enrollments()->create([
                'academic_session_id'   => $academicSessionId,
                'class_id'              => $classId,
                'enrolled_at'           => now(),
            ]);

            return $student->fresh([
                'latestEnrollment.academicSession:id,name',
                'latestEnrollment.class:id,name',
            ]);
        });
    }

    public function updateStudent(int $id, Request $request): Student {
        
        $this->checkPermission(StudentEnum::EDIT_STUDENT->value);

        $student = $this->model->findOrFail($id);

        $data = $request->validate([
            'first_name' => ['sometimes', 'string', 'max:100'],
            'middle_name' => ['nullable', 'string', 'max:100'],
            'last_name' => ['sometimes', 'string', 'max:100'],
            'dob' => ['nullable', 'date'],
            'gender' => ['sometimes', 'in:male,female'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string'],
            'student_number' => [
                'sometimes',
                'string',
                'max:50',
                Rule::unique("students", "student_number")->ignore($student->id)
            ],
        ]);

        $student->update($data);

        return $student->fresh([
            'latestEnrollment.academicSession:id,name',
            'latestEnrollment.class:id,name',
        ]);
    }

    public function getCurrentEnrollment(int $studentId) {
        return $this->model
            ->findOrFail($studentId)
            ->enrollments()
            ->where('status', 'active')
            ->with([
                'academicSession',
                'schoolClass',
                'subjects',
            ])
            ->latest('enrolled_at')
            ->first();
    }

    function importStudent(Request $request){

        $this->checkPermission(StudentEnum::UPLOAD_STUDENT->value);

        $request->validate([
            'file'                => ['required', 'file', 'mimes:xlsx,csv,xls'],
            'academic_session_id' => [ 
                'required', 
                'exists:academic_sessions,id', 
                new ActiveCurrentSession
            ],
            'class_id'            => ['required', 'exists:classes,id'],
        ]);

        $studentImport = new StudentsImport(
            $request->input('academic_session_id'),
            $request->input('class_id')
        );

        try {
            Excel::import($studentImport, $request->file('file'));

            return $this->model
                ->with([
                    'latestEnrollment.academicSession:id,name',
                    'latestEnrollment.class:id,name',
                ])->whereIn("id", $studentImport->getStudentIdArray())->get();

        } catch (\Maatwebsite\Excel\Validators\ValidationException $e) {
            // Catches spreadsheet row-level validation errors
            $failures = $e->failures();
            
            $errors = [];
            $index = 0;
            foreach ($failures as $failure) {
                $errors["row".($index++)] = ["Row {$failure->row()} (" . implode(', ', $failure->errors()) . ")"];

                if($index > 10) break;
            }

            // return response()->json([
            //     'message' => 'The Excel file contains validation errors.',
            //     'errors' => $errors,
            // ], 422);

            throw new ImportException(
                //msg:"Import completed with errors. {$import->importedCount} row(s) imported, " . count($import->errors) . ' row(s) failed.',
                msg:'The Excel file contains validation errors.',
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
        return Excel::download(new StudentsTemplateExport(), 'student_import_template.xlsx');
    }
}