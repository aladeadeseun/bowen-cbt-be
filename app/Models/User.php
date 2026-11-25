<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;

use App\Enums\UserType;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use PHPOpenSourceSaver\JWTAuth\Contracts\JWTSubject;

#[Hidden(['password'])]
class User extends Authenticatable implements JWTSubject
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public function getJWTIdentifier(): mixed
    {
        return $this->getKey();
    }

    public function getJWTCustomClaims(): array
    {
        return ['user_type' => $this->user_type];
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
    }

    protected $fillable = ['name', 'email', 'password', 'user_type', 'phone'];

    public function lecturerAssignments(): HasMany
    {
        return $this->hasMany(LecturerCourseAssignment::class, 'lecturer_id');
    }

    public function questions(): HasMany
    {
        return $this->hasMany(Question::class, 'creator_id');
    }

    public static function isAdmin(string $userType): bool
    {
        return UserType::ADMIN->value === $userType;
    }

    public static function isStaff(string $userType): bool
    {
        return UserType::STAFF->value === $userType;
    }

    public static function isAdminOrStaff(string $userType)
    {
        return self::isAdmin($userType) || self::isStaff($userType);
    }
}
