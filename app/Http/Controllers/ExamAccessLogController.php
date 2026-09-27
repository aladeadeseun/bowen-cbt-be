<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\ExamAccessLog;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class ExamAccessLogController extends Controller
{
    public function __construct(
        protected ExamAccessLog $service
    ) {}

    public function index(Request $request)
    {
        return ApiResponse::paginated($this->service->paginateLogs($request));
    }
}