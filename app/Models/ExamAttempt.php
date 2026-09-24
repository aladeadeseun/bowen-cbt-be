<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExamAttempt extends Model
{
    protected $fillable = [
        'exam_id',
        'student_id',
        'exam_credential_id',
        'attempt_number',
        'started_at',
        'submitted_at',
        'last_activity_at',
        'time_remaining_seconds',
        'status',
        'score',
        'percentage',
        'result_released',
        'started_ip',
        'submitted_ip',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'submitted_at' => 'datetime',
        'last_activity_at' => 'datetime',
        'score' => 'decimal:2',
        'percentage' => 'decimal:2',
        'result_released' => 'boolean',
    ];

    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function credential(): BelongsTo
    {
        return $this->belongsTo(
            ExamCredential::class,
            'exam_credential_id'
        );
    }

    public function answers(): HasMany
    {
        return $this->hasMany(ExamAnswer::class);
    }
}