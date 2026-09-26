<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Utility\UserAuthorization;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AddPermissionToRequest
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

        //if the staff is yet to change his or password, don't allow user to continue
        if(!$user->change_psd){
            return response()->json(["message"=>"You need to change your password first.", "success"=>false], 400);
        }

        if(!$user->email_verified){
            return response()->json(
                ["message"=>"You need to verify your email before you can perform any action.", "success"=>false],
                400
            );
        }     
        
        //add permission to request
        $request->attributes->add(["perm"=>UserAuthorization::getCurrentUserPermission($user->id, User::isStaff($user->user_type))]);
        return $next($request);
    }//end method handle
}