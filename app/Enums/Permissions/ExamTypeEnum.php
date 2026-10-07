<?php

namespace App\Enums\Permissions;

use App\Traits\EnumHelpers;

enum ExamTypeEnum: string
{
	use EnumHelpers;

    case VIEW_EXAM_TYPE     = 'view exam type';
    case CREATE_EXAM_TYPE   = 'create exam type';
    case EDIT_EXAM_TYPE     = 'edit exam type';
    case DELETE_EXAM_TYPE   = 'delete exam type';
}