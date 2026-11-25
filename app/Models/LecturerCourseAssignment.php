<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LecturerCourseAssignment extends Model
{
    protected $fillable = [
        'lecturer_id', 'course_id', 'can_create_questions', 'can_edit_questions',
    ];

    protected $casts = [
        'can_create_questions' => 'boolean',
        'can_edit_questions' => 'boolean',
    ];

    public function lecturer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'lecturer_id');
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }
}
