<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Question extends Model 
{
    protected $fillable = [
        'subject_id',
        'question',
        //'type',
        //'default_mark',
        'is_active',
        'class_id',
        'date_filter',
        'creator_id',
        'hash'
    ];

    protected $casts = [
        //'default_mark' => 'decimal:2',
        'is_active' => 'boolean',
        'question' => 'array',
    ];

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, "creator_id", "id");
    }

    public function class(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, "class_id", "id");
    }

    public function options(): HasMany
    {
        return $this->hasMany(QuestionOption::class);
    }

    function shuffleOptions(): HasMany{
        return $this->hasMany(QuestionOption::class)->inRandomOrder();
    }

    public function exams(): BelongsToMany
    {
        return $this->belongsToMany(
            Exam::class,
            'exam_questions'
        )->withPivot([
            //'sort_order',
            'mark',
        ])->withTimestamps();
    }
}