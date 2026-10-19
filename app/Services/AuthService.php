<?php

namespace App\Services;

use App\Enums\ModuleEnum;
use App\Enums\Permissions\QuestionEnum;
use App\Exception\AppException;
use App\Models\TeacherSubjectAssignment;
use App\Models\User;
use App\Utility\UserAuthorization;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthService extends BaseService{
    public function __construct()
    {
        parent::__construct(ModuleEnum::NONE->value);
    }

    private function getAuthPermission(User $user){
        $isStaff = User::isAdminOrStaff($user->user_type);

        //Check if atleast assign subject to user
        $teacherAssignment = TeacherSubjectAssignment::select()->where('teacher_id', $user->id)->limit(1)->first();

        $permission = UserAuthorization::getCurrentUserPermission($user->id, $isStaff);

        if($teacherAssignment && !isset($permission[ModuleEnum::QUESTION->value])){
            $permission[ModuleEnum::QUESTION->value] = [];
            $permission[ModuleEnum::QUESTION->value][] = QuestionEnum::VIEW_QUESTION->value;
            $permission[ModuleEnum::QUESTION->value][] = QuestionEnum::EDIT_QUESTION->value;
            $permission[ModuleEnum::QUESTION->value][] = QuestionEnum::CREATE_QUESTION->value;
        }

        return (
            $isStaff 
            ? UserAuthorization::getUserPermission(
                $permission,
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
        $phone = $request->input('phone');

        $device = "staff-token";

        if(!$password || !$phone) throw new AppException("The supplied credentials are invalid.");

        $user = User::where('phone', $phone)->first();

        if (!$user || !Hash::check($password, $user->password)) {
            throw new AppException('The supplied credentials are invalid.');
        }

        if(!$user->is_active){
            throw new AppException('Account revoked, contact admin.');
        }

        $user->update(["last_login_ip" => $request->ip(), "last_login_at" => Carbon::now()]);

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

        $user->password     = Hash::make($validated['newPsd']);
        $user->change_psd   = true;

        /** @disregard P1005 */
        //$user->update(["password" => , 'change_psd' => true]);
        $user->save();

        return null;
    }
}