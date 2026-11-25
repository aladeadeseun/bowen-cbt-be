<?php

namespace App\Enums\Permissions;

use App\Traits\EnumHelpers;

enum CourseEnum: string
{
    use EnumHelpers;

    case VIEW_COURSE = 'view courses';
    case CREATE_COURSE = 'create courses';
    case EDIT_COURSE = 'edit courses';
    case DELETE_COURSE = 'delete courses';
    case ASSIGN_STUDENTS = 'assign course students';
}
