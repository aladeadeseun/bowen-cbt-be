<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ExamAccessLog;
use App\Services\AuditLogService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public function __construct(
        protected AuditLogService $service
    ) {}

    public function index(Request $request)
    {
        return ApiResponse::paginated(
            $this->service->paginateLogs(
                min(
                    (int) $request->input('per_page', 50),
                    100
                ),
                $request->input('user_id'),
                $request->input('action')
            )
        );
    }
}