<?php

namespace App\Services;

use App\Enums\ActivityEventEnum;
use App\Enums\ModuleEnum;
use App\Enums\Permissions\AuditEnum;
use App\Models\ActivityLog;
use App\Utility\Helper;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Read-only access to the staff activity log. */
class ActivityLogService extends BaseService
{
    public function __construct(protected ActivityLog $log)
    {
        parent::__construct(...Helper::getPermissionArg(ModuleEnum::AUDIT));

        $this->model = $log;
    }

    /**
     * Newest first. Filters: user_id, module, event, outcome (succeeded|failed), date_from, date_to,
     * search (description, message, name or IP).
     */
    public function paginateLogs(Request $request): LengthAwarePaginator
    {
        $this->checkPermission(AuditEnum::VIEW_AUDIT_LOG->value);

        $filters = $request->validate([
            'user_id' => ['nullable', 'integer'],
            'module' => ['nullable', 'string', 'max:60'],
            'event' => ['nullable', Rule::in(ActivityEventEnum::values())],
            'outcome' => ['nullable', Rule::in(['succeeded', 'failed'])],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        return $this->model->newQuery()
            ->when($filters['user_id'] ?? null, fn ($q, $id) => $q->where('user_id', $id))
            ->when($filters['module'] ?? null, fn ($q, $module) => $q->where('module', $module))
            ->when($filters['event'] ?? null, fn ($q, $event) => $q->where('event', $event))
            ->when($filters['outcome'] ?? null, fn ($q, $outcome) => $q->where('succeeded', $outcome === 'succeeded'))
            ->when($filters['date_from'] ?? null, fn ($q, $from) => $q->where('created_at', '>=', $from.' 00:00:00'))
            ->when($filters['date_to'] ?? null, fn ($q, $to) => $q->where('created_at', '<=', $to.' 23:59:59'))
            ->when($filters['search'] ?? null, function ($q, $term) {
                $like = '%'.$term.'%';
                $q->where(fn ($w) => $w->where('description', 'like', $like)
                    ->orWhere('message', 'like', $like)
                    ->orWhere('user_name', 'like', $like)
                    ->orWhere('ip_address', 'like', $like));
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($this->getPerPage($request));
    }

    /**
     * Values for the filter dropdowns: people and modules that appear in the log, and event types.
     *
     * @return array{users: array<int, array{id: int, name: string}>, modules: array<int, string>, events: array<int, array{value: string, label: string}>}
     */
    public function filterOptions(): array
    {
        $this->checkPermission(AuditEnum::VIEW_AUDIT_LOG->value);

        return [
            'users' => $this->model->newQuery()
                ->whereNotNull('user_id')
                ->select('user_id as id', 'user_name as name')
                ->distinct()
                ->orderBy('user_name')
                ->get()
                ->unique('id')
                ->values()
                ->all(),
            'modules' => $this->model->newQuery()
                ->whereNotNull('module')->where('module', '<>', '')
                ->distinct()->orderBy('module')->pluck('module')->all(),
            'events' => array_map(
                fn (ActivityEventEnum $e) => ['value' => $e->value, 'label' => $e->label()],
                ActivityEventEnum::cases()
            ),
        ];
    }
}
