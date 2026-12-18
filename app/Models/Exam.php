<?php

namespace App\Models;

use App\Enums\StudentEnrollmentEnum;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Exam extends Model
{
    protected $fillable = [
        'academic_session_id',
        'course_id',
        'semester_id',
        'instructions',
        'duration_minutes',
        'total_marks',
        'starts_at',
        'ends_at',
        'status',
        'randomize_questions',
        'randomize_options',
        'show_result_to_students',
        'has_credentials',
        'exam_type_id',
    ];

    protected $casts = [
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'total_marks' => 'integer',
        'randomize_questions' => 'boolean',
        'randomize_options' => 'boolean',
        'show_result_to_students' => 'boolean',
        'is_active' => 'boolean',
        'has_credentials' => 'boolean',
    ];

    public function academicSession(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class);
    }

    /** Level comes from the course. */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /**
     * The semester the exam is sat in. For a regular semester it is the course's own semester;
     * in a resit period (ERP) the course may belong to any semester.
     */
    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    /**
     * Enrollments eligible for this exam: added to the exam and active in the exam's session.
     */
    public function eligibleEnrollments(): Builder
    {
        return StudentEnrollment::query()
            ->where('academic_session_id', $this->academic_session_id)
            ->where('status', StudentEnrollmentEnum::ACTIVE->value)
            ->whereIn('student_id', ExamStudent::select('student_id')->where('exam_id', $this->id));
    }

    public function questions(): BelongsToMany
    {
        return $this->belongsToMany(
            Question::class,
            'exam_questions',
            'exam_id',
            'question_id',
            'id',
            'id'
        )->orderByPivot('created_at', 'desc'); // Qualified table name
    }

    public function examQuestions(): BelongsToMany
    {
        return $this->belongsToMany(
            Question::class,
            'exam_questions',
            'exam_id',
            'question_id',
            'id',
            'id'
        );
    }

    public function students(): BelongsToMany
    {
        return $this->belongsToMany(
            Student::class,
            'exam_students',
            'exam_id',
            'student_id',
            'id',
            'id'
        )->withTimestamps();
    }

    public function credentials(): HasMany
    {
        return $this->hasMany(ExamCredential::class);
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(ExamAttempt::class);
    }

    public function ipRules(): HasMany
    {
        return $this->hasMany(ExamIpRule::class);
    }

    public function accessLogs(): HasMany
    {
        return $this->hasMany(ExamAccessLog::class);
    }

    public function examType(): BelongsTo
    {
        return $this->belongsTo(ExamType::class, 'exam_type_id', 'id');
    }
}
