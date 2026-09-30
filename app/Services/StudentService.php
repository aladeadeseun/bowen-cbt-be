<?php

namespace App\Services;

use App\Models\Student;
use App\Utility\Helper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class StudentService extends BaseService
{
    public function __construct(
        protected Student $student
    ) {
        $this->model = $student;

        $this->defaultRelations = [];
    }

    public function paginateStudents(Request $request) {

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
            'academic_session_id' => ["required", 'integer', 'exists:academic_sessions,id'],
        ]);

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
}