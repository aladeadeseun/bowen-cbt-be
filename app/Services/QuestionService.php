<?php

namespace App\Services;

use App\Enums\ModuleEnum;
use App\Enums\Permissions\QuestionEnum;
use App\Exception\AppException;
use App\Exception\ValidationBagsException;
use App\Models\Question;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\TeacherSubjectAssignment;
use App\Utility\FileUploader;
use App\Utility\Helper;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;

class QuestionService extends BaseService
{
    public function __construct(
        protected Question $question,
        protected QuestionContentHasher $questionContentHasher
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

    private function generateQuestionHash(
        string|array|null $content, 
        string | int $subjectId,
        string | int $classId,
        string | int | null $id=null,
    ): string {

        // 2. Generate a SHA-256 hash
        $hash = hash('sha256', $this->questionContentHasher->hash($content));

        $query = Question::select('id')
            ->where("class_id", $classId)
            ->where('subject_id', $subjectId)
            ->where('hash', $hash);

        if($id){
            $query->where('id', "<>", $id);
        }

        if($query->limit(1)->first()){
            //['question_text' => ]
            $msg = 'This exact question already exists in the question bank.';
            throw new ValidationBagsException($msg, ["question"=>[$msg]]);
        }

        return $hash;
    }

    private function validateInput(Request $request){
        
        //dd($request->input('options'));

        return $request->validate([
            'subject_id' => [
                'required',
                'exists:subjects,id',
            ],
            'class_id' => [
                'required',
                'exists:classes,id',
            ],
            // 'question' => [
            //     'required',
            //     'string',
            //     'min:3',
            // ],

            //question validation
            'question' => ['required', 'array'],
            'question.type' => ['required', 'string', 'in:doc'],
            'question.content' => ['nullable', 'array'],

            
            'is_active' => ['boolean'],

            // 'options' => [
            //     'required', 'array',
            // ],

            // 'options.*.option_text' => [
            //     'required',
            //     'string',
            //     'max:100',
            //     'min:1'
            // ],

            // SCENARIO A: If 'option_text' is a single rich text block
            // 'option_text' => ['required', 'array'],
            // 'option_text.type' => ['required', 'string', 'in:doc'],
            // 'option_text.content' => ['nullable', 'array'],

            /* 
            | SCENARIO B: Uncomment below instead if 'option_text' is an array 
            | of multiple choice options (e.g., [Option A, Option B, Option C])
            */

            // 'options' => ['required', 'array', 'min:2'],
            // 'options.*.option_text' => ['required', 'string', 'in:doc'],
            // 'option_text.*.content' => ['nullable', 'array'],

            // Ensures 'options' is present, is an array, and has at least 2 items
            'options' => ['required', 'array', 'min:2'],

            // Ensures each item inside 'options' is an array and has an 'option_text' array
            'options.*.option_text' => ['required', 'array'],

            // (Optional) If option_text itself needs specific values, e.g., 'doc'
            'options.*.option_text.type' => ['required', 'string', 'in:doc'],

            // Ensures each item inside 'option_text' has a 'content' array which is nullable
            'options.*.option_text.content' => ['nullable', 'array'],

            'options.*.is_correct' => [
                'boolean',
            ],

            // 'options.*.sort_order' => [
            //     'integer',
            // ],
            'image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048', // Validation for diagram image
        ], [
            'question.type.in' => 'The question format is invalid. It must be a rich-text document.',
            'option_text.type.in' => 'The option text format is invalid. It must be a rich-text document.',
        ]);
    }

    private function checkIfAssignToMe(string | int $subjectId, string | int $classId, int $myId){
        //check the subject was assign to the user trying to view the question
        $wasAssignedToMe = TeacherSubjectAssignment::select("id")
            ->where("class_id", $classId)
            ->where("subject_id", $subjectId)
            ->where("teacher_id", $myId)
            ->limit(1)->first();
        
        if(!$wasAssignedToMe){
            throw new AppException('You are not authorized to access resources.');
        }
    }

    public function paginateQuestions(Request $request) {

        $canView = $this->checkPermission(QuestionEnum::VIEW_QUESTION->value, false);

        $subjectId = Helper::isNumeric($request->input("subject_id"));
        $classId = Helper::isNumeric($request->input('class_id'));

        if(!$canView){
            $this->checkIfAssignToMe($subjectId, $classId, $request->user()->id);
        }

        $query = $this->model->with($this->defaultRelations)
                ->where("subject_id", $subjectId)
                ->where("class_id", $classId);

        if($request->filled('date_filter')){
            $query->where("date_filter", $request->input('date_filter'));
        }

        return $query->latest()->paginate($this->getPerPage($request));
    }

    function getDateFilter(int | string $class_id, int | string $subject_id){
        
        Helper::isNumeric($class_id);
        Helper::isNumeric($subject_id);

        return $this->model->distinct("date_filter")
                ->select('date_filter')
                ->where("class_id", $class_id)
                ->where('subject_id', $subject_id)
                ->get();
    }

    public function createQuestion(Request $request): void {

        $canAdd = $this->checkPermission(QuestionEnum::CREATE_QUESTION->value, false);

        //dd($request->input('options'));

        $data = $this->validateInput($request);

        //dd($data);

        if(!$canAdd){
            $this->checkIfAssignToMe($data['subject_id'], $data['class_id'], $request->user()->id);
        }

        $data['creator_id'] = $request->user()->id;

        $options = $data['options'] ?? [];

        unset($data['options']);

        $data['hash'] = $this->generateQuestionHash(
            $data['question'],
            $data['subject_id'], 
            $data['class_id'], 
        );

        //return $data;

        DB::transaction(
            function () use ($data, $options) {
                $data['date_filter'] = date("Y-m-d");
                $question = $this->model->create($data);

                if ($options) {
                    $question->options()->createMany(
                        $options
                    );
                }
                //return $question->load($this->defaultRelations);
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
    ): void {

        $canEdit = $this->checkPermission(QuestionEnum::EDIT_QUESTION->value, false);

        $data = $this->validateInput($request);

        if(!$canEdit){
            $this->checkIfAssignToMe($data['subject_id'], $data['class_id'], $request->user()->id);
        }

        /** @disregard P1005 */
        $data['creator_id'] = $request->user()->id;

        $options = $data['options'] ?? [];

        unset($data['options']);

        $data['hash'] = $this->generateQuestionHash(
            $data['question'], 
            $data['subject_id'], 
            $data['class_id'], 
            $id
        );

        DB::transaction(
            function () use ($id, $data, $options) {

                $question = $this->model->findOrFail($id);

                $question->update($data);

                if ($options !== null) {
                    $question->options()->delete();

                    $question->options()->createMany($options);
                }

                // return $question->fresh(
                //     $this->defaultRelations
                // );
            }
        );
    }

    function getClassAndSubject(Request $request, string $from){
        
        $canAdd     = false;
        $canEdit    = false;
        $canView    = false;

        if($from === "add"){
            $canAdd = $this->checkPermission(QuestionEnum::CREATE_QUESTION->value, false);
        }
        else if($from === "edit"){
            $canEdit = $this->checkPermission(QuestionEnum::EDIT_QUESTION->value, false);
        }
        else if($from === "view"){
            $canView = $this->checkPermission(QuestionEnum::VIEW_QUESTION->value, false);
        }

        //TeacherSubjectAssignment::with([])->select() 
        if(($from === "add" && $canAdd) || ($from === "edit" && $canEdit) || ($from === "view" && $canView)){
            $subjects = Subject::withoutTrashed()->select("id", "name")->get();
            $classes = SchoolClass::withoutTrashed()->select("id", "name")->get();

            return [
                "subjects"  => $subjects,
                "classes"   => $classes
            ];
        }

        $userId = $request->user()->id;

        $assignedSub = TeacherSubjectAssignment::with([
            "subject:id,name",
            "class:id,name"
        ])->where("teacher_id", $userId)->get();

        $output = [
            "subjects"  => [],
            "classes"   => []
        ];

        foreach($assignedSub as $as){
            $output['subjects'][] = $as->subject;
            $output['classes'][] = $as->class;
        }

        return $output;
    }

    function getOneQuestion(Request $request, string $id){

        $question = $this->model->with($this->defaultRelations)->findOrFail($id);

        $canEdit = $this->checkPermission(QuestionEnum::EDIT_QUESTION->value, false);

        if(!$canEdit){
            $this->checkIfAssignToMe($question->subject_id, $question->class_id, $request->user()->id);
        }

        return $question;
    }

    function toggleQuestion(Request $request, string $id){

        $question = $this->model->findOrFail($id);

        $canEdit = $this->checkPermission(QuestionEnum::EDIT_QUESTION->value, false);

        if(!$canEdit){
            $this->checkIfAssignToMe($question->subject_id, $question->class_id, $request->user()->id);
        }

        $question->update(["is_active" => !$question->is_active]);

        return $this->model->with($this->defaultRelations)->find($question->id);
    }
}