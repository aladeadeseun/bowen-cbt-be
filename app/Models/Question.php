<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Question extends Model
{
    protected $fillable = [
        'course_id',
        'question',
        'topic',
        // 'type',
        // 'default_mark',
        'is_active',
        'date_filter',
        'creator_id',
        'hash',
    ];

    protected $casts = [
        // 'default_mark' => 'decimal:2',
        'is_active' => 'boolean',
        'question' => 'array',
    ];

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creator_id', 'id');
    }

    public function options(): HasMany
    {
        return $this->hasMany(QuestionOption::class);
    }

    public function shuffleOptions(): HasMany
    {
        return $this->hasMany(QuestionOption::class)->inRandomOrder();
    }

    public function exams(): BelongsToMany
    {
        return $this->belongsToMany(
            Exam::class,
            'exam_questions'
        )->withPivot([
            // 'sort_order',
            'mark',
        ])->withTimestamps();
    }
}
