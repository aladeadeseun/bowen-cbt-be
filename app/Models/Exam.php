<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Exam extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'academic_session_id',
        'class_id',
        'subject_id',
        'title',
        'instructions',
        'duration_minutes',
        'total_marks',
        'starts_at',
        'ends_at',
        'status',
        'randomize_questions',
        'randomize_options',
        'show_result_to_students',
        'is_active',
    ];

    protected $casts = [
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'total_marks' => 'decimal:2',
        'randomize_questions' => 'boolean',
        'randomize_options' => 'boolean',
        'show_result_to_students' => 'boolean',
        'is_active' => 'boolean',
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
        return $this->belongsToMany(
            Question::class,
            'exam_questions'
        )->withPivot([
            'sort_order',
            'mark',
        ])->withTimestamps();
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
}