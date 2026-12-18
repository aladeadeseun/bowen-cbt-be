<?php

use App\Http\Controllers\AcademicSessionController;
use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\ExamAccessLogController;
use App\Http\Controllers\ExamAttemptController;
use App\Http\Controllers\ExamController;
use App\Http\Controllers\ExamCredentialController;
use App\Http\Controllers\ExamIpRuleController;
use App\Http\Controllers\ExamStudentController;
use App\Http\Controllers\ExamTypeController;
use App\Http\Controllers\FacultyController;
use App\Http\Controllers\LecturerCourseAssignmentController;
use App\Http\Controllers\LevelController;
use App\Http\Controllers\QuestionController;
use App\Http\Controllers\SemesterController;
use App\Http\Controllers\ServeUploadedFileController;
use App\Http\Controllers\StudentAuthController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\StudentEnrollmentController;
use App\Http\Controllers\UserController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Route::get('/user', function (Request $request) {
//     return $request->user();
// })->middleware('auth:api');

Route::get('/', function (Request $request) {
    return response()->json(['success' => true, 'message' => 'Hello world']);
});

// Route::prefix('admin')

Route::post('login', [AuthController::class, 'login']);

// I need to use student/login because of conflict with admin routes, do not change
Route::post('student/login', [StudentAuthController::class, 'login']);

Route::middleware(['jwt.cookie', 'auth:api'])->group(function () {

    Route::get(uri: 'logout', action: [AuthController::class, 'logout']);
    Route::get(uri: 'current-user', action: [AuthController::class, 'currentUser']);
    Route::post(uri: 'change-password', action: [AuthController::class, 'changePassword']);

    Route::get(
        'file-upload/{which}/{file}',
        [ServeUploadedFileController::class, 'serveQuestionImage']
    )->name('serve_uploaded_file');

    // Admin Staff API
    Route::middleware([
        'has.change.psd.is.active',
        'add.perm.to.req',
        'log.activity',
    ])->group(function () {

        Route::apiResource(
            'academic-sessions',
            AcademicSessionController::class
        )->only(['store', 'index', 'update']);

        Route::patch(
            'academic-sessions/{id}/set-current',
            [AcademicSessionController::class, 'setCurrent']
        );

        Route::get(
            'academic-sessions/current',
            [AcademicSessionController::class, 'getCurrentSession']
        );

        Route::apiResource('faculties', FacultyController::class);
        Route::apiResource('departments', DepartmentController::class);
        Route::apiResource('levels', LevelController::class);
        Route::apiResource('semesters', SemesterController::class);

        Route::apiResource(
            'exam-types',
            ExamTypeController::class
        );

        Route::apiResource(
            'students',
            StudentController::class
        )->only(['store', 'index', 'update']);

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
            'students/{level_id}/enrollments/re-assign',
            [StudentEnrollmentController::class, 'getStudentForReAssignment']
        );

        Route::patch(
            'students/enrollments/{current_enrollment_id}/reverse-promotion',
            [StudentEnrollmentController::class, 'reversePromotion']
        );

        Route::get(
            'students/{level_id}/enrollments/promotions',
            [StudentEnrollmentController::class, 'getStudentForPromotion']
        );

        Route::patch(
            'students/{next_level_id}/enrollments/promotions',
            [StudentEnrollmentController::class, 'promoteStudents']
        );

        // getStudentForReAssignment

        Route::patch(
            'students/{next_level_id}/enrollments/promotions',
            [StudentEnrollmentController::class, 'promoteStudents']
        );

        //
        Route::get(
            'students/{level_id}/enrollments',
            [StudentEnrollmentController::class, 'getStudentEnrollment']
        );

        // changeStatus
        Route::patch(
            'students/{level_id}/enrollments',
            [StudentEnrollmentController::class, 'changeStatus']
            //
        );

        Route::get('courses/download-template', [CourseController::class, 'downloadTemplate']);
        Route::post('courses/upload', [CourseController::class, 'import']);
        Route::apiResource('courses', CourseController::class);

        Route::get('lecturer-course-assignments/lecturers', [LecturerCourseAssignmentController::class, 'lecturers']);
        Route::get('lecturer-course-assignments', [LecturerCourseAssignmentController::class, 'index']);
        Route::post('lecturer-course-assignments', [LecturerCourseAssignmentController::class, 'store']);
        Route::delete('lecturer-course-assignments/{id}', [LecturerCourseAssignmentController::class, 'destroy']);

        Route::apiResource(
            'questions',
            QuestionController::class
        )->only(['index', 'store', 'update']);

        Route::get('questions/download-template', [QuestionController::class, 'downloadTemplate']);
        Route::post('questions/upload', [QuestionController::class, 'import']);

        Route::post(
            'questions/upload-image',
            [QuestionController::class, 'uploadImage']
        );

        Route::get('questions/topics/{course_id}', [QuestionController::class, 'getTopics']);

        // getDateFilter
        Route::get(
            'questions/date-filters/{course_id}',
            [QuestionController::class, 'getDateFilter']
        );

        Route::get(
            'questions/courses/{from}',
            [QuestionController::class, 'getQuestionCourses']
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
        )->only(['index', 'store', 'update']);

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

        Route::get('exams/{id}/question-topics', [ExamController::class, 'getExamQuestionTopics']);

        Route::get('exams/students/download-template', [ExamStudentController::class, 'downloadTemplate']);
        Route::get('exams/{id}/students', [ExamStudentController::class, 'index']);
        Route::get('exams/{id}/students/candidates', [ExamStudentController::class, 'candidates']);
        Route::post('exams/{id}/students', [ExamStudentController::class, 'store']);
        Route::post('exams/{id}/students/upload', [ExamStudentController::class, 'import']);
        Route::delete('exams/{id}/students', [ExamStudentController::class, 'destroy']);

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
        )->only(['index', 'store', 'destroy']);

        Route::get(
            'exam-access-logs',
            [ExamAccessLogController::class, 'index']
        );

        Route::get('activity-logs', [ActivityLogController::class, 'index']);
        Route::get('activity-logs/filters', [ActivityLogController::class, 'filters']);

        Route::post(
            'exam-attempts/{id}/re-permit',
            [ExamAttemptController::class, 'rePermit']
        );

        // End Admin Route

        // Lecturer Route
        Route::get('lecturers/courses', [LecturerCourseAssignmentController::class, 'myCourses']);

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

        // Backup & restore (admin accounts only, enforced in BackupService)
        Route::get('backups/settings', [BackupController::class, 'getSettings']);
        Route::put('backups/settings', [BackupController::class, 'updateSettings']);
        Route::post('backups/upload', [BackupController::class, 'upload']);
        Route::get('backups', [BackupController::class, 'index']);
        Route::post('backups', [BackupController::class, 'store']);
        Route::get('backups/{id}/download', [BackupController::class, 'download']);
        Route::post('backups/{id}/restore', [BackupController::class, 'restore']);
        Route::delete('backups/{id}', [BackupController::class, 'destroy']);

        Route::get('users/all-permissions', [UserController::class, 'getPermissions']);
        Route::apiResource('users', UserController::class)->only(['store', 'update', 'index']);
        Route::patch('users/{id}/toggle-account', [UserController::class, 'toggleStaffAccount']);
        Route::get('users/{id}/permissions', [UserController::class, 'getUserPermission']);
        Route::put('users/{id}/save-permission', [UserController::class, 'savePermission']);
        //
        Route::patch('users/{id}/reset-password', [UserController::class, 'resetUserPassword']);

        // End Lecturer Route
    }); // end middleware
    // Admin Staff API
});

// login
Route::middleware(['jwt.cookie', 'auth:student'])->group(function () {
    Route::get(uri: '/student/logout', action: [StudentAuthController::class, 'logout']);
    Route::get('/student/dashboard', [StudentAuthController::class, 'dashboard']); // Student viewing available exams
    Route::get('/student/exam-history', [StudentAuthController::class, 'history']);
    Route::get('/student/exam/{exam_id}', [ExamAttemptController::class, 'start']);
    Route::put(
        'student/exam-attempts/{attempt_id}/answers/{question_id}',
        [ExamAttemptController::class, 'saveExamQuestionOption']
    );

    // submit
    Route::post(
        'student/exam-attempts/{exam_attempt_id}/submit-exam',
        [ExamAttemptController::class, 'submit']
    );
    // Route::post('/student/exams/{exam}/submit', [StudentExamController::class, 'submit']);
});
