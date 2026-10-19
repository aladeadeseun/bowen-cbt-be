<?php

namespace App\Services;

use Maatwebsite\Excel\Facades\Excel;
use App\Enums\ExamAttemptEnum;
use App\Enums\ExamStatusEnum;
use App\Enums\ModuleEnum;
use App\Enums\Permissions\ExamEnum;
use App\Enums\StudentEnrollmentEnum;
use App\Exception\AppException;
use App\Exception\ValidationBagsException;
use App\Exports\ExamResultExport;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\ExamStudent;
use App\Models\Question;
use App\Models\StudentEnrollment;
use App\Rules\ActiveCurrentSession;
use App\Utility\Helper;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Barryvdh\DomPDF\Facade\Pdf;

class ExamService extends BaseService
{
    public function __construct(
        protected Exam $exam
    ) {
        
        parent::__construct(...Helper::getPermissionArg(ModuleEnum::EXAM));

        $this->model = $exam;

        $this->defaultRelations = [
            'academicSession:id,name',
            'class:id,name',
            'subject:id,name',
            'examType:id,name'
            //'questions.options',
        ];
    }

    private function validateInput(Request $request){
        return $request->validate([
            //"academic_session_id"       => [ 'required', 'integer', 'exists:academic_sessions,id',],
            'academic_session_id'       => [ 
                'required', 
                'exists:academic_sessions,id', 
                new ActiveCurrentSession
            ],

            "class_id"                  => [ 
                'required', 'integer', 
                Rule::exists("classes", "id")->withoutTrashed()
            ],

            'subject_id'                => [ 
                'required', 'integer',
                Rule::exists("subjects", "id")->withoutTrashed()
            ],

            'exam_type_id'              => [ 
                'required', 
                'integer',
                Rule::exists("exam_types", "id")->withoutTrashed()
            ],
            'instructions'              => [ 'nullable', 'string', 'max:3000' ],
            'duration_minutes'          => [ 'required', 'integer', 'between:1,600' ],
            'total_marks'               => [ 'required', 'integer', 'between:1,9999' ],
            'starts_at'                 => [ 'required', 'date' ],
            'ends_at'                   => [ 'required', 'date', 'after:starts_at' ],
            'randomize_options'         => [ 'required', 'boolean' ],
            'randomize_questions'       => [ 'required', 'boolean' ],
            'show_result_to_students'   => [ 'required', 'boolean' ],
            'status'                    => [ 'sometimes', new Enum(ExamStatusEnum::class) ],
        ]);
    }

    private function getExamResultHelper(string | int $exam_id){
        
        return ExamAttempt::with([
            "exam:id,total_marks", 
            "student:id,first_name,last_name,middle_name,student_number,gender"
        ])
            ->select(
                "exam_id", 
                "student_id", 
                "started_at", 
                "submitted_at", 
                "score", 
                "percentage",
                "id"
            )
            ->where("exam_id", $exam_id)
            ->where(
                fn($q) => $q->where("status", ExamAttemptEnum::SUBMITTED->value)
                            ->orWhere("status", ExamAttemptEnum::RE_PERMITTED->value)
            )
            ->get();
    }

    public function paginateExams(Request $request) {
        
        $this->checkPermission(ExamEnum::VIEW_EXAM->value);

        $query = $this->model->with($this->defaultRelations)
                ->withCount(["questions", "students"]);

        $sessionId = Helper::isNumeric($request->input("academic_session_id"));

        $query->where('academic_session_id', $sessionId);

        $classId = Helper::isNumeric($request->input('class_id'), false);

        if ($classId) {
            $query->where('class_id', $classId);
        }

        $subjectId = Helper::isNumeric($request->input('subject_id'), false);

        if ($subjectId) {
            $query->where('subject_id', $subjectId);
        }

        return $query->latest()->paginate($this->getPerPage($request));
    }

    public function createExam(Request $request): Exam {

        $this->checkPermission(ExamEnum::CREATE_EXAM->value);

        $data = $this->validateInput($request);

        $exists = $this->model->where(
            'academic_session_id', $data['academic_session_id'],
        )->where(
            'subject_id', $data['subject_id']
        )->where(
            'class_id', $data['class_id']
        )->where(
            'exam_type_id', $data['exam_type_id']
        )->limit(1)->first();

        if($exists){
            throw new AppException("Exam with session, subject, class and exam type already exists.");
        }

        $exam = $this->model->create($data);

        return $this->model->newQuery()
            ->with($this->defaultRelations)
            ->withCount(["questions", "students"])
            ->find($exam->id);
    }

