<?php

namespace App\Services;

use App\Models\ExamQuestion;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ExamQuestionService extends BaseService
{
    public function __construct(
        protected ExamQuestion $examQuestion
    ) {
        $this->model = $examQuestion;

        $this->defaultRelations = [
            'exam',
            'question.subject',
            'question.options',
        ];
    }

    public function paginateExamQuestions(Request $request, string | int $examId) {
        
        return $this->model
            ->with([
                'question.subject',
                'question.options',
            ])
            ->where('exam_id', $examId)
            ->orderBy('sort_order')
            ->paginate($this->getPerPage($request));
    }

    public function addQuestionToExam(Request $request, string | int $examId) {
        
        $exam = $this->model->findOrFail($examId);

        $data = $request->validate([
            'question_ids' => ['required', 'array', 'min:1'],
            'question_ids.*' => [
                    'integer', 
                    'required',
                    Rule::exists('questions', 'id')->where(function ($query) use ($exam) {
                        return $query->where('class_id', $exam->class_id)
                            ->where('subject_id', $exam->subject_id);
                    }),
                ],
        ]);

        $exam->questions()->sync($data['question_ids']);

        return $data['question_ids'];
    }
}