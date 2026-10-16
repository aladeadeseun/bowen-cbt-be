<?php

namespace App\Services;

use App\Exception\AppException;
use App\Models\ExamAttempt;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Carbon;
use RuntimeException;

class CbtCacheSessionService // You can rename the class to CbtCacheSessionService if desired
{
    private function key(int|string $attemptId): string
    {
        return "cbt:attempt:{$attemptId}";
    }

    public function start(
        ExamAttempt $attempt,
        array $questionIds,
        int $durationMinutes
    ): void {
        $key = $this->key($attempt->id);

        // Do not overwrite an existing attempt session accidentally.
        if (Cache::has($key)) {
            return;
        }

        $expiresAt = Carbon::parse($attempt->started_at)
            ->addMinutes($durationMinutes + intval(env('REDIS_SESSION_GRACE_PERIOD', 5)));

        $ttl = max(1, now()->diffInSeconds($expiresAt, false));

        // Initialize every question answer as null (unanswered)
        $answers = [];
        foreach ($questionIds as $questionId) {
            $answers[$questionId] = null;
        }

        $session = [
            'attempt_id'   => (int) $attempt->id,
            'student_id'   => (int) $attempt->student_id,
            'exam_id'      => (int) $attempt->exam_id,
            'status'       => 'in_progress',
            'question_ids' => array_values($questionIds),
            'answers'      => $answers,
            'started_at'   => Carbon::parse($attempt->started_at)->toIso8601String(),
            'expires_at'   => $expiresAt->toIso8601String(),
        ];

        // Store the entire session array in the cache with the calculated TTL
        Cache::put($key, $session, $ttl);
    }

    /**
     * 3. Save the selected option in Cache
     */
    public function saveAnswer(
        int $attemptId,
        int $questionId,
        ?string $optionId
    ): void {
        $key = $this->key($attemptId);

        if (! Cache::has($key)) {
            throw new AppException(
                'The exam session has expired or is unavailable.'
            );
        }

        $session = Cache::get($key);

        if ($session['status'] !== 'in_progress') {
            throw new AppException('This exam is no longer in progress.');
        }

        if (! in_array($questionId, $session['question_ids'])) {
            throw new AppException(
                'This question does not belong to the exam attempt.'
            );
        }

        // Update the specific answer in the session array
        $session['answers'][$questionId] = $optionId;

        // Calculate remaining TTL to preserve the original expiration timer
        $expiresAt = Carbon::parse($session['expires_at']);
        $ttl = max(1, now()->diffInSeconds($expiresAt, false));

        // Save back to cache
        Cache::put($key, $session, $ttl);
    }

    /**
     * 4. Fetch answers when the student reloads the page
     */
    public function getSession(int $attemptId): array
    {
        $key = $this->key($attemptId);

        if (! Cache::has($key)) {
            throw new AppException(
                'The exam session is unavailable.'
            );
        }

        $session = Cache::get($key);

        return [
            'attempt_id'   => (int) $session['attempt_id'],
            'exam_id'      => (int) $session['exam_id'],
            'status'       => $session['status'],
            'question_ids' => $session['question_ids'],
            'answers'      => $session['answers'],
            'started_at'   => $session['started_at'],
            'expires_at'   => $session['expires_at'],
        ];
    }

    /**
     * 5. Retrieve the answers for marking
     */
    public function getAnswersForMarking(
        ExamAttempt $attempt
    ): array {
        $key = $this->key($attempt->id);

        if (! Cache::has($key)) {
            throw new RuntimeException(
                'The exam session is unavailable.'
            );
        }

        $session = Cache::get($key);

        $answers = [];
        foreach ($session['answers'] as $questionId => $value) {
            $answers[$questionId] = $value === null ? null : (int) $value;
        }

        return $answers;
    }

    /**
     * 6. Delete the cache session after successful submission
     */
    public function clearSession(ExamAttempt $attempt): void
    {
        Cache::forget($this->key($attempt->id));
    }
}