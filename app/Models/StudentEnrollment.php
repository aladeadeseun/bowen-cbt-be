<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StudentEnrollment extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_id',
        'academic_session_id',
        'level_id',
        'enrolled_at',
        'status',
        'promoted_from_enrollment_id',
    ];

    protected $casts = [
        'enrolled_at' => 'date',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function academicSession(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class);
    }

    public function level(): BelongsTo
    {
        return $this->belongsTo(Level::class);
    }

    public function studentCourses(): HasMany
    {
        return $this->hasMany(StudentCourse::class);
    }

    public function courses(): BelongsToMany
    {
        return $this->belongsToMany(Course::class, 'student_courses')
            ->using(StudentCourse::class)
            ->withPivot('id')
            ->withTimestamps();
    }

    public function promotedFrom(): BelongsTo
    {
        return $this->belongsTo(
            self::class,
            'promoted_from_enrollment_id'
        );
    }

    public function promotedTo(): HasMany
    {
        return $this->hasMany(
            self::class,
            'promoted_from_enrollment_id'
        );
    }
}
