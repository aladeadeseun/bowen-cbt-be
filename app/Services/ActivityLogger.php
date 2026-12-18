<?php

namespace App\Services;

use App\Enums\ActivityEventEnum;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Writes the staff activity log. Logging must never break the action being logged,
 * so failures here are reported to the application log and swallowed.
 */
class ActivityLogger
{
    /** Request keys whose values are never stored (matched case-insensitively, anywhere in the key). */
    private const SECRET_KEY_PATTERN = '/pass|psd|token|secret|otp|pin|credential/i';

    private const IGNORED_KEYS = ['_token', '_method'];

    private const MAX_STRING = 300;

    private const MAX_ITEMS = 50;

    private const MAX_PAYLOAD_BYTES = 16_000;

    /**
     * @param  array<string, mixed>  $attributes  any ActivityLog column to set or override
     */
    public function record(ActivityEventEnum $event, string $description, ?User $user, Request $request, array $attributes = []): void
    {
        try {
            ActivityLog::create([
                'user_id' => $user?->id,
                'user_name' => $user?->name,
                'user_type' => $user?->user_type,
                'event' => $event->value,
                'description' => Str::limit($description, 250),
                'succeeded' => true,
                'method' => $request->method(),
                'url' => $request->fullUrl(),
                'route' => $request->route()?->uri(),
                'ip_address' => $request->ip(),
                'user_agent' => Str::limit((string) $request->userAgent(), 500),
                'created_at' => now(),
                ...$attributes,
            ]);
        } catch (Throwable $e) {
            Log::warning('Activity log could not be written.', ['error' => $e->getMessage(), 'event' => $event->value]);
        }
    }

    /**
     * Request data safe to keep: secrets redacted, files described, long text and lists shortened.
     *
     * @return array<string, mixed>|null
     */
    public function sanitizePayload(Request $request): ?array
    {
        $data = $this->sanitize([...$request->except(self::IGNORED_KEYS), ...$request->allFiles()]);

        if ($data === []) {
            return null;
        }

        if (strlen((string) json_encode($data)) > self::MAX_PAYLOAD_BYTES) {
            return ['_note' => 'Request data too large to store.', 'fields' => array_keys($data)];
        }

        return $data;
    }

    /**
     * @param  array<mixed>  $data
     * @return array<mixed>
     */
    private function sanitize(array $data, int $depth = 0): array
    {
        $out = [];
        $count = 0;

        foreach ($data as $key => $value) {
            if (++$count > self::MAX_ITEMS) {
                $out['_truncated'] = (count($data) - self::MAX_ITEMS).' more item(s) not stored';
                break;
            }

            if (is_string($key) && preg_match(self::SECRET_KEY_PATTERN, $key)) {
                $out[$key] = '[REDACTED]';
            } elseif ($value instanceof UploadedFile) {
                $out[$key] = sprintf('[file: %s, %s KB]', $value->getClientOriginalName(), round(($value->getSize() ?: 0) / 1024));
            } elseif (is_array($value)) {
                $out[$key] = $depth >= 4 ? '[nested data]' : $this->sanitize($value, $depth + 1);
            } elseif (is_string($value)) {
                $out[$key] = Str::limit($value, self::MAX_STRING);
            } else {
                $out[$key] = $value;
            }
        }

        return $out;
    }
}
