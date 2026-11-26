<?php

namespace App\Http\Middleware;

use Closure;
use Tymon\JWTAuth\Facades\JWTAuth;

class JwtCookieParser
{
    public function handle($request, Closure $next)
    {
        // 1. Check Authorization header first
        $token = $request->bearerToken();

        // 2. If not found and development, check from querystring
        if(!$token){
            $token = $request->input('token');
        }

        $cookieName = env('COOKIE_NAME','mercy_medical_cbt_app_token');
        // 3. If no token in header, get from cookie
        if (!$token && $request->hasCookie($cookieName)) {
            $token = $request->cookie($cookieName);   
        }

        //4. If token exist add it to authorization
        if($token){
            $request->headers->set('Authorization', "Bearer $token");
        }
        return $next($request);
    }
}
