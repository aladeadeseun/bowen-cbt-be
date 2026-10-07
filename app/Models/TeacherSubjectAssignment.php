<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TeacherSubjectAssignment extends Model
{
    protected $fillable = [
        'teacher_id', 'class_id', 'subject_id'
    ];
    //
    function teacher(): BelongsTo{
        return $this->belongsTo(User::class, "teacher_id", "id");
    }

    function class(): BelongsTo{
        return $this->belongsTo(SchoolClass::class, "class_id", "id");
    }

    function subject(): BelongsTo{
        return $this->belongsTo(Subject::class, "subject_id", "id");
    }
}
