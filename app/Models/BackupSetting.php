<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class BackupSetting extends Model
{
    protected $fillable = ['enabled', 'frequency', 'time', 'day_of_week', 'keep_last', 'schedule_from', 'last_run_at'];

    protected $casts = [
        'enabled' => 'boolean',
        'day_of_week' => 'integer',
        'keep_last' => 'integer',
        'schedule_from' => 'datetime',
        'last_run_at' => 'datetime',
    ];

    public static function current(): self
    {
        $settings = static::query()->firstOrCreate([], ['schedule_from' => now()]);

        // a new row only holds what was set; reload to get the column defaults
        return $settings->wasRecentlyCreated ? $settings->fresh() : $settings;
    }

    /** The latest scheduled time at or before $now. */
    public function latestSlot(CarbonInterface $now): Carbon
    {
        [$hour, $minute] = array_map('intval', explode(':', $this->time));
        $slot = Carbon::instance($now)->setTime($hour, $minute);

        if ($this->frequency === 'weekly') {
            $slot = $slot->subDays(($slot->dayOfWeek - $this->day_of_week + 7) % 7);
        }

        if ($slot->greaterThan($now)) {
            $slot = $slot->subDays($this->frequency === 'weekly' ? 7 : 1);
        }

        return $slot;
    }

    public function nextSlot(CarbonInterface $now): Carbon
    {
        return $this->latestSlot($now)->addDays($this->frequency === 'weekly' ? 7 : 1);
    }

    /** Due when a scheduled time has passed since the last run (or since the schedule was saved). */
    public function isDue(CarbonInterface $now): bool
    {
        if (! $this->enabled) {
            return false;
        }

        $since = max($this->last_run_at?->getTimestamp() ?? 0, $this->schedule_from?->getTimestamp() ?? 0);

        return $this->latestSlot($now)->getTimestamp() > $since;
    }
}
