<?php

namespace App\Services;

use App\Models\Question;
use App\Utility\Helper;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;

class QuestionService extends BaseService
{
    public function __construct(
        protected Question $question
    ) {
        $this->model = $question;

        $this->defaultRelations = [
            'subject',
            'creator',
            'options',
        ];
    }

    private function validateInput(Request $request){
        return $request->validate([
            'subject_id' => [
                'required',
                'exists:subjects,id',
            ],
            'class_id' => [
                'required',
                'exists:classes,id',
            ],
            'question' => [
                'required',
                'string',
            ],
            
            'is_active' => ['boolean'],

            'options' => [
                'array',
            ],

            'options.*.option_text' => [
                'required',
                'string',
                'max:100',
                'min:2'
            ],

            'options.*.is_correct' => [
                'boolean',
            ],

            'options.*.sort_order' => [
                'integer',
            ],
        ]);
    }

    public function paginateQuestions(Request $request) {

        $subjectId = Helper::isNumeric($request->input("subject_id"));

        $classId = Helper::isNumeric($request->input('class_id'));
        
        $query = $this->model->with($this->defaultRelations)->where(
            "class_id", $classId
        )->where(
            "subject_id", $subjectId
        );

        $perPage = min((int) $request->input('per_page', 20), 100);

        return $query->latest()->paginate($perPage);
    }

    public function createQuestion(Request $request): Question {
        $data = $this->validateInput($request);

        $data['created_by'] = $request->user()->id();

        $options = $data['options'] ?? [];

        unset($data['options']);

        return DB::transaction(
            function () use ($data, $options) {
                $question = $this->model->create($data);

                if ($options) {
                    $question->options()->createMany(
                        $options
                    );
                }

                return $question->load(
                    $this->defaultRelations
                );
            }
        );
    }

    public function updateQuestion(
        int $id,
        Request $request
    ): Question {

        $data = $this->validateInput($request);

        /** @disregard P1005 */
        $data['created_by'] = $request->user()->id();

        $options = $data['options'] ?? [];

        unset($data['options']);

        return DB::transaction(
            function () use (
                $id,
                $data,
                $options
            ) {

                $question = $this->model->findOrFail($id);

                $question->update($data);

                if ($options !== null) {
                    $question->options()->delete();

                    $question->options()->createMany(
                        $options
                    );
                }

                return $question->fresh(
                    $this->defaultRelations
                );
            }
        );
    }
}