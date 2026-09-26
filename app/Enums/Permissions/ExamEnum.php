<?php

namespace App\Enums\Permissions;

use App\Traits\EnumHelpers;

enum ExamEnum: string
{
	use EnumHelpers;

    case VIEW_EXAM = 'view exam';
    case CREATE_EXAM = 'create exam';
    case EDIT_EXAM = 'edit Exam';
    case GENERATE_CREDENTIAL = "generate exam credentials";
    case REVOKE_CREDENTIAL = "revoke exam credentials";
}