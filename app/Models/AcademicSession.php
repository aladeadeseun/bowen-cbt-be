<?php

namespace App\Models;

use App\Exception\AppException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;

class AcademicSession extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'starts_at',
        'ends_at',
        'is_current',
    ];

    protected $casts = [
        'starts_at' => 'date',
        'ends_at' => 'date',
        'is_current' => 'boolean',
    ];

    public function enrollments(): HasMany
    {
        return $this->hasMany(StudentEnrollment::class);
    }

    public function exams(): HasMany
    {
        return $this->hasMany(Exam::class);
    }

    public function teacherAssignments(): HasMany
    {
        return $this->hasMany(TeacherSubjectAssignment::class);
    }

    // Scope to get the current active session
    public function scopeCurrent(mixed $query)
    {
        return $query->where('is_current', true)->limit(1);
    }

    static function getCurrentAcademicSession(bool $throwError=true){
        // 1. Automatically fetch the current active academic session
        $currentAcademicSession = static::select()->current()->first(); 

        if(!$currentAcademicSession) {
            if($throwError) throw new AppException("Current academic session expired or not yet set.");
            return null;
        }

        $startDate = Carbon::parse($currentAcademicSession->starts_at)->startOfDay();
        $endDate = Carbon::parse($currentAcademicSession->ends_at)->endOfDay();

        //ensure current session as not expired
        if (!Carbon::now()->between($startDate, $endDate)) {
            if($throwError) throw new AppException("Current academic session expired or not yet set.");
            return null;
        }

        return $currentAcademicSession;
    }
}