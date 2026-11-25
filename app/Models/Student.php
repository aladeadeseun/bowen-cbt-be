<?php

namespace App\Models;

use App\Enums\StudentEnrollmentEnum;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use PHPOpenSourceSaver\JWTAuth\Contracts\JWTSubject;

#[Hidden(['password'])]
class Student extends Authenticatable implements JWTSubject
{
    use HasFactory, Notifiable, SoftDeletes;

    public function getJWTIdentifier(): mixed
    {
        return $this->getKey();
    }

    public function getJWTCustomClaims(): array
    {
        return ['user_type' => 'student'];
    }

    protected $fillable = [
        'matric_number',
        'department_id',
        'first_name',
        'middle_name',
        'last_name',
        'date_of_birth',
        'gender',
        'phone',
        'email',
        'address',
        'photo',
        'password',
    ];

    protected $casts = ['date_of_birth' => 'date'];

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(StudentEnrollment::class);
    }

    public function latestEnrollment(): HasOne
    {
        // Ensures you get the latest enrollment but should not be cancelled
        return $this->hasOne(StudentEnrollment::class)
            ->where('status', '!=', StudentEnrollmentEnum::CANCELLED->value)
            ->latest();
    }

    public function activeEnrollment(): HasOne
    {
        // Ensures you get the latest active record if duplicates exist
        return $this->hasOne(StudentEnrollment::class)
            ->where('status', 'active')
            ->latest();
    }

    public function examCredentials(): HasMany
    {
        return $this->hasMany(ExamCredential::class);
    }

    public function examAttempts(): HasMany
    {
        return $this->hasMany(ExamAttempt::class);
    }

    public function accessLogs(): HasMany
    {
        return $this->hasMany(ExamAccessLog::class);
    }
}
