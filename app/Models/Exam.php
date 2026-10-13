<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Exam extends Model
{
    protected $fillable = [
        'academic_session_id',
        'class_id',
        'subject_id',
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
        'has_credentials' => 'boolean'
    ];

    public function academicSession(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class);
    }

    public function class(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function questions(): BelongsToMany
    {
        // return $this->belongsToMany(
        //     Question::class,
        //     'exam_questions',
        //     'exam_id',
        //     'question_id',
        //     'id',
        //     'id'
        // )->where('questions.is_active', true); // Qualified table name

        return $this->belongsToMany(
            Question::class,
            'exam_questions',
            'exam_id',
            'question_id',
            'id',
            'id'
        )->orderByPivot('created_at', 'desc'); // Qualified table name
    }

    public function students(): BelongsToMany
    {
        return $this->belongsToMany(
            Student::class,
            'exam_students',
            "exam_id",
            "student_id",
            "id",
            "id"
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

    public function examType(): BelongsTo{
        return $this->belongsTo(ExamType::class, "exam_type_id", "id");
    }
}