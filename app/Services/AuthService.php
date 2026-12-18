<?php

namespace App\Services;

use App\Enums\ActivityEventEnum;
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
    public function __construct(private ActivityLogger $activity)
    {
        parent::__construct(ModuleEnum::NONE->value);
    }

    /** Failed sign-ins are logged with the login that was tried, so guessing at accounts is visible. */
    private function failLogin(Request $request, string $login, ?User $user, string $reason, string $message): never
    {
        $this->activity->record(ActivityEventEnum::LOGIN_FAILED, "Failed sign-in for {$login}: {$reason}", $user, $request, [
            'user_name' => $user?->name ?? $login,
            'succeeded' => false,
            'status_code' => 400,
            'message' => $message,
        ]);

        throw new AppException($message);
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

        if (! $user) {
            $this->failLogin($request, $login, null, 'no account with this login', 'The supplied credentials are invalid.');
        }

        if (! Hash::check($password, $user->password)) {
            $this->failLogin($request, $login, $user, 'wrong password', 'The supplied credentials are invalid.');
        }

        if (! $user->is_active) {
            $this->failLogin($request, $login, $user, 'account disabled', 'Account revoked, contact admin.');
        }

        $user->update(['last_login_ip' => $request->ip(), 'last_login_at' => Carbon::now()]);

        $token = Auth::guard('api')->login($user);

        $this->activity->record(ActivityEventEnum::LOGIN, 'Signed in', $user, $request);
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
        $user = $request->user();

        if ($user instanceof User && User::isAdminOrStaff($user->user_type)) {
            $this->activity->record(ActivityEventEnum::LOGOUT, 'Signed out', $user, $request);
        }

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

        $this->activity->record(ActivityEventEnum::PASSWORD_CHANGED, 'Changed own password', $user, $request);

        return null;
    }
}
