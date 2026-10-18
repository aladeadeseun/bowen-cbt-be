<?php

namespace App\Models;

use App\Enums\StudentEnrollmentEnum;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\Attributes\Hidden;

#[Hidden(['password'])]
class Student extends Authenticatable
{
    use SoftDeletes, HasApiTokens, Notifiable;
    
    protected $fillable = [
        'student_number',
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

    protected $casts = [ 'date_of_birth' => 'date',];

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