<?php

namespace App\Services;

use App\Enums\ModuleEnum;
use App\Enums\Permissions\ExamManagementEnum;
use App\Exception\AppException;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Utility\Helper;
use Illuminate\Support\Facades\DB;
use Carbon\CarbonInterface;

class ExamAttemptService extends BaseService
{
    public function __construct(
        protected ExamAttempt $attempt
    ) {
        parent::__construct(
            ...Helper::getPermissionArg(ModuleEnum::EXAM_MANAGEMENT)
        );
        $this->model = $attempt;

        /**
         * 'exam.subject',
         * 'exam.schoolClass',
         * 'student',
         * 'answers.question',
         * 'answers.questionOption',
         */
        $this->defaultRelations = [];
    }

    private function isOngoing(\Carbon\CarbonInterface $start, \Carbon\CarbonInterface $end): bool
    {
        $now = now();
        
        // Check if current time falls strictly between start and end time
        return $now->between($start, $end);
    }

    public function startExam(
        int $examId,
        int $studentId,
        ?int $credentialId,
        string $ip
    ): ExamAttempt {
        return DB::transaction(
            function () use (
                $examId,
                $studentId,
                $credentialId,
                $ip
            ) {
                $exam = Exam::findOrFail($examId);

                if (!$this->isOngoing($exam->starts_at, $exam->ends_at)) {
                    throw new AppException(
                        'This exam is not available.'
                    );
                }

                $existing = $this->model
                    ->where('exam_id', $examId)
                    ->where('student_id', $studentId)
                    ->whereIn(
                        'status',
                        ['in_progress', 'paused']
                    )
                    ->first();

                if ($existing) {
                    return $existing->fresh(
                        $this->defaultRelations
                    );
                }

                $attemptNumber = $this->model
                    ->where('exam_id', $examId)
                    ->where('student_id', $studentId)
                    ->max('attempt_number') + 1;

                return $this->model->create([
                    'exam_id' => $examId,
                    'student_id' => $studentId,
                    'exam_credential_id' => $credentialId,
                    'attempt_number' => $attemptNumber,
                    'started_at' => now(),
                    'last_activity_at' => now(),
                    'time_remaining_seconds' =>
                        $exam->duration_minutes * 60,
                    'status' => 'in_progress',
                    'started_ip' => $ip,
                ]);
            }
        );
    }

    public function submitExam(
        int $attemptId,
        string $ip
    ): ExamAttempt {
        return DB::transaction(
            function () use ($attemptId, $ip) {
                $attempt = $this->model
                    ->with([
                        'exam.questions.options',
                        'answers',
                    ])
                    ->findOrFail($attemptId);

                if (
                    $attempt->status !== 'in_progress'
                ) {
                    throw new AppException(
                        'This exam attempt cannot be submitted.'
                    );
                }

                $score = $this->calculateScore($attempt);

                $totalMarks = $attempt
                    ->exam
                    ->questions
                    ->sum(
                        fn ($question) =>
                            $question->pivot->mark
                    );

                $percentage = $totalMarks > 0
                    ? ($score / $totalMarks) * 100
                    : 0;

                $attempt->update([
                    'submitted_at' => now(),
                    'submitted_ip' => $ip,
                    'last_activity_at' => now(),
                    'status' => 'submitted',
                    'score' => $score,
                    'percentage' => $percentage,
                ]);

                return $attempt->fresh(
                    $this->defaultRelations
                );
            }
        );
    }

    protected function calculateScore(
        ExamAttempt $attempt
    ): float {
        $score = 0;

        foreach ($attempt->answers as $answer) {
            if ($answer->is_correct) {
                $score += $answer->mark_awarded;
            }
        }

        return $score;
    }

    public function rePermit(
        int $attemptId
    ): ExamAttempt {

        $this->checkPermission(ExamManagementEnum::RE_PERMIT->value);

        $attempt = $this->model
            ->findOrFail($attemptId);

        $attempt->update([
            'status' => 're_permitted',
            'last_activity_at' => now(),
        ]);

        return $attempt->fresh();
    }
}