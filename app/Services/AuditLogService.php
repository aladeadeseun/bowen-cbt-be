<?php

namespace App\Services;

use App\Models\AuditLog;

class AuditLogService extends BaseService
{
    public function __construct(
        protected AuditLog $auditLog
    ) {
        $this->model = $auditLog;
    }

    public function record(
        array $data
    ): AuditLog {
        return $this->model->create($data);
    }

    public function paginateLogs(
        int $perPage = 50,
        ?int $userId = null,
        ?string $action = null
    ) {
        $query = $this->model->with([
            'user',
            'auditable',
        ]);

        if ($userId) {
            $query->where(
                'user_id',
                $userId
            );
        }

        if ($action) {
            $query->where(
                'action',
                $action
            );
        }

        return $query
            ->latest()
            ->paginate($perPage);
    }
}