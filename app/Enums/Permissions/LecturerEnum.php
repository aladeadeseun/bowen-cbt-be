<?php

namespace App\Enums\Permissions;

use App\Traits\EnumHelpers;

enum LecturerEnum: string
{
    use EnumHelpers;

    case VIEW_LECTURER = 'view lecturers';
    case ADD_LECTURER = 'add lecturers';
    case ASSIGN_LECTURER = 'assign lecturers';
}
