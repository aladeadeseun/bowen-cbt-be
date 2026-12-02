<?php

namespace App\Services;

use App\Enums\ExamAttemptEnum;
use App\Enums\StudentEnrollmentEnum;
use App\Exception\AppException;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\Student;
use App\Models\StudentEnrollment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class StudentAuthService
{
    public function login(Request $request)
    {

        // Students log in with their matric number.
        $validated = [
            'matricNumber' => $request->input('matricNumber'),
            'password' => $request->input('password'),
        ];
        $validator = Validator::make(
            $validated,
            [
                'matricNumber' => 'required|string',
                'password' => 'required|string|min:4|max:20',
            ]
        );

        if ($validator->fails()) {
            throw new AppException('Invalid login crendentials');
        }

        $student = Student::select()
            ->where('matric_number', $validated['matricNumber'])
            ->limit(1)->first();

        if (! $student) {
            throw new AppException('Invalid login crendentials');
        }

        if (! Hash::check($validated['password'], $student->password)) {
            throw new AppException('Invalid login crendentials');
        }

        // Creates a token specifically tracked for the student
        // $token = $student->createToken('student-token')->plainTextToken;

        $token = Auth::guard('student')->login($student);
        $expiresAt = now()->addMinutes(Auth::guard('student')->factory()->getTTL());

        // dd($user);
        // $isStaff = User::isAdminOrStaff($user->user_type);
        return [
            'user' => $student,
            // 2. Generate the token with the expiration
            'token' => $token,
            // Return as a Unix timestamp (seconds)
            // 'expires_at_timestamp' => $expiresAt->timestamp,
            // Or in milliseconds if your frontend countdown timer needs it:
            'expiresAtMs' => $expiresAt->timestamp,
            'authPerms' => [],
        ];
    }

    public function dashboard(Request $request)
    {
        $exams = [];

        $student = $request->user();

        $studentEnrollment = StudentEnrollment::select()
            ->where('student_id', $student->id)
            ->where('status', StudentEnrollmentEnum::ACTIVE->value)
            ->latest()->first();

        // Get Available exam for the student
        if ($studentEnrollment) {
            // get current time
            $now = now();

            // select available exam
            // exams the admin added this student to, in the student's current session
            $availableExams = Exam::select(
                'id', 'ends_at',
                'starts_at',
                'course_id',
                'academic_session_id'
            )
                ->whereHas('students', fn ($q) => $q->where('students.id', $student->id))
                ->where('academic_session_id', $studentEnrollment->academic_session_id)
                ->where('starts_at', '<=', $now)
                ->where('ends_at', '>=', $now)
                ->get();

            // dd($availableExams);

            if ($availableExams->count() > 0) {
                $examIds = [];
                foreach ($availableExams as $available) {
                    $examIds[$available->id] = true;
                }

                foreach (ExamAttempt::select('exam_id', 'status')
                    ->where('student_id', $student->id)
                    ->whereIn('exam_id', array_keys($examIds))->get() as $attempt
                ) {
                    if (isset($examIds[$attempt->exam_id]) && $attempt->status !== ExamAttemptEnum::RE_PERMITTED->value) {
                        unset($examIds[$attempt->exam_id]);
                    }
                }// end foreach

                if (count($examIds) > 0) {
                    $exams = Exam::with([
                        'academicSession:id,name',
                        'course:id,code,title,level_id,semester_id', 'course.semester:id,name,sequence',
                        'course.level:id,name',
                        'examType:id,name',
                    ])->whereIn('id', array_keys($examIds))->get();
                }
            }// end if($availableExams->count() > 0)
        }

        return $exams;
    }

    public function logout(Request $request): void
    {
        Auth::guard('student')->logout();
    }
}
