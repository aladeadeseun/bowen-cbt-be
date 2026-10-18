<?php

namespace App\Services;

use App\Enums\ModuleEnum;
use App\Enums\Permissions\EnrollmentStatusEnum;
use App\Enums\Permissions\StudentEnum;
use App\Enums\StudentEnrollmentEnum;
use App\Exception\AppException;
use App\Exception\ValidationBagsException;
use App\Models\AcademicSession;
use App\Models\SchoolClass;
use App\Models\StudentEnrollment;
use App\Utility\Helper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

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

    public function getEnrollments(Request $request, string | int $class_id) {

        $this->checkPermission(StudentEnum::CHANGE_STATUS->value);

        return $this->model->with([
            "student:id,first_name,last_name,middle_name,student_number,photo",
            "academicSession:id,name",
            "class:id,name"
        ])
            ->select("id", "student_id", "class_id", "academic_session_id", "status")
            ->where("class_id", $class_id)->get();
    }

    public function reassignStudents(Request $request)
    {
        $this->checkPermission(StudentEnum::REASSIGN_STUDENT->value);

        $validated = $request->validate([
            'enrollment_ids'        => 'required|array',
            'enrollment_ids.*'      => 'exists:student_enrollments,id',
            'class_id'              => 'required|integer|exists:classes,id',
        ]);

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
        
        return StudentEnrollment::select("id")
            ->whereIn("id", $validated['enrollment_ids'])
            ->where('class_id',$validated['class_id'])
            ->get();
    }

    public function changeStatus(Request $request, string | int $class_id)
    {
        $class = SchoolClass::findOrFail($class_id);

        $this->checkPermission(StudentEnum::CHANGE_STATUS->value);

        $validated = $request->validate([
            'enrollment_ids'    => 'required|array',
            'enrollment_ids.*'  => 'exists:student_enrollments,id',
            "status"            => [
                                    "bail", 
                                    "required", 
                                    "in:active,withdrawn,graduated,transferred"
                                ]
        ]);

        if($validated['status'] === StudentEnrollmentEnum::PROMOTED){
            throw new AppException("You are not permitted to change to this status.");
        }
        // Perform bulk update efficiently
        StudentEnrollment::whereIn("id", $validated['enrollment_ids'])
            ->where("class_id", $class->id)
            ->update(["status" => $validated['status']]);
    }

    public function reversePromotion(Request $request, int | string $currentEnrollmentId)
    {
        $this->checkPermission(StudentEnum::WITHDRAWN_PROMOTION->value);

        $currentEnrollmentId = Helper::isNumeric($currentEnrollmentId);

        return DB::transaction(function () use ($currentEnrollmentId) {
            // 1. Find the erroneous active enrollment
            $currentEnrollment = StudentEnrollment::findOrFail($currentEnrollmentId);

            // Safety check: ensure this record actually came from a promotion
            if (!$currentEnrollment->promoted_from_enrollment_id) {
                throw new AppException(
                    "This student's enrollment was not a result of a promotion, so it cannot be reversed this way."
                );
            }

            // 2. Find the previous enrollment record it was promoted from
            $previousEnrollment = StudentEnrollment::findOrFail($currentEnrollment->promoted_from_enrollment_id);

            // 3. Reactivate the previous enrollment
            $previousEnrollment->update([
                'status' => StudentEnrollmentEnum::ACTIVE->value
            ]);


            // 4. Delete the erroneous promotion record
            // (Note: Use delete() if no CBT exams/scores have been tied to this new session yet. 
            // If exams have been written, consider setting status to 'cancelled' instead of deleting).
            //$currentEnrollment->delete();
            $currentEnrollment->update([
                'status' => StudentEnrollmentEnum::CANCELLED->value
            ]);
        });
    }

    public function promoteStudents(Request $request, string | int $next_class_id)
    {
        $this->checkPermission(StudentEnum::PROMOTE_STUDENT->value);

        //I use scope here, the definition is in the Academic Session
        //$currentAcadSession = AcademicSession::select()->current()->first();

        // 1. Automatically fetch the current active academic session
        $currentAcadSession = AcademicSession::getCurrentAcademicSession(true);

        $request->merge(["next_class_id" => $next_class_id]);

        // Expecting an array of student IDs, the target class, and target session
        $validated = $request->validate([
            "next_class_id" => [
                "required",
                'numeric',
                Rule::exists("classes", "id")->withoutTrashed()
            ],
            //'student_ids' => 'required|array',
            'enrollment_ids'    => 'required|array',
            'enrollment_ids.*'  => 'numeric|exists:student_enrollments,id',
        ]);

        $currentSession = explode("/", $currentAcadSession->name);

        if(
            count($currentSession) !== 2 
            || !is_numeric($currentSession[0]) 
            || !is_numeric($currentSession[1])
            || ((intval($currentSession[1] - intval($currentSession[0]))) !== 1)
        ){
            throw new AppException("Invalid current session ". $currentAcadSession->name);
        }

        $currentSession = intval($currentSession[1]);

        $nextClass = SchoolClass::withoutTrashed()
                        ->select("id", "name", 'sequence_level')
                        ->where("id", $validated['next_class_id'])
                        ->limit(1)->first();

        //get all enrollment and group by current accademic session and class_id
        $enrollments = StudentEnrollment::with([
                            "student:id,first_name,last_name",
                            "class:id,sequence_level,name",
                            "academicSession:id,name"
                        ])
                        ->whereIn("id", $validated['enrollment_ids'])
                        ->get();
        $errors = [];

        $mapper = [];

        foreach($enrollments as $e){

            //limit error count to 10
            if(count($errors) > 10) break;

            if(!$e->student){
                $errors[$e->id] = (
                    "Student not found"
                );
                continue;
            }

            $stdName = $e->student->last_name ?? "Unknown"
                    ." ".$e->student->first_name ?? "Unknown";

            //dd($e->status, StudentEnrollmentEnum::ACTIVE->value);

            if($e->status !== StudentEnrollmentEnum::ACTIVE->value){
                $errors[$e->id] = ([
                    "{$stdName} status is ".$e->status. ". Only active student enrollment can be promoted."
                ]);
                continue;
            }
            if(!$e->class){
                $errors[$e->id] = [
                    $stdName." current class cannot be determined."
                ];
                continue;
            }
            if($e->class->sequence_level >= 6){
                $errors[$e->id] = [
                    $stdName." is already in ".$e->class->name." cannot be promoted again."
                ];
                continue;
            }
            if(($e->class->sequence_level + 1) !== $nextClass->sequence_level){
                $errors[$e->id] = [
                    $stdName." cannot be promoted to a class two level above the current level"
                ];
                continue;
            }

            if(!$e->academicSession){
                $errors[$e->id] = [
                    "cannot find current admission session for {$stdName}"
                ];
                continue;
            }

            $years = explode("/", $e->academicSession->name);

            if(
                count($years) !== 2 
                || !is_numeric($years[0]) 
                || !is_numeric($years[1])
                || ((intval($years[1] - intval($years[0]))) !== 1)  
            ){
                $errors[$e->id] = [
                    "{$stdName} has an invalid current session ".$e->academicSession->name
                ];
                continue;
            }

            if($currentSession <= intval($years[1])){
                $errors[$e->id] = [
                    "You cannot promote {$stdName} to the same session."
                ];
                continue;
            }
            $mapper[$e->id] = $e->student->id;
        }//end foreach

        if(count($errors) > 0){
            throw new ValidationBagsException("Promotion errors", $errors);
        }

        $currentAcademicSessionId = $currentAcadSession->id;
        $nextClassId = $nextClass->id;
        
        DB::transaction(function () use ($mapper, $currentAcademicSessionId, $nextClassId) {
            foreach ($mapper as $enrollmentId => $studentId) {
                
                // Mark old enrollment as promoted
                StudentEnrollment::where("id", $enrollmentId)
                    ->update(["status" => StudentEnrollmentEnum::PROMOTED]);

                // Create new enrollment record
                StudentEnrollment::create([
                    'student_id'                  => $studentId,
                    'academic_session_id'         => $currentAcademicSessionId,
                    'class_id'                    => $nextClassId, // or new class ID
                    'status'                      => 'active',
                    'promoted_from_enrollment_id' => $currentAcademicSessionId,
                    'enrolled_at'                 => now(),
                ]);
            }
        });

        return array_keys($mapper);
    }

    function getStudentForPromotion(string | int $class_id){

        $this->checkPermission(StudentEnum::PROMOTE_STUDENT->value);

        $class = SchoolClass::findOrFail($class_id);

        $nextClassSequence = $class->sequence_level + 1;

        return [
            "enrollments" => StudentEnrollment::with([
                                "student:id,first_name,last_name,middle_name,student_number,photo",
                                "academicSession:id,name",
                                "class:id,name"
                            ])
                            ->select("id", "student_id", "class_id", "academic_session_id", "promoted_from_enrollment_id")
                            ->where("class_id", $class_id)
                            ->where("status", StudentEnrollmentEnum::ACTIVE)
                            ->get(),
            "nextClass" => (
                $nextClassSequence >= 6 
                ? [] 
                : SchoolClass::select("id", "name")
                    ->where("sequence_level", $nextClassSequence)
                    ->withoutTrashed()
                    ->get()
            )
        ];
    }

    function getStudentForReAssignment(Request $request, string | int $class_id){

        $this->checkPermission(StudentEnum::REASSIGN_STUDENT->value);

        $class = SchoolClass::findOrFail($class_id);

        $currentAcademicSession = AcademicSession::getCurrentAcademicSession(false);

        if(!$currentAcademicSession) return [];

        return StudentEnrollment::with([
                "student:id,first_name,last_name,middle_name,student_number,photo",
                "academicSession:id,name",
                "class:id,name"
            ])
                ->select("id", "student_id", "class_id", "academic_session_id", "promoted_from_enrollment_id")
                ->where("class_id", $class->id)
                ->whereNull("promoted_from_enrollment_id")
                ->get();
    }
}