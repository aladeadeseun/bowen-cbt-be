<?php

namespace App\Models;

use App\Enums\StudentEnrollmentEnum;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class Student extends Model  implements HasMedia
{
    use SoftDeletes;
    use InteractsWithMedia;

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

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('photo')
            ->singleFile();
    }
}