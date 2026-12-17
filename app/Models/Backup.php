<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Backup extends Model
{
    use HasUuids;

    public const TYPE_MANUAL = 'manual';

    public const TYPE_SCHEDULED = 'scheduled';

    public const TYPE_PRE_RESTORE = 'pre_restore';

    public const TYPE_UPLOADED = 'uploaded';

    public const TYPE_RESTORE = 'restore';

    public const STATUS_RUNNING = 'running';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_FAILED = 'failed';

    protected $fillable = [
        'type', 'status', 'file_name', 'file_path', 'size_bytes', 'checksum', 'summary',
        'source_backup_id', 'error', 'created_by', 'created_by_name', 'started_at', 'completed_at',
    ];

    protected $hidden = ['file_path'];

    protected $casts = [
        'summary' => 'array',
        'size_bytes' => 'integer',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    /** A backup file that can be downloaded or restored. */
    public function isRestorable(): bool
    {
        return $this->type !== self::TYPE_RESTORE && $this->status === self::STATUS_COMPLETED && $this->file_path !== null;
    }
}
