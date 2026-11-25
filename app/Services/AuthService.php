<?php

namespace App\Services;

use App\Enums\ModuleEnum;
use App\Enums\Permissions\QuestionEnum;
use App\Exception\AppException;
use App\Models\LecturerCourseAssignment;
use App\Models\User;
use App\Utility\UserAuthorization;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthService extends BaseService
{
    public function __construct()
    {
        parent::__construct(ModuleEnum::NONE->value);
    }

    private function getAuthPermission(User $user)
    {
        $isStaff = User::isAdminOrStaff($user->user_type);

        // Lecturers assigned to at least one course get question permissions
        $hasCourseAssignment = LecturerCourseAssignment::where('lecturer_id', $user->id)->exists();

        $permission = UserAuthorization::getCurrentUserPermission($user->id, $isStaff);

        if ($hasCourseAssignment && ! isset($permission[ModuleEnum::QUESTION->value])) {
            $permission[ModuleEnum::QUESTION->value] = [];
            $permission[ModuleEnum::QUESTION->value][] = QuestionEnum::VIEW_QUESTION->value;
            $permission[ModuleEnum::QUESTION->value][] = QuestionEnum::EDIT_QUESTION->value;
            $permission[ModuleEnum::QUESTION->value][] = QuestionEnum::CREATE_QUESTION->value;
        }

        return
            $isStaff
            ? UserAuthorization::getUserPermission(
                $permission,
                $user->user_type
            )
            : [];
    }

    public function currentUser()
    {
        $user = Auth::user();

        return [
            'user' => $user,
            'authPerms' => $this->getAuthPermission($user),
        ];
    }

    public function login(Request $request): array
    {
        // /extract();
        $password = $request->input('password');

        // Staff/admin can log in with either phone number or email address.
        // `login` is preferred; `phone` is still accepted for the existing FE.
        $login = trim((string) ($request->input('login') ?? $request->input('phone') ?? $request->input('email')));

        if (! $password || ! $login) {
            throw new AppException('The supplied credentials are invalid.');
        }

        $user = User::where(
            filter_var($login, FILTER_VALIDATE_EMAIL) ? 'email' : 'phone',
            $login
        )->first();

        if (! $user || ! Hash::check($password, $user->password)) {
            throw new AppException('The supplied credentials are invalid.');
        }

        if (! $user->is_active) {
            throw new AppException('Account revoked, contact admin.');
        }

        $user->update(['last_login_ip' => $request->ip(), 'last_login_at' => Carbon::now()]);

        $token = Auth::guard('api')->login($user);
        $expiresAt = now()->addMinutes(Auth::guard('api')->factory()->getTTL());

        // dd($user);
        // $isStaff = User::isAdminOrStaff($user->user_type);
        return [
            'user' => $user,
            // 2. Generate the token with the expiration
            'token' => $token,
            // Return as a Unix timestamp (seconds)
            // 'expires_at_timestamp' => $expiresAt->timestamp,
            // Or in milliseconds if your frontend countdown timer needs it:
            'expiresAtMs' => $expiresAt->timestamp,
            'authPerms' => $this->getAuthPermission($user),
        ];
    }

    public function logout(Request $request): void
    {
        Auth::guard('api')->logout();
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

    public function changePassword(Request $request)
    {

        $validated = $request->validate(
            [
                'newPsd' => 'bail|required|string|min:6|max:50',
                'oldPsd' => 'bail|required|string|min:6|max:50',
            ],
            [],
            ['newPsd' => 'new password', 'oldPsd' => 'old password']
        );

        if (strtolower($validated['oldPsd']) === strtolower($validated['newPsd'])) {
            throw new AppException('Old and new password cannot be the same');
        }

        $user = Auth::user();

        if (! Hash::check($validated['oldPsd'], $user->password)) {

            throw ValidationException::withMessages(
                ['oldPsd' => ['Old password does not match.']]
            );
            // throw ValidationException::withMessages([
            //     'email' => ['This account has been suspended.'],
            //     'code'  => ['Invalid security verification code.'],
            // ]);
        }

        $user->password = Hash::make($validated['newPsd']);
        $user->change_psd = true;

        /** @disregard P1005 */
        // $user->update(["password" => , 'change_psd' => true]);
        $user->save();

        return null;
    }
}
