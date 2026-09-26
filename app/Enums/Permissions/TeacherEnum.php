<?php

namespace App\Enums\Permissions;

use App\Traits\EnumHelpers;

enum TeacherEnum: string
{
	use EnumHelpers;

    case VIEW_TEACHER = 'view teachers';
    case ADD_TEACHER = 'add teachers';
    case ASSIGN_TEACHER = "assign teachers";
    
}