<?php

namespace App\Http\Controllers;

use App\Services\ExamCredentialService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class ExamCredentialController extends Controller
{
    public function __construct(
        protected ExamCredentialService $service
    ) {}

    function getCredentials(Request $request, string | int $exam_id){
        return ApiResponse::success(
            "Exam credential successfully retrived",
            $this->service->getCredential($exam_id)
        );
    }

    function generateCredential(Request $request, string | int $exam_id){
        $this->service->generateCredential($exam_id);
        return ApiResponse::success(
            null,
            "Exam credential successfully generated."
        );
    }

    function toggleCredential(Request $request, string | int $exam_id){
        return ApiResponse::success(
            $this->service->toggleCredential($exam_id),
            "Exam credential successfully toggled"
        );
    }
}