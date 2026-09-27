<?php

namespace App\Services;

use App\Models\AcademicSession;
use App\Models\Student;
use App\Utility\Helper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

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
            'enrollments.academicSession',
            'enrollments.schoolClass',
        ]);

        $enrollment_id = Helper::isNumeric($request->input('enrollment_id'), false);

        /**
         * // Filter by session through relation
         * $query->whereHas('studentAdmission.admission', function($query) use ($session) {
         *      $query->where("session", '=', $session);
         * });
         */

        if($enrollment_id){
            $query->whereHas("enrollments.academicSession", function($q) use ($enrollment_id) {
                $q->where("id", $enrollment_id);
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
            'addmission_number' => [
                'required',
                'string',
                'max:50',
                'unique:students,addmission_number',
            ],
            'first_name' => ['required', 'string', 'max:100'],
            'middle_name' => ['nullable', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'dob' => ['nullable', 'date'],
            'gender' => ['nullable', 'in:male,female'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'address' => ['nullable', 'string', 'max:300'],
            'is_active' => ['boolean'],
            'class_id' => ["required", 'integer', 'exists:classes,id'],
            'academic_session_id' => ["required", 'integer', 'exists:academic_sessions,id'],
        ]);

        

        return DB::transaction(function() use ($data){

            $academicSessionId = $data['academic_session_id'];
            $classId = $data['class_id'];
            $student = $this->model->create($data);

            return $student->enrollments()->create([
                'academic_session_id'   => $academicSessionId,
                'class_id'              => $classId,
                'enrolled_at'           => now(),
            ]);
        });
    }

    public function updateStudent(
        int $id,
        Request $request
    ): Student {
        
        $student = $this->model->findOrFail($id);

        $data = $request->validate([
            'first_name' => ['sometimes', 'string', 'max:100'],
            'middle_name' => ['nullable', 'string', 'max:100'],
            'last_name' => ['sometimes', 'string', 'max:100'],
            'dob' => ['nullable', 'date'],
            'gender' => ['nullable', 'in:male,female'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => [
                'nullable',
                'required',
                'string',
                'max:70',
                'unique:users,email',
            ],
            'address' => ['nullable', 'string'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $student->update($data);

        return $student->fresh($this->defaultRelations);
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