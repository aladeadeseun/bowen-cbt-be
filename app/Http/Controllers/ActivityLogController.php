<?php

namespace App\Http\Controllers;

use App\Services\ActivityLogService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ActivityLogController extends Controller
{
    public function __construct(protected ActivityLogService $service) {}

    public function index(Request $request): JsonResponse
    {
        return ApiResponse::paginated($this->service->paginateLogs($request), 'Activity log retrieved successfully.');
    }

    public function filters(): JsonResponse
    {
        return ApiResponse::success($this->service->filterOptions());
    }
}
