<?php

namespace App\Services;

use App\Exception\AppException;
use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use Illuminate\Support\Facades\DB;

class ExamAnswerService extends BaseService
{
    public function __construct(
        protected ExamAnswer $answer
    ) {
        $this->model = $answer;

        $this->defaultRelations = [
            'question',
            'questionOption',
        ];
    }

    public function saveAnswer(
        int $attemptId,
        int $questionId,
        ?int $optionId,
        ?string $answerText
    ): ExamAnswer {
        return DB::transaction(
            function () use (
                $attemptId,
                $questionId,
                $optionId,
                $answerText
            ) {
                $attempt = ExamAttempt::findOrFail(
                    $attemptId
                );

                if (
                    !in_array(
                        $attempt->status,
                        ['in_progress', 're_permitted']
                    )
                ) {
                    throw new AppException(
                        'This exam is no longer accepting answers.'
                    );
                }

                $isCorrect = null;
                $markAwarded = 0;

                if ($optionId) {
                    $option = $attempt
                        ->exam
                        ->questions()
                        ->where('questions.id', $questionId)
                        ->firstOrFail()
                        ->options()
                        ->findOrFail($optionId);

                    $isCorrect = (bool) $option->is_correct;

                    if ($isCorrect) {
                        $question = $attempt
                            ->exam
                            ->questions()
                            ->where(
                                'questions.id',
                                $questionId
                            )
                            ->first();

                        $markAwarded =
                            $question?->pivot?->mark ?? 0;
                    }
                }

                return $this->model->updateOrCreate(
                    [
                        'exam_attempt_id' => $attemptId,
                        'question_id' => $questionId,
                    ],
                    [
                        'question_option_id' => $optionId,
                        'answer_text' => $answerText,
                        'is_correct' => $isCorrect,
                        'mark_awarded' => $markAwarded,
                        'answered_at' => now(),
                    ]
                );
            }
        );
    }
}