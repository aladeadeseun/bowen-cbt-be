<?php

namespace App\Services;

use App\Models\ExamIpRule;

class ExamIpRuleService extends BaseService
{
    public function __construct(
        protected ExamIpRule $ipRule
    ) {
        $this->model = $ipRule;

        $this->defaultRelations = [
            'exam',
        ];
    }

    public function paginateRules(
        int $examId,
        int $perPage = 20
    ) {
        return $this->model
            ->with('exam')
            ->where('exam_id', $examId)
            ->latest()
            ->paginate($perPage);
    }

    public function createRule(
        array $data
    ): ExamIpRule {
        return $this->model->create($data);
    }

    public function removeRule(
        int $id
    ): bool {
        return $this->delete($id);
    }

    public function isAllowed(
        int $examId,
        string $ip
    ): bool {
        $deny = $this->model
            ->where('exam_id', $examId)
            ->where('ip_address', $ip)
            ->where('action', 'deny')
            ->where('is_active', true)
            ->exists();

        if ($deny) {
            return false;
        }

        $hasAllowRules = $this->model
            ->where('exam_id', $examId)
            ->where('action', 'allow')
            ->where('is_active', true)
            ->exists();

        if (!$hasAllowRules) {
            return true;
        }

        return $this->model
            ->where('exam_id', $examId)
            ->where('ip_address', $ip)
            ->where('action', 'allow')
            ->where('is_active', true)
            ->exists();
    }
}