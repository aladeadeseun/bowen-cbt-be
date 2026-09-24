<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class JwtCookieParser
{
    public function handle(Request $request, Closure $next)
    {
        // 1. Check Authorization header first
        $token = $request->bearerToken();
        $cookieName = config('miscellaneous.cookie_name');

        // 2. If not found and development, check from querystring for dev or cookie name fpr prod
        if(!$token){
            // 3. If no token in header, get querystring
            if(env("APP_ENV") === "development")
                $token = $request->input('token');

            // 4. If no token in header, get from cookie
            else if($request->hasCookie($cookieName)){
                $token = $request->cookie($cookieName);
            }
        }
        
        //4. If token exist add it to authorization
        if($token){
            $request->headers->set('Authorization', "Bearer $token");
        }
        return $next($request);
    }
}
