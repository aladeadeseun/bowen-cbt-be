<?php

namespace App\Services;

use App\Enums\ModuleEnum;
use App\Enums\Permissions\QuestionEnum;
use App\Models\Question;
use App\Utility\FileUploader;
use App\Utility\Helper;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
class QuestionService extends BaseService
{
    public function __construct(
        protected Question $question
    ) {
        
        parent::__construct(
            ...Helper::getPermissionArg(ModuleEnum::QUESTION)
        );

        $this->model = $question;

        $this->defaultRelations = [
            'subject:id,name',
            'creator:id,name',
            'options',
            'class:id,name'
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
                'required', 'array',
            ],

            'options.*.option_text' => [
                'required',
                'string',
                'max:100',
                'min:1'
            ],

            'options.*.is_correct' => [
                'boolean',
            ],

            // 'options.*.sort_order' => [
            //     'integer',
            // ],
            'image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048', // Validation for diagram image
        ]);
    }

    public function paginateQuestions(Request $request) {

        $this->checkPermission(QuestionEnum::VIEW_QUESTION->value);

        $query = $this->model->with($this->defaultRelations);

        $subjectId = Helper::isNumeric($request->input("subject_id"), false);

        if($subjectId){
            $query->where("subject_id", $subjectId);
        }

        $classId = Helper::isNumeric($request->input('class_id'), false);
        if($classId){
            $query->where("class_id", $classId);
        }

        if($request->filled('date_filter')){
            $query->where("date_filter", $request->input('date_filter'));
        }

        return $query->latest()->paginate($this->getPerPage($request));
    }

    function getDateFilter(){
        return $this->model->distinct("date_filter")->select('date_filter')->get();
    }

    public function createQuestion(Request $request): Question {

        $this->checkPermission(QuestionEnum::CREATE_QUESTION->value);

        $data = $this->validateInput($request);

        $data['creator_id'] = $request->user()->id;

        $options = $data['options'] ?? [];

        unset($data['options']);

        return DB::transaction(
            function () use ($data, $options) {
                $data['date_filter'] = date("Y-m-d");
                $question = $this->model->create($data);

                if ($options) {
                    $question->options()->createMany(
                        $options
                    );
                }
                return $question->load($this->defaultRelations);
            }
        );
    }

    public function uploadImage(Request $request)
    {
        $this->checkPermission(QuestionEnum::UPLOAD_IMAGE->value);

        $request->validate([
            'image' => [
                'required',
                'image',
                'mimes:jpg,jpeg,png,webp,gif',
                'max:1024',
            ],
        ]);

        return FileUploader::getFileUploadUrl(FileUploader::doUpload(
            file:$request->file('image'),
            dir:config("file_upload.question_upload_dir")
        ));
    }

    public function updateQuestion(
        int $id,
        Request $request
    ): Question {

        $this->checkPermission(QuestionEnum::EDIT_QUESTION->value);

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