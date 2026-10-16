<?php
namespace App\Services;

use App\Enums\ExamAttemptEnum;
use App\Enums\StudentEnrollmentEnum;
use App\Exception\AppException;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\ExamStudent;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use App\Models\Student;
use App\Models\StudentEnrollment;
use Illuminate\Http\Request;

class StudentAuthService{

    function login(Request $request){
        
        $validated = $request->only(['admissionNumber', 'password']);
        $validator = Validator::make(
            $validated, 
            [
                'admissionNumber'   =>'required|string',
                'password'          => 'required|string|min:4|max:20'
            ]
        );

        if($validator->fails()){
            throw new AppException("Invalid login crendentials");
        }

        $student = Student::select()
            ->where("student_number", $validated['admissionNumber'])
            ->limit(1)->first();
        
        if(!$student){
            throw new AppException("Invalid login crendentials");
        }

        if(!Hash::check($validated['password'], $student->password)){
            throw new AppException("Invalid login crendentials");
        }

        // Creates a token specifically tracked for the student
        //$token = $student->createToken('student-token')->plainTextToken;

        // 1. Define when it expires (e.g., 1 day from now)
        $expiresAt = now()->addDays(1);

        $device = 'student-token';

        //dd($user);
        //$isStaff = User::isAdminOrStaff($user->user_type);
        return [
            'user' => $student, 
            // 2. Generate the token with the expiration
            'token' => $student->createToken($device, ["*"], $expiresAt)->plainTextToken,
            // Return as a Unix timestamp (seconds)
            //'expires_at_timestamp' => $expiresAt->timestamp, 
            // Or in milliseconds if your frontend countdown timer needs it:
            'expiresAtMs' => $expiresAt->timestamp,
            "authPerms" => [],
        ];
    }

    function dashboard(Request $request){
        $exams = [];
        
        $student = $request->user();

        $studentEnrollment = StudentEnrollment::select()
                            ->where("status", StudentEnrollmentEnum::ACTIVE->value)
                            ->latest()->first();
    
        //Get Available exam for the student
        if($studentEnrollment){
            //get current time
            $now = now();

            //select available exam
            $availableExams = Exam::select(
                "id", "ends_at", 
                "starts_at", 
                "class_id",
                "subject_id", 
                "academic_session_id"
            )
                ->where("exams.class_id", $studentEnrollment->class_id)
                //->where("exams.subject_id", $studentEnrollment->subject_id)
                ->where('academic_session_id', $studentEnrollment->academic_session_id)
                ->where("starts_at", "<=", $now)
                ->where("ends_at", ">=", $now)
                ->get();
            
            //dd($availableExams);
            
            if($availableExams->count() > 0){
                $examIds = [];
                foreach($availableExams as $available){
                    $examIds[$available->id] = true;
                }

                foreach(ExamAttempt::select("exam_id", "status")
                    ->where("student_id", $student->id)
                    ->whereIn("exam_id", array_keys($examIds))->get() as $attempt
                ){
                    if(isset($examIds[$attempt->exam_id]) && $attempt->status !== ExamAttemptEnum::RE_PERMITTED->value){
                        unset($examIds[$attempt->exam_id]);
                    }
                }//end foreach

                if(count($examIds) > 0){
                    $exams = Exam::with([
                        'academicSession:id,name',
                        'class:id,name',
                        'subject:id,name',
                        'examType:id,name'
                    ])->whereIn("id", array_keys($examIds))->get();
                }
            }//end if($availableExams->count() > 0)
        }
        return $exams;
    }

    public function logout(Request $request): void
    {
        $request->user()?->currentAccessToken()?->delete();
    }
}