<?php

namespace App\Http\Controllers;

use App\Services\ExamService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class ExamController extends Controller
{
    public function __construct(
        protected ExamService $service
    ) {}

    public function index(Request $request)
    {
        return ApiResponse::paginated(
            $this->service->paginateExams($request)
        );
    }

    public function store(Request $request)
    {
        // academic_session_id

        // instructions
        // duration_minutes
        // total_marks
        // starts_at
        // ends_at
        // randomize_questions
        // randomize_options
        // show_result_to_students
        //
        return ApiResponse::created(
            $this->service->createExam($request),
            'Exam successfully created successfully.'
        );
    }

    public function update(Request $request, string|int $id)
    {

        return ApiResponse::success(
            $this->service->updateExam($request, $id),
            'Exam successfully updated.'
        );
    }

    public function addQuestionToExam(Request $request, string|int $id)
    {
        return ApiResponse::success(
            $this->service->addQuestion(
                $request,
                $id
            ),
            'Question added to exam successfully.'
        );
    }

    public function getOneExam(Request $request, string|int $id)
    {
        return ApiResponse::success(
            $this->service->getOneExam($id),
            'Exam retrieved successfully'
        );
    }

    public function getQuestionAddedToExam(Request $request, string|int $id)
    {
        return ApiResponse::success(
            $this->service->getQuestionAddedToExam($request, $id),
            'Exam question retrieved successfully.'
        );
    }

    public function getExamQuestions(Request $request, string|int $id)
    {
        return ApiResponse::paginated(
            $this->service->getExamQuestions($request, $id),
            'Exam question retrieved successfully.'
        );
    }

    public function getExamQuestionTopics(string|int $id)
    {
        return ApiResponse::success($this->service->getExamQuestionTopics($id), 'Question topics retrieved successfully.');
    }

    public function getStudentExamResult(Request $request, string|int $id)
    {
        return ApiResponse::success(
            $this->service->getStudentExamResult(
                $request,
                $id
            ),
            'Exam result is successfully retrieved.'
        );
    }

    public function getStudentForRePermit(Request $request, string|int $id)
    {
        return ApiResponse::success(
            $this->service->getStudentForRePermit(
                $request,
                $id
            ),
            'Exam student is successfully retrieved.'
        );
    }

    public function rePermitStudent(Request $request, string|int $exam_attempt_id)
    {

        $this->service->rePermitStudent($request, $exam_attempt_id);

        return ApiResponse::success(
            null,
            'Student successfully repermitted.'
        );
    }

    public function downloadExamResult(Request $request, int|string $exam_id, string $which)
    {
        // downloadResult
        return $this->service->downloadResult($request, $exam_id, $which);
    }
}
