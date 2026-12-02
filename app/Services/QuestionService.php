<?php

namespace App\Services;

use App\Enums\ModuleEnum;
use App\Enums\Permissions\QuestionEnum;
use App\Exception\AppException;
use App\Exception\ImportException;
use App\Exception\ValidationBagsException;
use App\Exports\QuestionsTemplateExport;
use App\Imports\QuestionsImport;
use App\Models\Course;
use App\Models\LecturerCourseAssignment;
use App\Models\Question;
use App\Utility\FileUploader;
use App\Utility\Helper;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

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
            'course:id,code,title,level_id,semester_id', 'course.semester:id,name,sequence',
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

            'topic' => ['nullable', 'string', 'max:150'],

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

        $this->applyTopicFilter($query, $request->input('topic'));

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

    /**
     * Distinct topics used in a course's question bank, for the topic suggestions and filters.
     *
     * @return array<int, string>
     */
    public function getTopics(Request $request, int|string $courseId): array
    {
        Helper::isNumeric($courseId);

        if (! $this->checkPermission(QuestionEnum::VIEW_QUESTION->value, false)
            && ! $this->checkPermission(QuestionEnum::CREATE_QUESTION->value, false)) {
            $this->checkIfAssignToMe($courseId, $request->user()->id);
        }

        return self::topicsForCourse((int) $courseId);
    }

    /** @return array<int, string> */
    public static function topicsForCourse(int $courseId): array
    {
        return Question::where('course_id', $courseId)
            ->whereNotNull('topic')
            ->distinct()
            ->orderBy('topic')
            ->pluck('topic')
            ->all();
    }

    /**
     * `topic` filter: a topic name, or "__none__" for questions without a topic.
     */
    public static function applyTopicFilter(Builder $query, mixed $topic): void
    {
        if (! is_string($topic) || trim($topic) === '') {
            return;
        }

        $topic === self::NO_TOPIC ? $query->whereNull('topic') : $query->where('topic', trim($topic));
    }

    public const NO_TOPIC = '__none__';

    /**
     * Trims and collapses spaces, and reuses the spelling of a topic the course already has
     * (ignoring case) so "cell biology" and "Cell Biology" stay one topic.
     *
     * @param  array<string, string>|null  $known  lower-case topic => stored topic, to avoid a query per row
     */
    private function normaliseTopic(mixed $topic, int|string $courseId, ?array &$known = null): ?string
    {
        $topic = preg_replace('/\s+/', ' ', trim((string) $topic));

        if ($topic === '') {
            return null;
        }

        if ($known === null) {
            $existing = $this->model->where('course_id', $courseId)->whereNotNull('topic')
                ->whereRaw('lower(topic) = ?', [mb_strtolower($topic)])->value('topic');

            return $existing ?? $topic;
        }

        return $known[mb_strtolower($topic)] ??= $topic;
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
        $data['topic'] = $this->normaliseTopic($data['topic'] ?? null, $data['course_id']);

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

    /**
     * Anyone who may add questions (globally or on at least one assigned course) can download the template.
     */
    public function downloadTemplate(Request $request): BinaryFileResponse
    {
        $canAdd = $this->checkPermission(QuestionEnum::CREATE_QUESTION->value, false);

        if (! $canAdd) {
            $hasAssignment = LecturerCourseAssignment::where('lecturer_id', $request->user()->id)
                ->where('can_create_questions', true)
                ->exists();

            if (! $hasAssignment) {
                throw new AppException('You are not authorized to access resources.');
            }
        }

        return Excel::download(new QuestionsTemplateExport, 'question_upload_template.xlsx');
    }

    /**
     * Adds plain-text multiple-choice questions from the first sheet of an Excel file to one course.
     * Every row is validated first and nothing is saved if any row is invalid.
     * Questions already in the course's bank (or repeated in the file) are skipped and reported.
     *
     * @return array{created: int, skipped: int, skipped_rows: array<int, string>}
     */
    public function importQuestions(Request $request): array
    {
        $canAdd = $this->checkPermission(QuestionEnum::CREATE_QUESTION->value, false);

        $request->validate([
            'course_id' => ['required', 'integer', 'exists:courses,id'],
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:5120'],
        ], [], ['course_id' => 'course']);

        $courseId = $request->integer('course_id');

        if (! $canAdd) {
            $this->checkIfAssignToMe($courseId, $request->user()->id, 'create');
        }

        $rows = Excel::toCollection(new QuestionsImport, $request->file('file'))->first() ?? collect();

        if ($rows->isEmpty()) {
            throw new AppException('The uploaded file has no question rows.');
        }

        // topic is optional so templates downloaded before it was added still work
        $missing = array_diff(array_diff(QuestionsTemplateExport::HEADINGS, ['topic']), array_keys($rows->first()->toArray()));
        if ($missing !== []) {
            throw new AppException('The file is missing these columns: '.implode(', ', $missing).'. Download a new template.');
        }

        $existingHashes = $this->model->where('course_id', $courseId)->pluck('hash')->flip();
        $knownTopics = collect(self::topicsForCourse($courseId))->mapWithKeys(fn ($t) => [mb_strtolower($t) => $t])->all();

        $prepared = [];
        $errors = [];
        $skippedRows = [];
        $hashesInFile = [];

        foreach ($rows as $index => $row) {
            $rowNumber = $index + 2;
            $rowErrors = [];

            $questionText = $this->cellText($row['question']);
            if ($questionText === '') {
                $rowErrors[] = 'question is empty';
            } elseif (mb_strlen($questionText) > 5000) {
                $rowErrors[] = 'question is longer than 5000 characters';
            }

            $correctLetter = strtolower($this->cellText($row['correct']));
            if (! in_array($correctLetter, QuestionsTemplateExport::OPTION_LETTERS, true)) {
                $rowErrors[] = 'correct must be one of A to F';
            }

            $topic = $this->cellText($row['topic'] ?? '');
            if (mb_strlen($topic) > 150) {
                $rowErrors[] = 'topic is longer than 150 characters';
            }

            $options = [];
            $correctFound = false;
            foreach (QuestionsTemplateExport::OPTION_LETTERS as $letter) {
                $text = $this->cellText($row['option_'.$letter]);
                if ($text === '') {
                    continue;
                }
                $isCorrect = $letter === $correctLetter;
                $correctFound = $correctFound || $isCorrect;
                $options[] = ['option_text' => $this->toTiptapDoc($text), 'is_correct' => $isCorrect];
            }

            if (count($options) < 2) {
                $rowErrors[] = 'at least two options are required';
            }

            if (in_array($correctLetter, QuestionsTemplateExport::OPTION_LETTERS, true) && ! $correctFound) {
                $rowErrors[] = 'the correct option ('.strtoupper($correctLetter).') is empty';
            }

            if ($rowErrors !== []) {
                $errors['row'.count($errors)] = ["Row {$rowNumber} (".implode(', ', $rowErrors).')'];

                if (count($errors) >= 10) {
                    break;
                }

                continue;
            }

            $document = $this->toTiptapDoc($questionText);
            $hash = hash('sha256', $this->questionContentHasher->hash($document));

            if ($existingHashes->has($hash)) {
                $skippedRows[] = "Row {$rowNumber} (already in the question bank)";

                continue;
            }

            if (isset($hashesInFile[$hash])) {
                $skippedRows[] = "Row {$rowNumber} (same as row {$hashesInFile[$hash]})";

                continue;
            }

            $hashesInFile[$hash] = $rowNumber;
            $prepared[] = ['question' => $document, 'hash' => $hash, 'options' => $options, 'topic' => $this->normaliseTopic($topic, $courseId, $knownTopics)];
        }

        if ($errors !== []) {
            throw new ImportException(msg: 'The Excel file contains validation errors. No question was saved.', errors: $errors, importedCount: 0);
        }

        $creatorId = $request->user()->id;

        DB::transaction(function () use ($prepared, $courseId, $creatorId) {
            foreach ($prepared as $item) {
                $question = $this->model->create([
                    'course_id' => $courseId,
                    'question' => $item['question'],
                    'topic' => $item['topic'],
                    'hash' => $item['hash'],
                    'creator_id' => $creatorId,
                    'date_filter' => date('Y-m-d'),
                ]);

                $question->options()->createMany($item['options']);
            }
        });

        return ['created' => count($prepared), 'skipped' => count($skippedRows), 'skipped_rows' => $skippedRows];
    }

    /**
     * Spreadsheet cells can be numbers or booleans; turn them into trimmed text.
     */
    private function cellText(mixed $value): string
    {
        if (is_bool($value)) {
            return $value ? 'TRUE' : 'FALSE';
        }

        return trim((string) $value);
    }

    /**
     * Wraps plain text in a rich-text (Tiptap) document, one paragraph per line.
     *
     * @return array{type: string, content: array<int, array<string, mixed>>}
     */
    private function toTiptapDoc(string $text): array
    {
        $lines = preg_split('/\r\n|\r|\n/', $text) ?: [$text];

        $paragraphs = array_map(
            fn (string $line) => trim($line) === ''
                ? ['type' => 'paragraph']
                : ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => trim($line)]]],
            $lines
        );

        return ['type' => 'doc', 'content' => $paragraphs];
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
        $data['topic'] = $this->normaliseTopic($data['topic'] ?? null, $data['course_id']);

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
            ->select('id', 'code', 'title', 'level_id', 'semester_id')
            ->with(['level:id,name,sequence_level', 'semester:id,name,sequence'])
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
