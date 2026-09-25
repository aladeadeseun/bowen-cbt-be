<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ExamIpRuleService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class ExamIpRuleController extends Controller
{
    public function __construct(
        protected ExamIpRuleService $service
    ) {}

    public function index(
        Request $request,
        int $examId
    ) {
        return ApiResponse::paginated(
            $this->service->paginateRules(
                $examId,
                min(
                    (int) $request->input(
                        'per_page',
                        20
                    ),
                    100
                )
            )
        );
    }

    public function store(
        Request $request,
        int $examId
    ) {
        $data = $request->validate([
            'ip_address' => [
                'required',
                'ip',
            ],
            'action' => [
                'required',
                'in:allow,deny',
            ],
            'reason' => [
                'nullable',
                'string',
            ],
            'is_active' => [
                'boolean',
            ],
        ]);

        $data['exam_id'] = $examId;

        return ApiResponse::created(
            $this->service->createRule($data),
            'IP rule created successfully.'
        );
    }

    public function destroy(int $id)
    {
        $this->service->removeRule($id);

        return ApiResponse::deleted(
            'IP rule deleted successfully.'
        );
    }
}