    public function updateExam(Request $request, int $id): Exam {

        $this->checkPermission(ExamEnum::EDIT_EXAM->value);

        $data = $this->validateInput($request);

        $exists = $this->model->where(
            'academic_session_id', $data['academic_session_id'],
        )->where(
            'subject_id', $data['subject_id']
        )->where(
            'class_id', $data['class_id']
        )->where(
            'exam_type_id', $data['exam_type_id']
        )->where("id", "<>",$id)->limit(1)->first();

        if($exists){
            throw new AppException("Exam with selected data already exists.");
        }

        $exam = $this->model->withCount(['students', 'questions'])->findOrFail($id);

        $errors = [];

        // Use ->questions_count (property) instead of ->questionsCount() (method)
        if ($exam->questions_count > 0 && $exam->subject_id !== $data['subject_id']) {
            $errors['subject_id'] = ["Subject cannot be updated after questions have been added to the exam."]; 
        }

        // Use ->questions_count (property) instead of ->questionsCount() (method)
        if ($exam->students_count > 0 && $exam->class_id !== $data['class_id']) {
            $errors['class_id'] = ["Class cannot be updated after students have been added to the exam."]; 
        }

        if(count($errors) > 0){
            throw new ValidationBagsException("Exam update error.", $errors);
        }

        $exam->update($data);

        return $this->model->newQuery()
            ->with($this->defaultRelations)
            ->withCount(["questions", "students"])
            ->find($exam->id);
    }

    public function addQuestion(Request $request, string | int $examId): Exam {

        $this->checkPermission(ExamEnum::ADD_QUESTION->value);

        $exam = $this->model->findOrFail($examId);

        $data = $request->validate([
            'question_ids' => ['required', 'array', 'min:1'],
            'question_ids.*' => [
                    'integer', 
                    Rule::exists('questions', 'id')->where(function ($query) use ($exam) {
                        return $query->where('class_id', $exam->class_id)
                            ->where('subject_id', $exam->subject_id);
                    }),
                ],
        ]);

        /**
         * 
         * Why sync() is perfect for this:
         * 
         * It looks at the array of IDs you pass.
         * 
         * Any ID currently in the pivot table for that exam that is not in your array gets deleted/detached.
         * 
         * Any ID in your array that isn't currently there gets attached.
         * 
         * Any ID that is already there remains untouched.
         * 
         * It handles everything in a single, clean database operation!
         */

        $exam->questions()->sync($data['question_ids']);

        /**
         * This line of code adds or updates a specific question relationship on an exam's many-to-many pivot table without deleting any of the existing questions already linked to that exam.
         * 
         * Here is a detailed breakdown of how each part works:
         * 
         * 1. $exam->questions()
         * This accesses the many-to-many relationship method defined on your Exam model (which connects exams to questions via a pivot table, usually named exam_question).
         * 
         * 2. syncWithoutDetaching()
         * Unlike standard sync() (which completely wipes out old relations not included in your new list) or attach() (which can cause duplicate entry errors if the ID is already attached), syncWithoutDetaching() behaves like this:
         * 
         * If the question is already attached: It leaves it alone (or updates its pivot data if specified).
         * 
         * If the question is NOT yet attached: It adds it to the pivot table.
         * 
         * Other existing questions: Any other questions already linked to this exam that are not mentioned in this method call remain untouched and safe.
         * 
         * 3. [$questionId => $pivotData] (The Argument)
         * 
         * This is an associative array used when your pivot table has extra columns (additional fields besides just the foreign keys, such as score, section_number, or sort_order).
         * 
         * The Key ($questionId): The primary ID of the question you want to sync (e.g., 12).
         * 
         * The Value ($pivotData): An array of extra column data to save into the pivot table row for that relationship.
         */
        // $exam->questions()->syncWithoutDetaching([
        //     $questionId => $pivotData,
        // ]);

        // return $exam->fresh(
        //     $this->defaultRelations
        // );

        //return $data['question_ids'];
        return Exam::with(['questions:id,question,is_active'])->select("id")->findOrFail($exam->id);
    }

