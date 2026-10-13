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
            'Exam successfully updated successfully.'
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
}