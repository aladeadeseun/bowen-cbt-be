<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExamStudent extends Model
{
    use HasUuids;

    function exam(): BelongsTo{
        return $this->belongsTo(Exam::class, "exam_id", "id");
    }

    function student(): BelongsTo{
        return $this->belongsTo(Student::class, "student_id", "id");
    }
}