    public function addStudent(Request $request, string | int $id) {

        $this->checkPermission(ExamEnum::ADD_STUDENT->value);

        $exam = $this->model->findOrFail($id);

        $data = $request->validate([
            'student_ids' => [ 'array'],
            'student_ids.*' => [
                    'integer', 
                    'required',
                    Rule::exists('student_enrollments', 'student_id')->where(function ($query) use ($exam) {
                        return $query->where('class_id', $exam->class_id)
                            ->where('academic_session_id', $exam->academic_session_id)
                            ->where('status', StudentEnrollmentEnum::ACTIVE->value);
                    }),
                ],
        ]);

        /**
         * 
         * Why sync() is perfect for this:
         * 
         * It looks at the array of IDs you pass.
         * 
         * Any ID currently in the pivot table for that exam that is not in your array gets deleted/detached.
         * 
         * Any ID in your array that isn't currently there gets attached.
         * 
         * Any ID that is already there remains untouched.
         * 
         * It handles everything in a single, clean database operation!
         */

        $exam->students()->sync($data['student_ids']);

        /**
         * This line of code adds or updates a specific question relationship on an exam's many-to-many pivot table without deleting any of the existing questions already linked to that exam.
         * 
         * Here is a detailed breakdown of how each part works:
         * 
         * 1. $exam->questions()
         * This accesses the many-to-many relationship method defined on your Exam model (which connects exams to questions via a pivot table, usually named exam_question).
         * 
         * 2. syncWithoutDetaching()
         * Unlike standard sync() (which completely wipes out old relations not included in your new list) or attach() (which can cause duplicate entry errors if the ID is already attached), syncWithoutDetaching() behaves like this:
         * 
         * If the question is already attached: It leaves it alone (or updates its pivot data if specified).
         * 
         * If the question is NOT yet attached: It adds it to the pivot table.
         * 
         * Other existing questions: Any other questions already linked to this exam that are not mentioned in this method call remain untouched and safe.
         * 
         * 3. [$questionId => $pivotData] (The Argument)
         * 
         * This is an associative array used when your pivot table has extra columns (additional fields besides just the foreign keys, such as score, section_number, or sort_order).
         * 
         * The Key ($questionId): The primary ID of the question you want to sync (e.g., 12).
         * 
         * The Value ($pivotData): An array of extra column data to save into the pivot table row for that relationship.
         */
        // $exam->questions()->syncWithoutDetaching([
        //     $questionId => $pivotData,
        // ]);

        // return $exam->fresh(
        //     $this->defaultRelations
        // );

        return ExamStudent::select("student_id")->where("exam_id", $exam->id)->get();
    }

    public function getOneExam(string | int $id): Exam{
        return $this->model->newQuery()
            ->with($this->defaultRelations)
            ->withCount(["questions", "students"])
            ->findOrFail($id);
    }

    //This are question already added to this exam
    function getQuestionAddedToExam(Request $request, string | int $id){
        $this->checkPermission(ExamEnum::ADD_QUESTION->value);

        Helper::isNumeric($id);

        return Exam::with(['questions:id,question,is_active'])->select("id")->findOrFail($id);
    }

    //this are question to be added to exam from question bank
    function getExamQuestions(Request $request, string | int $id){

        $this->checkPermission(ExamEnum::ADD_QUESTION->value);

        Helper::isNumeric($id);

        $exam = Exam::findOrFail($id);

        //$query->latest()->paginate($this->getPerPage($request));

        return Question::select("id", "question", 'is_active')
            ->where('subject_id', $exam->subject_id)
            ->where('class_id', $exam->class_id)
            ->latest()
            ->paginate($this->getPerPage($request));
    }

    //This are the student eligible to be added to exam
    function getExamStudents(Request $request, string | int $id){

        $this->checkPermission(ExamEnum::ADD_STUDENT->value);

        Helper::isNumeric($id);

        $exam = Exam::findOrFail($id);

        return [
            "student_enrollments" => (
                StudentEnrollment::with(["student:id,first_name,last_name,student_number,photo,middle_name"])
                    ->select("student_id", "id", 'status')
                    ->where('class_id', $exam->class_id)
                    ->where('academic_session_id', $exam->academic_session_id)
                    ->where('status', StudentEnrollmentEnum::ACTIVE->value)->get()
            ),
            "student_added_to_exam" => ExamStudent::select("student_id")->where("exam_id", $exam->id)->get()
        ];
    }

    function getStudentExamResult(Request $request, string | int $exam_id){
        
        $this->checkPermission(ExamEnum::VIEW_RESULT->value);

        $exam = Exam::select("id")->findorFail($exam_id);

        return $this->getExamResultHelper($exam->id);
    }

