<?php

use App\Http\Controllers\AcademicSessionController;
use App\Http\Controllers\ExamAccessLogController;
use App\Http\Controllers\ExamAttemptController;
use App\Http\Controllers\ExamIpRuleController;
use App\Http\Controllers\SchoolClassController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\StudentEnrollmentController;
use App\Http\Controllers\StudentSubjectController;
use App\Http\Controllers\SubjectController;
use App\Http\Controllers\TeacherSubjectAssignmentController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\ExamCredentialController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ExamController;
use App\Http\Controllers\ExamTypeController;
use App\Http\Controllers\QuestionController;
use App\Http\Controllers\ServeUploadedFileController;
use App\Http\Controllers\StudentAuthController;

// Route::get('/user', function (Request $request) {
//     return $request->user();
// })->middleware('auth:sanctum');

Route::get("/", function(Request $request){
    return response()->json(["success"=>true, "message"=>"Hello world"]);
});

//Route::prefix('admin')

Route::post("login", [AuthController::class, "login"]);

//I need to use student/login because of conflict with admin routes, do not change
Route::post("student/login", [StudentAuthController::class, "login"]);

Route::middleware(['jwt.cookie', 'auth:sanctum'])->group(function () {

    Route::get(uri:"logout", action:[AuthController::class, "logout"]);    
    Route::get(uri:"current-user", action:[AuthController::class, "currentUser"]);
    Route::post(uri:"change-password", action:[AuthController::class, "changePassword"]);

    Route::get(
        'file-upload/{which}/{file}',
        [ServeUploadedFileController::class, "serveQuestionImage"]
    )->name("serve_uploaded_file");


    //Admin Staff API
    Route::middleware([
        'has.change.psd.is.active',
        'add.perm.to.req', 
        'log.admin.activity'
    ])->group(function(){

        Route::apiResource(
            'academic-sessions',
            AcademicSessionController::class
        )->only(["store", "index", "update"]);
        

        Route::patch(
            'academic-sessions/{id}/set-current',
            [AcademicSessionController::class, 'setCurrent']
        );

        Route::get(
            'academic-sessions/current',
            [AcademicSessionController::class, 'getCurrentSession']
        );

        Route::apiResource(
            'classes',
            SchoolClassController::class
        );

        Route::apiResource(
            'exam-types',
            ExamTypeController::class
        );

        Route::apiResource(
            'students',
            StudentController::class
        )->only(["store", "index", "update"]);

        Route::get(
            'students/{id}/current-enrollment',
            [StudentController::class, 'currentEnrollment']
        );

        Route::post(
            'students/upload',
            [StudentController::class, 'importStudent']
        );

        Route::get(
            'students/download-template',
            [StudentController::class, 'downloadTemplate']
        );

        Route::patch(
            'students/enrollments/re-assign',
            [StudentEnrollmentController::class, 'reAssignStudent']
            //
        );

        Route::get(
            'students/{class_id}/enrollments/re-assign',
            [StudentEnrollmentController::class, 'getStudentForReAssignment']
        );

        //changeStatus
        Route::patch(
            'students/enrollments/change-status',
            [StudentEnrollmentController::class, 'changeStatus']
            //
        );

        Route::patch(
            'students/enrollments/{current_enrollment_id}/reverse-promotion',
            [StudentEnrollmentController::class, 'reversePromotion']
        );

        Route::get(
            'students/{class_id}/enrollments/promotions',
            [StudentEnrollmentController::class, 'getStudentForPromotion']
        );

        Route::patch(
            'students/{next_class_id}/enrollments/promotions',
            [StudentEnrollmentController::class, 'promoteStudents']
        );

        //getStudentForReAssignment

        Route::patch(
            'students/{next_class_id}/enrollments/promotions',
            [StudentEnrollmentController::class, 'promoteStudents']
        );

        //

        // Route::post(
        //     'students/enrollments',
        //     [StudentEnrollmentController::class, "enroll"]
        // );

        //
        // Route::get(
        //     'students/enrollments',
        //     [StudentEnrollmentController::class, "getStudentEnrollment"]
        // );

        // Route::post(
        //     'enrollments/{id}/promote',
        //     [StudentEnrollmentController::class, 'promote']
        // );

        // Route::post(
        //     'enrollments/{id}/withdraw',
        //     [StudentEnrollmentController::class, 'withdraw']
        // );

        Route::apiResource(
            'subjects',
            SubjectController::class
        );

        // Route::apiResource(
        //     'student-subjects',
        //     StudentSubjectController::class
        // );

        Route::get(
            'student-subjects',
            [StudentSubjectController::class, 'studentSubject']
        );

        Route::post(
            'student-subjects',
            [StudentSubjectController::class, 'assignSubjectToStudent']
        );

        Route::delete(
            'student-subjects/{id}',
            [StudentSubjectController::class, "deleteSubjectAssignToStudent"]
        );

        Route::get(
            'teacher-subject-assignments',
            [TeacherSubjectAssignmentController::class, "index"]
        );

        Route::post(
            'teacher-subject-assignments',
            [TeacherSubjectAssignmentController::class, "assignTeacher"]
        );

        Route::get(
            'teacher-subject-assignments/staff-teacher',
            [TeacherSubjectAssignmentController::class, 'getAllStaffTeacher']
        );

        Route::apiResource(
            'questions',
            QuestionController::class
        )->only(["index", "store", 'update']);

        Route::post(
            'questions/upload-image',
            [QuestionController::class, "uploadImage"]
        );

        //getDateFilter
        Route::get(
            'questions/date-filters/{class_id}/{subject_id}',
            [QuestionController::class, "getDateFilter"]
        );

        Route::get(
            'questions/subject-class/{from}',
            [QuestionController::class, "getClassAndSubject"]
        );

        Route::get(
            'questions/{id}/fetch',
            [QuestionController::class, 'getOneQuestion']
        );

        //
        Route::patch(
            'questions/{id}/toggle',
            [QuestionController::class, 'toggleQuestion']
        );

        Route::apiResource(
            'exams',
            ExamController::class
        )->only(["index", "store", "update"]);

        Route::patch(
            'exams/{id}/questions',
            [ExamController::class, 'addQuestionToExam']
        );

        Route::get(
            'exams/{id}/get-one',
            [ExamController::class, 'getOneExam']
        );

        Route::get(
            'exams/{id}/question-added-to-exam',
            [ExamController::class, 'getQuestionAddedToExam']
        );

        Route::get(
            'exams/{id}/questions',
            [ExamController::class, 'getExamQuestions']
        );

        Route::get(
            'exams/{id}/students',
            [ExamController::class, 'getExamStudents']
        );

        Route::patch(
            'exams/{id}/students',
            [ExamController::class, 'addStudentToExam']
        );

        Route::get(
            'exams/{id}/results',
            [ExamController::class, 'getStudentExamResult']
        );

        Route::get(
            'exams/{id}/re-permits',
            [ExamController::class, 'getStudentForRePermit']
        );

        //
        Route::get(
            'exams/{id}/download-result/{which}',
            [ExamController::class, 'downloadExamResult']
        );

        Route::post(
            'exams/attempt/{exam_attempt_id}/re-permits',
            [ExamController::class, 'rePermitStudent']
        );

        //

        // Route::post(
        //     'exams/{id}/publish',
        //     [ExamController::class, 'publish']
        // );

        // Route::post(
        //     'exams/{id}/cancel',
        //     [ExamController::class, 'cancel']
        // );

        Route::get(
            'exam-credentials',
            [ExamCredentialController::class, 'getCredentials']
        );

        Route::post(
            'exam-credentials/generate',
            [ExamCredentialController::class, 'generate']
        );

        Route::patch(
            'exam-credentials/{id}/toggle',
            [ExamCredentialController::class, 'toggle']
        );

        Route::apiResource(
            'exam-ip-rules',
            ExamIpRuleController::class
        )->only(["index", "store", "destroy"]);

        Route::get(
            'exam-access-logs',
            [ExamAccessLogController::class, 'index']
        );

        // Route::get(
        //     'audit-logs',
        //     [AuditLogController::class, 'index']
        // );

        Route::post(
            'exam-attempts/{id}/re-permit',
            [ExamAttemptController::class, 'rePermit']
        );

        //End Admin Route


        //Teacher Route
        Route::get(
            'teachers/subjects',
            [TeacherSubjectAssignmentController::class, 'mySubjects']
        );

        // Route::get(
        //     'questions',
        //     [QuestionController::class, 'myQuestions']
        // );

        // Route::post(
        //     'questions',
        //     [QuestionController::class, 'store']
        // );

        // Route::put(
        //     'questions/{id}',
        //     [QuestionController::class, 'update']
        // );

        // Route::delete(
        //     'questions/{id}',
        //     [QuestionController::class, 'destroy']
        // );

        Route::get("users/all-permissions",[UserController::class, "getPermissions"]);
        Route::apiResource("users", UserController::class)->only(["store", "update", "index"]);
        Route::patch("users/{id}/toggle-account", [UserController::class, "toggleStaffAccount"]);
        Route::get("users/{id}/permissions", [UserController::class, "getUserPermission"]);
        Route::put("users/{id}/save-permission", [UserController::class, "savePermission"]);
        //
        Route::patch("users/{id}/reset-password", [UserController::class, "resetUserPassword"]);

        //End Teacher Route
    });//end middleware
    //Admin Staff API
});

//login
Route::middleware(['auth:student'])->group(function () {
    Route::get(uri:"/student/logout", action:[StudentAuthController::class, "logout"]);
    Route::get('/student/dashboard', [StudentAuthController::class, 'dashboard']); // Student viewing available exams
    Route::get('/student/exam/{exam_id}', [ExamAttemptController::class, "start"]);
    Route::put(
        "student/exam-attempts/{attempt_id}/answers/{question_id}", 
        [ExamAttemptController::class, 'saveExamQuestionOption']
    );

    //submit
    Route::post(
        'student/exam-attempts/{exam_attempt_id}/submit-exam',
        [ExamAttemptController::class, "submit"]
    );
    //Route::post('/student/exams/{exam}/submit', [StudentExamController::class, 'submit']);
});