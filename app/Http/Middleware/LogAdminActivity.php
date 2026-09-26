<?php

namespace App\Http\Middleware;

use App\Models\AdminActivityLog;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;

class LogAdminActivity
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        $user = $request->user();
        $method = $request->method();
        // Only log authenticated admins
        if ($user && User::isStaff($user->user_type) && strtoupper($method) !== "GET" && !User::isAdmin($user->user_type)) {

            // Prevent logging sensitive fields
            $payload = $request->except([
                'password',
                'password_confirmation',
                '_token',
            ]);

            // Prepare log data
            $logData = [
                'admin_id'   => $user->id,
                'method'     => $request->method(),
                'url'        => $request->fullUrl(),
                'route_name' => optional($request->route())->getName(),
                'payload'    => is_array($payload) ? json_encode($payload) : null,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
                'updated_at' => now(),
                "action"=>json_encode($request->attributes->get("action"))
            ];

            // Run AFTER response is sent (no delay to user)
            dispatch(function () use ($logData) {
                AdminActivityLog::create($logData);
            })->afterResponse();
        }
        return $response;
    }
}
