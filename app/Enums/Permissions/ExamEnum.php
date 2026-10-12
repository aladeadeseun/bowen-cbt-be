<?php

namespace App\Enums\Permissions;

use App\Traits\EnumHelpers;

enum ExamEnum: string
{
	use EnumHelpers;

    case VIEW_EXAM = 'view exam';
    case CREATE_EXAM = 'create exam';
    case EDIT_EXAM = 'edit Exam';
    case ADD_QUESTION = "add question";
    case ADD_STUDENT = "add student";
}