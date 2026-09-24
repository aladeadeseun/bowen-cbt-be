<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class Question extends Model implements HasMedia
{
    use SoftDeletes;
    use InteractsWithMedia;

    protected $fillable = [
        'subject_id',
        'teacher_id',
        'question',
        'type',
        'difficulty',
        'default_mark',
        'is_active',
    ];

    protected $casts = [
        'default_mark' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    // ...

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('question_images');
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, "user_id", "id");
    }

    public function options(): HasMany
    {
        return $this->hasMany(QuestionOption::class);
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