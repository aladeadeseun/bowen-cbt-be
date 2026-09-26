<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class HasChangePasswordAndAccountActive
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        //get user
        $user = Auth::user();

        if(!$user->is_active){
            return response()->json([
                "message"=>"Your account is no longer active.", "success"=>false
            ], 400);
        }

        //if the staff is yet to change his or password, don't allow user to continue
        if(!$user->change_psd){
            return response()->json([
                "message"=>"You need to change your password first.", "success"=>false
            ], 400);
        }

        //add permission to request
        return $next($request);
    }//end method handle
}