<?php

namespace App\Models;

use App\Enums\SemesterTypeEnum;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Semester extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = ['name', 'sequence', 'type'];

    protected $casts = [
        'type' => SemesterTypeEnum::class,
    ];

    public function isResit(): bool
    {
        return $this->type === SemesterTypeEnum::RESIT;
    }

    public function courses(): HasMany
    {
        return $this->hasMany(Course::class);
    }

    /** Exams sat in this semester (not the same as exams for its courses: see Exam::semester). */
    public function exams(): HasMany
    {
        return $this->hasMany(Exam::class);
    }
}
