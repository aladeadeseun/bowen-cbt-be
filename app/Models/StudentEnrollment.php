<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StudentEnrollment extends Model
{
    protected $fillable = [
        'student_id',
        'academic_session_id',
        'class_id',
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

    public function class(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function subjects(): HasMany
    {
        return $this->hasMany(StudentSubject::class);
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