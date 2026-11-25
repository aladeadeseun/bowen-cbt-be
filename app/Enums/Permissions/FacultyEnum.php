<?php

namespace App\Enums\Permissions;

use App\Traits\EnumHelpers;

enum FacultyEnum: string
{
    use EnumHelpers;

    case VIEW_FACULTY = 'view faculties';
    case CREATE_FACULTY = 'create faculties';
    case EDIT_FACULTY = 'edit faculties';
    case DELETE_FACULTY = 'delete faculties';
}
