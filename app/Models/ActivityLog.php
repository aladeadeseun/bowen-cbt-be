<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One audited staff/admin action. Append-only: there are no update or delete endpoints.
 */
class ActivityLog extends Model
{
    use MassPrunable;

    public const UPDATED_AT = null;

    protected $fillable = [
        'user_id', 'user_name', 'user_type', 'event', 'module', 'action', 'description', 'message',
        'succeeded', 'status_code', 'method', 'route', 'url', 'route_params', 'payload',
        'ip_address', 'user_agent', 'created_at',
    ];

    protected $casts = [
        'succeeded' => 'boolean',
        'status_code' => 'integer',
        'route_params' => 'array',
        'payload' => 'array',
        'created_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Rows older than the retention period are removed by `php artisan model:prune` (scheduled daily). */
    public function prunable(): Builder
    {
        return static::where('created_at', '<', now()->subDays((int) config('activity_log.retention_days', 365)));
    }
}
