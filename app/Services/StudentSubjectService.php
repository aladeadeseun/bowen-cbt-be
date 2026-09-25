<?php

namespace App\Services;

use App\Models\StudentSubject;
use App\Utility\Helper;
use Illuminate\Http\Request;

class StudentSubjectService extends BaseService
{
    public function __construct(
        protected StudentSubject $studentSubject
    ) {
        $this->model = $studentSubject;

        $this->defaultRelations = [
            'studentEnrollment.student',
            'studentEnrollment.schoolClass',
            'subject',
        ];
    }

    public function assignSubjectToStudent(Request $request): StudentSubject {

        $data = $request->validate([
            'student_enrollment_id' => [
                'required',
                'integer',
                'exists:student_enrollments,id',
            ],
            'subject_id' => [
                'required',
                'integer',
                'exists:subjects,id',
            ],
        ]);

        return $this->model->create($data);
    }

    public function getStudentSubjects(Request $request,) {

        $query = $this->model->with($this->defaultRelations);

        $enrollmentId = Helper::isNumeric($request->input('enrollment_id'), false);

        if ($enrollmentId) {
            $query->where('student_enrollment_id', $enrollmentId);
        }

        return $query->latest()->get();
    }
}