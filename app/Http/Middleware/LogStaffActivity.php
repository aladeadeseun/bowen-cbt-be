<?php

namespace App\Http\Middleware;

use App\Enums\ActivityEventEnum;
use App\Models\User;
use App\Services\ActivityLogger;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Logs every change (POST, PUT, PATCH, DELETE) and every download made by staff and admins,
 * whether it succeeded or was refused. Runs after the response is sent, so it adds no delay.
 */
class LogStaffActivity
{
    public function __construct(private ActivityLogger $logger) {}

    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        $user = $request->user();

        if (! $user instanceof User || ! User::isAdminOrStaff($user->user_type)) {
            return;
        }

        $event = $this->event($request);

        if (! $event) {
            return;
        }

        $action = $request->attributes->get('action');
        $status = $response->getStatusCode();
        $message = $this->responseMessage($response);

        $this->logger->record($event, $this->describe($event, $request, $action), $user, $request, [
            'module' => $action['module'] ?? null,
            'action' => $action['perm'] ?? null,
            'message' => $message ? Str::limit($message, 250) : null,
            'succeeded' => $status < 400,
            'status_code' => $status,
            'route_params' => $request->route()?->parameters() ?: null,
            'payload' => $event === ActivityEventEnum::DOWNLOAD ? null : $this->logger->sanitizePayload($request),
        ]);
    }

    private function event(Request $request): ?ActivityEventEnum
    {
        return match ($request->method()) {
            'POST' => ActivityEventEnum::CREATE,
            'PUT', 'PATCH' => ActivityEventEnum::UPDATE,
            'DELETE' => ActivityEventEnum::DELETE,
            'GET' => Str::contains((string) $request->route()?->uri(), ['download', 'export'])
                ? ActivityEventEnum::DOWNLOAD
                : null,
            default => null,
        };
    }

    /**
     * "Create courses (Courses)" when the permission is known, otherwise a readable form of the route.
     *
     * @param  array{module?: string, perm?: string}|null  $action
     */
    private function describe(ActivityEventEnum $event, Request $request, ?array $action): string
    {
        if (! empty($action['perm'])) {
            $text = Str::ucfirst($action['perm']);

            return ! empty($action['module']) && $action['module'] !== 'None' ? "{$text} ({$action['module']})" : $text;
        }

        $route = (string) $request->route()?->uri();
        $readable = trim(preg_replace('/\{[^}]+\}/', '', str_replace(['api/', '-', '_', '/'], ['', ' ', ' ', ' '], $route)));

        return $event->label().': '.preg_replace('/\s+/', ' ', $readable);
    }

    private function responseMessage(Response $response): ?string
    {
        if (! str_contains((string) $response->headers->get('Content-Type'), 'json')) {
            return null;
        }

        $message = json_decode((string) $response->getContent(), true)['message'] ?? null;

        return is_string($message) && $message !== '' ? $message : null;
    }
}
