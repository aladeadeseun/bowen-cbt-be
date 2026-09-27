<?php

namespace App\Services;

use App\Exception\AppException;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Utility\Helper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class StudentEnrollmentService extends BaseService
{
    public function __construct(
        protected StudentEnrollment $enrollment
    ) {
        $this->model = $enrollment;

        $this->defaultRelations = [];
    }

    public function getEnrollments(Request $request) {

        $sessionId = Helper::isNumeric($request->session_id, false);

        $classId = Helper::isNumeric($request->input("class_id"), false);

        $query = $this->model->with($this->defaultRelations);

        if ($sessionId) {
            $query->where('academic_session_id',$sessionId);
        }

        if ($classId) {
            $query->where('class_id',$classId);
        }

        return $query->latest()->paginate($this->getPerPage($request));
    }

    public function enrollStudent(Request $request): StudentEnrollment {

        $data = $request->validate([
            'class_id' => ["required", 'integer', 'exists:classes,id'],
            'academic_session_id' => ["required", 'integer', 'exists:academic_sessions,id'],
            'student_id' => ["required", 'integer', 'exists:students,id'],
        ]);

        $enrollmentExist = StudentEnrollment::where(
            'student_id', 
            $data['student_id']
        )->limit(1)->first();

        if(!$enrollmentExist){
            throw new AppException("Student is already enrolled");
        }
        
        return $this->model->create($data);
    }

    public function promoteStudent(Request $request, int | string $currentEnrollmentId): StudentEnrollment {

        $data = $request->validate([
            'academic_session_id' => [
                'required',
                'exists:academic_sessions,id',
            ],
            'class_id' => [
                'required',
                'exists:classes,id',
            ],
        ]);

        return DB::transaction(function () use ($data, $currentEnrollmentId) {
            
            $current = $this->model
                ->with('student')
                ->findOrFail($currentEnrollmentId);

            if ($current->status !== 'active') {
                throw new AppException(
                    'Only an active enrollment can be promoted.'
                );
            }

            $newClassId     = $data['class_id'];
            $newSessionId   = $data['academic_session_id'];

            $existing = $this->model
                ->where('student_id', $current->student_id)
                ->where(
                    'academic_session_id',
                    $newSessionId
                )
                ->first();

            if ($existing) {
                throw new AppException(
                    'Student already has an enrollment for this academic session.'
                );
            }

            $current->update([
                'status' => 'promoted',
            ]);

            return $this->model->create([
                'student_id' => $current->student_id,
                'academic_session_id' => $newSessionId,
                'class_id' => $newClassId,
                'enrolled_at' => now(),
                'status' => 'active',
                'promoted_from_enrollment_id' => $current->id,
            ]);
        });
    }

    public function withdraw(
        Request $request, int $id
    ): StudentEnrollment {
        $enrollment = $this->model->findOrFail($id);

        $enrollment->update([
            'status' => 'withdrawn',
        ]);

        return $enrollment->fresh();
    }
}