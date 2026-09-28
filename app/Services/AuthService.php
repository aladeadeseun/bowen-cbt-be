<?php

namespace App\Services;

use App\Enums\AppStatusEnum;
use App\Enums\ModuleEnum;
use App\Enums\UserType;
use App\Exception\AppException;
use App\Models\StudentAdmission;
use App\Models\User;
use App\Utility\Helper;
use App\Utility\UserAuthorization;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class AuthService extends BaseService{
    public function __construct()
    {
        parent::__construct(ModuleEnum::NONE->value);
    }

    private function getAuthPermission(User $user){
        $isStaff = User::isAdminOrStaff($user->user_type);

        return (
            $isStaff 
            ? UserAuthorization::getUserPermission(
                UserAuthorization::getCurrentUserPermission($user->id, $isStaff),
                $user->user_type
            ) 
            : []
        );
    }

    function currentUser(){
        $user = Auth::user();

        return [
            "user"      => $user,
            "authPerms" => $this->getAuthPermission($user)
        ];
    }

    public function login(Request $request): array
    {
        ///extract();
        $password = $request->input("password");
        $email = $request->input('email');

        $device = "cbt-app";

        if(!$password || !$email) throw new AppException("The supplied credentials are invalid.");

        $user = User::where('email', $email)->first();

        if (!$user || !Hash::check($password, $user->password)) {
            throw new AppException('The supplied credentials are invalid.');
        }

        if(!$user->is_active){
            throw new AppException('Account revoked, contact admin.');
        }

        // 1. Define when it expires (e.g., 1 day from now)
        $expiresAt = now()->addDays(1);

        //dd($user);
        //$isStaff = User::isAdminOrStaff($user->user_type);
        return [
            'user' => $user, 
            // 2. Generate the token with the expiration
            'token' => $user->createToken($device, ["*"], $expiresAt)->plainTextToken,
            // Return as a Unix timestamp (seconds)
            //'expires_at_timestamp' => $expiresAt->timestamp, 
            // Or in milliseconds if your frontend countdown timer needs it:
            'expiresAtMs' => $expiresAt->timestamp,
            "authPerms" => $this->getAuthPermission($user)
        ];
    }

    public function logout(Request $request): void
    {
        $request->user()?->currentAccessToken()?->delete();
    }

    private function abilities(string $role): array
    {
        return match ($role) {
            'admin' => ['*'], 
            'manager' => ['catalog:*', 'inventory:*', 'sales:*', 'purchases:*', 'reports:*'], 
            'storekeeper' => ['inventory:*', 'purchases:*'], 
            default => ['sales:*']
        };
    }

    function changePassword(Request $request){
        
        $validated = $request->validate(
            [
                "newPsd"=>"bail|required|string|min:6|max:50",
                "oldPsd"=>"bail|required|string|min:6|max:50"
            ],
            [],
            ["newPsd"=>"new password", "oldPsd"=>"old password"]
        );

        if(strtolower($validated['oldPsd']) === strtolower($validated['newPsd'])){
            throw new AppException("Old and new password cannot be the same");
        }

        $user = Auth::user();

        if(!Hash::check($validated['oldPsd'], $user->password)){
            
            throw ValidationException::withMessages(
                ["oldPsd"=>["Old password does not match."]]
            );
            // throw ValidationException::withMessages([
            //     'email' => ['This account has been suspended.'],
            //     'code'  => ['Invalid security verification code.'],
            // ]);
        }

        /** @disregard P1005 */
        $user->update(["password" => Hash::make($validated['newPsd']), 'change_psd' => true]);

        return null;
    }
}