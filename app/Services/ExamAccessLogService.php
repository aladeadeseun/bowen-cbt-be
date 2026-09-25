<?php

namespace App\Services;

use App\Models\ExamAccessLog;

class ExamAccessLogService extends BaseService
{
    public function __construct(
        protected ExamAccessLog $log
    ) {
        $this->model = $log;

        $this->defaultRelations = [
            'exam',
            'student',
        ];
    }

    public function log(
        array $data
    ): ExamAccessLog {
        return $this->model->create($data);
    }

    public function paginateLogs(
        int $perPage = 50,
        ?int $examId = null,
        ?int $studentId = null,
        ?string $event = null
    ) {
        $query = $this->model->with(
            $this->defaultRelations
        );

        if ($examId) {
            $query->where(
                'exam_id',
                $examId
            );
        }

        if ($studentId) {
            $query->where(
                'student_id',
                $studentId
            );
        }

        if ($event) {
            $query->where(
                'event',
                $event
            );
        }

        return $query
            ->latest()
            ->paginate($perPage);
    }
}