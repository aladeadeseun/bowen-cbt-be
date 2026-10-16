<?php

namespace App\Services;

use App\Enums\ExamAttemptEnum;
use App\Enums\Permissions\ExamManagementEnum;
use App\Enums\StudentEnrollmentEnum;
use App\Exception\AppException;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\ExamAttemptAnswer;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\StudentEnrollment;
use App\Utility\Helper;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class ExamAttemptService extends BaseService
{
    public function __construct(
        protected ExamAttempt $attempt,
        private CbtCacheSessionService $cacheService
    ) {
        
        $this->model = $attempt;

        /**
         * 'exam.subject',
         * 'exam.schoolClass',
         * 'student',
         * 'answers.question',
         * 'answers.questionOption',
         */
        $this->defaultRelations = [
            'subject:id,name',
            'class:id,name',
            'examType:id,name',
            'academicSession:id,name'
            //'shuffledQuestions:id,question'
        ];
    }

    private function timeRemaining(string | Carbon $startedAt, int | string $durationMinutes){
        if(is_string($startedAt))
            $startedAt = Carbon::parse($startedAt);

        // Calculate when the exam is supposed to end
        $expiresAt = $startedAt->copy()->addSeconds($durationMinutes);

        // Get the remaining seconds from right now
        return intval(now()->diffInSeconds($expiresAt, false));
    }

    private function shuffleIfNeccessary(Exam $exam){

        $examToArray = $exam->toArray();

        if($exam->randomize_questions){
            shuffle($examToArray['exam_questions']);
        }

        $questionIds = [];

        foreach($examToArray['exam_questions'] as $index => $question){
            
            if($exam->randomize_options){
                shuffle($question['options']);
            }

            $examToArray['exam_questions'][$index] = $question;
            $questionIds[$index] = $question['id'];
        }

        $totalQuestion = count($examToArray['exam_questions']);
        
        if($totalQuestion === 0){
            throw new AppException("Question is yet to be added to the exam, contact admin.");
        }

        if($totalQuestion < $exam->total_marks){
            throw new AppException(
                "Total selected question is not up to total question set for exam, contact admin."
            );
        }

        return [
            "examToArray" => $examToArray,
            "questionIds" => $questionIds
        ];
    }

    private function isOngoing(\Carbon\CarbonInterface $start, \Carbon\CarbonInterface $end): bool
    {
        $now = now();
        
        // Check if current time falls strictly between start and end time
        return $now->between($start, $end);
    }

    /**
     * 2. Create the Redis session when the student starts the exam
     * The flow should be:
     * Authenticate the student.
     * Validate that the exam is available and the student is eligible.
     * Create or retrieve the database ExamAttempt.
     * Generate the question list on the server, based on the exam configuration.
     * Create the Redis session using that attempt's ID.
     * Return the questions and options to React, without correct-answer information.
     */

    public function startExam(
        Request $request,
        string | int $examId,
        ?int $credentialId,
        string $ip
    ) {

        $student = $request->user();
        
        Helper::isNumeric($examId);

        return DB::transaction(
            function () use (
                $examId,
                $student,
                $credentialId,
                $ip
            ) {
                $exam = Exam::findOrFail($examId);

                if (!$this->isOngoing($exam->starts_at, $exam->ends_at)) {
                    throw new AppException(
                        'This exam is not available.'
                    );
                }

                $studentId = $student->id;

                $existing = $this->model
                    ->where('exam_id', $examId)
                    ->where('student_id', $studentId)
                    ->first();

                if ($existing) {

                    //submitted
                    if($existing->status === ExamAttemptEnum::SUBMITTED->value){
                        throw new AppException(
                            'This exam is already attempted by you, you cannot retake exam.'
                        );
                    }

                    if($existing->status === ExamAttemptEnum::TERMINATED->value){
                        throw new AppException(
                            'This exam is already terminated.'
                        );
                    }

                    if($existing->status === ExamAttemptEnum::EXPIRED->value){
                        throw new AppException(
                            'This exam is expired.'
                        );
                    }

                    $timeRemainingInSecs = $this->timeRemaining(
                        $existing->started_at, 
                        $existing->time_remaining_seconds
                    );

                    $previousSession = $this->cacheService->getSession($existing->id);

                    $questionIds = $previousSession['question_ids'];

                    $this->defaultRelations = [
                        ...$this->defaultRelations,
                        'examQuestions' => function ($query) use ($questionIds) {
                            $query->select("id", "question")
                            ->whereIn("id", $questionIds); // Dynamically applies the limit per exam
                        },
                        'examQuestions.options:id,option_text,question_id' 
                    ];

                    //return ;

                    extract($this->shuffleIfNeccessary($exam->fresh($this->defaultRelations)));

                    if($existing->status === ExamAttemptEnum::IN_PROGRESS->value){
                        return [
                            "attempt"                   => $existing,
                            "exam"                      => $examToArray,
                            "cbt_session"               => $this->cacheService->getSession($existing->id),
                            "student"                   => $student,
                            'time_remaining_seconds'    => max(0, $timeRemainingInSecs),
                        ];
                    }
                }

                //check if student is eligible to take exam
                $studentEnrollment = StudentEnrollment::select()
                            ->where("status", StudentEnrollmentEnum::ACTIVE->value)
                            ->latest()->first();

                if(!$studentEnrollment){
                    throw new AppException("You are not eligible to take this exam");
                }

                if(
                    $studentEnrollment->academic_session_id !== $exam->academic_session_id
                    || $studentEnrollment->class_id !== $exam->class_id
                ) throw new AppException("You are not eligible to take this exam");

                $this->defaultRelations = [
                    ...$this->defaultRelations,
                    'examQuestions' => function ($query) use ($exam) {
                        $query->select("id", "question")->limit($exam->total_marks); // Dynamically applies the limit per exam
                    },
                    'examQuestions.options:id,option_text,question_id' 
                ];

                $attemptNumber = $this->model
                    ->where('exam_id', $examId)
                    ->where('student_id', $studentId)
                    ->max('attempt_number') + 1;

                $attempt = $this->model->create([
                    'exam_id'                   => $examId,
                    'student_id'                => $studentId,
                    'exam_credential_id'        => $credentialId,
                    'attempt_number'            => $attemptNumber,
                    'started_at'                => now(),
                    'last_activity_at'          => now(),
                    'time_remaining_seconds'    => $exam->duration_minutes * 60,
                    'status'                    => 'in_progress',
                    'started_ip'                => $ip,
                ]);

                extract($this->shuffleIfNeccessary($exam->fresh($this->defaultRelations)));

                $this->cacheService->start($attempt, $questionIds, $exam->duration_minutes);

                return [
                    "attempt"                   => $attempt,
                    "exam"                      => $examToArray,
                    "cbt_session"               => [],
                    "student"                   => $student,
                    'time_remaining_seconds'    => $this->timeRemaining(
                        $existing->started_at,
                        $existing->time_remaining_seconds
                    )
                ];
            }
        );
    }

    protected function calculateScore(ExamAttempt $attempt): float {
        $score = 0;

        foreach ($attempt->answers as $answer) {
            if ($answer->is_correct) {
                $score += $answer->mark_awarded;
            }
        }
        return $score;
    }

    public function rePermit(int | string $attemptId): ExamAttempt {

        $this->checkPermission(ExamManagementEnum::RE_PERMIT->value);

        $attempt = $this->model
            ->findOrFail($attemptId);

        $attempt->update([
            'status' => 're_permitted',
            'last_activity_at' => now(),
        ]);

        return $attempt->fresh();
    }

    public function submit(Request $request, string | int $attemptId, string $ip)
    {
        $attempt = ExamAttempt::findOrFail($attemptId);

        // Only clear Redis after the database transaction succeeds.
        $this->cacheService->clearSession($attempt);

        $validated = ["answers" => $request->input("answers")];

        $validator = Validator::make(
            $validated,
            [
                'answers' => ['required', 'array'],
                'answers.*' => ['nullable', 'string'], // or 'required' if every question must be answered
            ]
        );

        if($validator->fails()){
            Log::error("Validation fails during cbt exam submission", $validated);
            throw new AppException("Validation fails, please contact admin");
        }

        $answers = $validated['answers'];

        // Implement this method using your actual database models.
        // It should save the answers, calculate the score using
        // database answer keys, and mark the attempt as submitted.
        DB::transaction(function () use ($attempt, $answers, $ip) {

            $attempt = ExamAttempt::query()
                ->lockForUpdate()
                ->findOrFail($attempt->id);

            if ($attempt->status === ExamAttemptEnum::SUBMITTED->value) {
                throw new AppException("Already submitted; can't mark twice.");
            }

            if (
                $attempt->status !== 'in_progress'
            ) {
                throw new AppException(
                    'This exam attempt cannot be submitted.'
                );
            }

            // 1. Validate the deadline and attempt status.
            // 2. Persist the answers.
            // 3. Calculate and save the result.
            // 4. Set status = submitted and submitted_at = now().
            //
            // These operations must be implemented for your schema.

            $exam = Exam::select("duration_minutes", 'total_marks')->findOrFail($attempt->exam_id);

            $timeRemainingInSecs = $this->timeRemaining($attempt->started_at, ($exam->duration_minutes * 60));

            ExamAttemptAnswer::create([
                "exam_attempt_id"=>$attempt->id, 
                "content" => json_encode($answers)
            ]);

            if(($timeRemainingInSecs + (intval(env('EXAM_SESSION_GRACE_PERIOD')) * 60)) < 0){
                $attempt->update(["status" => ExamAttemptEnum::EXPIRED->value]);
                throw new AppException('This exam has already expired.');
            }

            $answers = array_filter($answers, fn($val) => !!$val);

            //mark exam
            $questionOptions = QuestionOption::select('question_id', 'is_correct', "id")
                    ->whereIn("id", array_values($answers))
                    ->get();
            
            $score = 0;

            foreach($questionOptions as $option){
                if(
                    isset($answers[$option->question_id]) 
                    && $option->id === $answers[$option->question_id] 
                    && $option->is_correct
                ){
                    $score += 1;
                }
            }

            $totalMarks = $exam->total_marks;

            $attempt->update([
                'submitted_at' => now(),
                'submitted_ip' => $ip,
                'last_activity_at' => now(),
                'status' => ExamAttemptEnum::SUBMITTED->value,
                'score' => $score,
                'percentage' => round(($score > 0 ? (($score / $totalMarks) * 100) : 0), 2),
            ]);
        });
    }

    function saveExamQuestionOption(Request $request, string | int $attempt_id, int | string $question_id){
        $validated = $request->validate(['question_option_id' => ['required', 'uuid']]);
        $this->cacheService->saveAnswer($attempt_id, $question_id, $validated['question_option_id']);
    }
}