<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class QuestionOption extends Model
{
    use HasUuids;

    protected $fillable = ['option_text', 'is_correct', 'question_id'];

    protected $casts = ['is_correct' => 'boolean', 'option_text' => 'array'];
}
