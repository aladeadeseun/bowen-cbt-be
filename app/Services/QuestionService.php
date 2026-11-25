<?php

namespace App\Services;

use App\Enums\ModuleEnum;
use App\Enums\Permissions\QuestionEnum;
use App\Exception\AppException;
use App\Exception\ValidationBagsException;
use App\Models\Course;
use App\Models\LecturerCourseAssignment;
use App\Models\Question;
use App\Utility\FileUploader;
use App\Utility\Helper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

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
            'course:id,code,title,level_id,semester',
            'course.level:id,name',
            'creator:id,name',
            'options',
        ];
    }

    private function generateQuestionHash(
        string|array|null $content,
        string|int $courseId,
        string|int|null $id = null,
    ): string {

        // 2. Generate a SHA-256 hash
        $hash = hash('sha256', $this->questionContentHasher->hash($content));

        $query = Question::select('id')
            ->where('course_id', $courseId)
            ->where('hash', $hash);

        if ($id) {
            $query->where('id', '<>', $id);
        }

        if ($query->limit(1)->first()) {
            // ['question_text' => ]
            $msg = 'This exact question already exists in the question bank.';
            throw new ValidationBagsException($msg, ['question' => [$msg]]);
        }

        return $hash;
    }

    private function validateInput(Request $request)
    {

        // dd($request->input('options'));

        return $request->validate([
            'course_id' => [
                'required',
                'integer',
                'exists:courses,id',
            ],
            // 'question' => [
            //     'required',
            //     'string',
            //     'min:3',
            // ],

            // question validation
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

    /**
     * Lecturers without the global question permission can only work on courses assigned to them,
     * and only within the abilities granted on that assignment.
     *
     * @param  'view'|'create'|'edit'  $ability
     */
    private function checkIfAssignToMe(string|int $courseId, int $myId, string $ability = 'view'): void
    {
        $query = LecturerCourseAssignment::where('course_id', $courseId)->where('lecturer_id', $myId);

        if ($ability === 'create') {
            $query->where('can_create_questions', true);
        } elseif ($ability === 'edit') {
            $query->where('can_edit_questions', true);
        }

        if (! $query->exists()) {
            throw new AppException('You are not authorized to access resources.');
        }
    }

    public function paginateQuestions(Request $request)
    {

        $canView = $this->checkPermission(QuestionEnum::VIEW_QUESTION->value, false);

        $courseId = Helper::isNumeric($request->input('course_id'));

        if (! $canView) {
            $this->checkIfAssignToMe($courseId, $request->user()->id);
        }

        $query = $this->model->with($this->defaultRelations)
            ->where('course_id', $courseId);

        if ($request->filled('date_filter')) {
            $query->where('date_filter', $request->input('date_filter'));
        }

        return $query->latest()->paginate($this->getPerPage($request));
    }

    public function getDateFilter(int|string $course_id)
    {
        Helper::isNumeric($course_id);

        return $this->model->distinct('date_filter')
            ->select('date_filter')
            ->where('course_id', $course_id)
            ->get();
    }

    public function createQuestion(Request $request): void
    {

        $canAdd = $this->checkPermission(QuestionEnum::CREATE_QUESTION->value, false);

        // dd($request->input('options'));

        $data = $this->validateInput($request);

        // dd($data);

        if (! $canAdd) {
            $this->checkIfAssignToMe($data['course_id'], $request->user()->id, 'create');
        }

        $data['creator_id'] = $request->user()->id;

        $options = $data['options'] ?? [];

        unset($data['options']);

        $data['hash'] = $this->generateQuestionHash($data['question'], $data['course_id']);

        // return $data;

        DB::transaction(
            function () use ($data, $options) {
                $data['date_filter'] = date('Y-m-d');
                $question = $this->model->create($data);

                if ($options) {
                    $question->options()->createMany(
                        $options
                    );
                }
                // return $question->load($this->defaultRelations);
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
            file: $request->file('image'),
            dir: config('file_upload.question_upload_dir')
        ));
    }

    public function updateQuestion(
        int $id,
        Request $request
    ): void {

        $canEdit = $this->checkPermission(QuestionEnum::EDIT_QUESTION->value, false);

        $data = $this->validateInput($request);

        if (! $canEdit) {
            $this->checkIfAssignToMe($data['course_id'], $request->user()->id, 'edit');
            // a lecturer may not move a question out of a course they are not assigned to edit
            $this->checkIfAssignToMe($this->model->findOrFail($id)->course_id, $request->user()->id, 'edit');
        }

        /** @disregard P1005 */
        $data['creator_id'] = $request->user()->id;

        $options = $data['options'] ?? [];

        unset($data['options']);

        $data['hash'] = $this->generateQuestionHash($data['question'], $data['course_id'], $id);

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

    /**
     * Courses the user may pick on the question screens.
     * Users with the matching global permission see every course; lecturers see only their assigned courses
     * (for "add"/"edit", only those where the assignment grants that ability).
     *
     * @param  'add'|'edit'|'view'  $from
     */
    public function getQuestionCourses(Request $request, string $from)
    {
        $permission = match ($from) {
            'add' => QuestionEnum::CREATE_QUESTION->value,
            'edit' => QuestionEnum::EDIT_QUESTION->value,
            default => QuestionEnum::VIEW_QUESTION->value,
        };

        $query = Course::withoutTrashed()
            ->select('id', 'code', 'title', 'level_id', 'semester')
            ->with('level:id,name')
            ->orderBy('code');

        if (! $this->checkPermission($permission, false)) {
            $assignments = LecturerCourseAssignment::where('lecturer_id', $request->user()->id);

            if ($from === 'add') {
                $assignments->where('can_create_questions', true);
            } elseif ($from === 'edit') {
                $assignments->where('can_edit_questions', true);
            }

            $query->whereIn('id', $assignments->select('course_id'));
        }

        return $query->get();
    }

    public function getOneQuestion(Request $request, string $id)
    {

        $question = $this->model->with($this->defaultRelations)->findOrFail($id);

        $canEdit = $this->checkPermission(QuestionEnum::EDIT_QUESTION->value, false);

        if (! $canEdit) {
            $this->checkIfAssignToMe($question->course_id, $request->user()->id, 'edit');
        }

        return $question;
    }

    public function toggleQuestion(Request $request, string $id)
    {

        $question = $this->model->findOrFail($id);

        $canEdit = $this->checkPermission(QuestionEnum::EDIT_QUESTION->value, false);

        if (! $canEdit) {
            $this->checkIfAssignToMe($question->course_id, $request->user()->id, 'edit');
        }

        $question->update(['is_active' => ! $question->is_active]);

        return $this->model->with($this->defaultRelations)->find($question->id);
    }
}
