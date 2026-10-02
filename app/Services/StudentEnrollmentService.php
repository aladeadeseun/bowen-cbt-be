<?php

namespace App\Services;

use App\Enums\ModuleEnum;
use App\Enums\Permissions\StudentEnum;
use App\Exception\AppException;
use App\Models\SchoolClass;
use App\Models\StudentEnrollment;
use App\Utility\Helper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StudentEnrollmentService extends BaseService
{
    public function __construct(
        protected StudentEnrollment $enrollment
    ) {
        parent::__construct(
            ...Helper::getPermissionArg(ModuleEnum::STUDENTS)
        );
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

    public function reassignStudents(Request $request)
    {
        $this->checkPermission(StudentEnum::REASSIGN_STUDENT->value);

        $validated = $request->validate([
            'enrollment_ids'           => 'required|numeric|array',
            'enrollment_ids.*'         => 'exists:student_enrollments,id',
            'academic_session_id'   => 'nullable|exists:academic_sessions,id',
            'class_id'              => 'nullable|exists:classes,id',
        ]);

        // Prepare update payload dynamically based on what was provided
        $updateData = [];

        if ($request->filled('academic_session_id')) {
            $updateData['academic_session_id'] = $request->academic_session_id;
        }
        if ($request->filled('class_id')) {
            $updateData['class_id'] = $request->class_id;
        }

        if (empty($updateData)) {
            throw new AppException('No changes specified.');
        }

        //Only re-assign recently uploaded student
        StudentEnrollment::whereIn("id", $validated['enrollment_ids'])
            ->whereNull("promoted_from_enrollment_id")
            ->update($updateData);
    }

    public function changeStatus(Request $request)
    {
        
        $this->checkPermission(StudentEnum::CHANGE_STATUS->value);

        $validated = $request->validate([
            'enrollment_ids'    => 'required|numeric|array',
            'enrollment_ids.*'  => 'exists:student_enrollments,id',
            "status"            => [
                                    "bail", 
                                    "required", 
                                    "in:active,withdrawn,graduated,transferred"
                                ]
        ]);
        // Perform bulk update efficiently
        StudentEnrollment::whereIn("id", $validated['enrollment_ids'])->update(["status" => $validated['status']]);
    }

    public function promoteStudents(Request $request)
    {
        // Expecting an array of student IDs, the target class, and target session
        $validated = $request->validate([
            //'student_ids' => 'required|array',
            'enrollment_ids'    => 'required|numeric|array',
            'enrollment_ids.*'  => 'exists:student_enrollments,id',
            'target_class_id' => 'required|exists:classes,id',
            'target_session_id' => 'required|exists:academic_sessions,id',
        ]);

        // 1. Grab a sample student from the payload to verify their current state
        $sampleEnrollment = StudentEnrollment::findOrFail($request->$validated['enrollment_ids'][0]);
        
        // Assuming your students table tracks their last registration session
        $currentSessionId = $sampleEnrollment->academic_session_id; 

        // 2. Fetch target class and target session profiles
        $targetClass = Classes::findOrFail($request->target_class_id);
        $targetSessionId = $request->target_session_id;

        // 3. STRICT RULE ENFORCEMENT (+1 Math Check)
        if ($targetClass->sequence_level !== ($currentClass->sequence_level + 1)) {
            throw ValidationException::withMessages([
                'target_class_id' => 'Invalid promotion! You can only promote students to a class exactly one level above their current class.'
            ]);
        }

        if ($targetSessionId !== ($currentSessionId + 1)) {
            throw ValidationException::withMessages([
                'target_session_id' => 'Invalid promotion! The destination session must be exactly next session sequentially.'
            ]);
        }

        // 4. If validation passes, process the bulk promotion
        Student::whereIn('id', $request->student_ids)->update([
            'class_id' => $request->target_class_id,
            'academic_session_id' => $request->target_session_id,
            'is_promoted' => true // Updates your promotion warning system flag
        ]);

        return response()->json(['message' => 'Students successfully promoted one level up!']);
    }
}