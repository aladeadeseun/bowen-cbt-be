<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExamAccessLog extends Model
{
    function student() :BelongsTo{
        return $this->belongsTo(Student::class, "student_id", "id");
    }

    function exam() :BelongsTo{
        return $this->belongsTo(Exam::class, "exam_id", "id");
    }

    static function getEventList(): array{
        return [
            'login_attempt',
            'login_success',
            'login_failed',
            'ip_rejected',
            'exam_started',
            'exam_resumed',
            'exam_submitted',
            'exam_expired',
            'logout',
            're_permission',
        ];
    }
}
