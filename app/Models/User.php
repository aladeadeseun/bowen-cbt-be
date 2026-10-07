<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;

use App\Enums\UserType;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    protected $fillable = ['name', 'email', 'password', 'user_type', 'phone'];

    public function teacherAssignments(): HasMany
    {
        return $this->hasMany(
            TeacherSubjectAssignment::class,
            "teacher_id"
        );
    }

    public function questions(): HasMany
    {
        return $this->hasMany(Question::class);
    }

    public static function isAdmin(string $userType): bool{
        return UserType::ADMIN->value === $userType;
    }

    static function isStaff(string $userType): bool{
        return UserType::STAFF->value === $userType;
    }

    public static function isAdminOrStaff(string $userType){
        return self::isAdmin($userType) || self::isStaff($userType);
    }
}
