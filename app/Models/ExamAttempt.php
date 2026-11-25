<?php

namespace App\Models;

use App\Exception\AppException;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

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

    public static function isOngoing(CarbonInterface $start, CarbonInterface $end, bool $fromRepermit): bool
    {
        $now = now();

        // Check if current time falls strictly between start and end time
        if ($now->between($start, $end)) {
            return true;
        }

        throw new AppException(
            $fromRepermit
            ? 'This exam is no more available at this time, cannot repermit student.'
            : 'This exam is no more available at this time.'
        );
    }

    public static function timeRemaining(string|Carbon $startedAt, int|string $durationMinutes)
    {
        if (is_string($startedAt)) {
            $startedAt = Carbon::parse($startedAt);
        }

        // Calculate when the exam is supposed to end
        $expiresAt = $startedAt->copy()->addSeconds($durationMinutes);

        // Get the remaining seconds from right now
        return intval(now()->diffInSeconds($expiresAt, false));
    }
}
