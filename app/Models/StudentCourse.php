<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;

// Custom pivot so attach()/sync() through Course::enrollments() still generates the UUID id.
class StudentCourse extends Pivot
{
    use HasUuids;

    protected $table = 'student_courses';

    public $incrementing = false;

    protected $fillable = ['student_enrollment_id', 'course_id'];

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(StudentEnrollment::class, 'student_enrollment_id');
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }
}
