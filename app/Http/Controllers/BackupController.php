<?php

namespace App\Http\Controllers;

use App\Services\BackupService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BackupController extends Controller
{
    public function __construct(protected BackupService $service) {}

    public function index(Request $request): JsonResponse
    {
        return ApiResponse::paginated($this->service->history($request), 'Backup history retrieved successfully.');
    }

    public function store(Request $request): JsonResponse
    {
        return ApiResponse::success($this->service->createManual($request), 'Backup created successfully.');
    }

    public function download(Request $request, string $id): BinaryFileResponse
    {
        return $this->service->download($request, $id);
    }

    public function upload(Request $request): JsonResponse
    {
        return ApiResponse::success($this->service->upload($request), 'Backup uploaded and verified. You can now restore it.');
    }

    public function restore(Request $request, string $id): JsonResponse
    {
        return ApiResponse::success($this->service->restore($request, $id), 'Backup restored successfully.');
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $this->service->delete($request, $id);

        return ApiResponse::success(null, 'Backup deleted successfully.');
    }

    public function getSettings(Request $request): JsonResponse
    {
        return ApiResponse::success($this->service->getSettings($request), 'Backup schedule retrieved successfully.');
    }

    public function updateSettings(Request $request): JsonResponse
    {
        return ApiResponse::success($this->service->updateSettings($request), 'Backup schedule saved.');
    }
}