    function getStudentForRePermit(Request $request, string | int $exam_id){
        $this->checkPermission(ExamEnum::RE_PERMIT->value);

        $exam = Exam::select("id")->findorFail($exam_id);

        return ExamAttempt::with([
            "exam:id", 
            "student:id,first_name,last_name,middle_name,student_number"
        ])
            ->select(
                "exam_id", 
                "student_id", 
                "started_at", 
                "submitted_at", 
                "id", "status"
            )
            ->where("exam_id", $exam->id)
            ->where("status", "<>", ExamAttemptEnum::CANCELLED->value)
            ->get();
    }

    function rePermitStudent(Request $request, int | string $attemtId){

        $this->checkPermission(ExamEnum::RE_PERMIT->value);

        $examAttempt = ExamAttempt::with(["exam:id,starts_at,ends_at"])
                        ->select("id", 'exam_id', 'status', 'time_remaining_seconds')
                        ->findOrFail($attemtId);
    
        $validated = $request->validate([
            'duration_minutes' => ['nullable', 'integer', 'between:1,600' ]
        ]);
        ExamAttempt::isOngoing($examAttempt->exam->starts_at, $examAttempt->exam->ends_at, true);

        $update = ["status" => ExamAttemptEnum::RE_PERMITTED->value];

        if($validated['duration_minutes'] && $examAttempt->status === ExamAttemptEnum::IN_PROGRESS->value){ 
            $update['duration_minutes'] = $examAttempt->duration_minutes + ($validated['duration_minutes'] * 60);
        }

        $examAttempt->update($update);
    }

    function downloadResult(Request $request, int | string $exam_id, string $which){

        $this->checkPermission(ExamEnum::DOWNLOAD_RESULT->value);

        if(!($which === "pdf" || $which === "xlsx")) 
            throw new AppException("You can only donwload pdf and excel.");

        $exam = Exam::with($this->defaultRelations)->select()->findorFail($exam_id);

        $data = $this->getExamResultHelper($exam_id);

        if($which === "xlsx"){
            $fileName = "exam-result.xlsx";
            return Excel::download(new ExamResultExport(data: $data), $fileName);
        }else{
            
            $rows = [];

            $totalStudents = $data->count();
            $passedCount   = 0;
            $failedCount   = 0;
            $highestScore  = 0;
            $totalScore = 0;

            foreach($data as $d){

                
                $score = floatval(($d->score ?? 0));
                $total_marks = floatval($d->exam->total_marks);
                $percentage = (($score > 0 ? round($score / $total_marks, 2) : 0) * 100);

                $totalScore += $score;

                $student = $d->student;

                $remark = "Failed";

                if($percentage >= 50){
                    $remark = "Passed";
                    $passedCount += 1;
                }else{
                    $failedCount += 1;
                }

                if($score > $highestScore){
                    $highestScore = $score;
                }

                $rows[] = [
                    "admission_number"  => $student->student_number,
                    "name"              => (
                                            $student->last_name 
                                            . ($student->middlename ? (" ".$student->middlename) : " ")
                                            . $student->first_name
                                        ),
                    "gender"            => $student->gender,
                    "score"             => $score,
                    "percentage"        => $percentage,
                    "remark"            => $remark,
                    "started_at"        => $d->started_at?->format('M d, Y @ h:i A'),
                    "submitted_at"      => $d->submitted_at?->format('M d, Y @ h:i A'),
                    "status"            => $d->status,
                    //'total_marks'       => $exam->total_marks,
                ];
            }
            // 2. Compute class metrics for the summary section
            

            $stats = [
                'total'     => $totalStudents,
                'passed'    => $passedCount,
                'failed'    => $failedCount,
                'avg_score' => round($totalScore / $totalStudents),
                'highest'   => $highestScore,
                'pass_rate' => $totalStudents > 0 ? round(($passedCount / $totalStudents) * 100, 1) : 0,
            ];

            // 3. Load the blade view and pass data
            $pdf = Pdf::loadView('pdf.exam-results', [
                'rows'           => $rows,
                'stats'         => $stats,
                'title'         => $exam->academicSession->name." ".$exam->examType->name,
                'subtitle'      => $exam->class->name." . ".$exam->subject->name,
                "total_marks"   => $exam->total_marks,
            ]);

            // Option A: Set paper size and orientation (A4 Portrait or Landscape)
            $pdf->setPaper('a4', 'portrait');

            // Option B: Download directly
            return $pdf->download("exam_results_{$exam->id}.pdf");

            // Option C: Stream in browser tab (recommended during testing)
            // return $pdf->stream("exam_results_{$exam->id}.pdf");
        }
    }
}