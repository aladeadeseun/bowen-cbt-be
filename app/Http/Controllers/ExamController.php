<?php
namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Services\ExamService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class ExamController extends Controller
{
    public function __construct(
        protected ExamService $service
    ) {}

    function index(Request $request){
        return ApiResponse::paginated(
            $this->service->paginateExams($request)
        );
    }

    function store(Request $request){
        //academic_session_id
        //class_id
        //subject_id
        
        //instructions
        //duration_minutes
        //total_marks
        //starts_at
        //ends_at
        //randomize_questions
        //randomize_options
        //show_result_to_students
        //
        return ApiResponse::created(
            $this->service->createExam($request),
            'Exam successfully created successfully.'
        );
    }

    function update(Request $request, string | int $id){
    
        return ApiResponse::success(
            $this->service->updateExam($request, $id),
            'Exam successfully updated.'
        );
    }

    function addQuestionToExam(Request $request, string | int $id){
        return ApiResponse::success(
            $this->service->addQuestion(
                $request,
                $id
            ),
            "Question added to exam successfully."
        );
    }

    function getOneExam(Request $request, string | int $id){
        return ApiResponse::success(
            $this->service->getOneExam($id),
            "Exam retrieved successfully"
        );
    }

    function getQuestionAddedToExam(Request $request, string | int $id){
        return ApiResponse::success(
            $this->service->getQuestionAddedToExam($request, $id),
            "Exam question retrieved successfully."
        );
    }

    function getExamQuestions(Request $request, string | int $id){
        return ApiResponse::paginated(
            $this->service->getExamQuestions($request, $id),
            "Exam question retrieved successfully."
        );
    }

    function getExamStudents(Request $request, string | int $id){
        return ApiResponse::success(
            $this->service->getExamStudents($request, $id),
            "Exam student retrieved successfully."
        );
    }

    function addStudentToExam(Request $request, string | int $id){
        return ApiResponse::success(
            $this->service->addStudent(
                $request,
                $id
            ),
            "Student added to exam successfully."
        );
    }

    function getStudentExamResult(Request $request, string | int $id){
        return ApiResponse::success(
            $this->service->getStudentExamResult(
                $request,
                $id
            ),
            "Exam result is successfully retrieved."
        );
    }

    function getStudentForRePermit(Request $request, string | int $id){
        return ApiResponse::success(
            $this->service->getStudentForRePermit(
                $request,
                $id
            ),
            "Exam student is successfully retrieved."
        );
    }

    function rePermitStudent(Request $request, string | int $exam_attempt_id){
        
        $this->service->rePermitStudent($request, $exam_attempt_id);

        return ApiResponse::success(
            null,
            "Student successfully repermitted."
        );
    }

    function downloadExamResult(Request $request, int | string $exam_id, string $which){
        //downloadResult
        return $this->service->downloadResult($request, $exam_id, $which);
    }
}