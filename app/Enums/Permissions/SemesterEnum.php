<?php

namespace App\Enums\Permissions;

use App\Traits\EnumHelpers;

enum SemesterEnum: string
{
    use EnumHelpers;

    case VIEW_SEMESTER = 'view semesters';
    case CREATE_SEMESTER = 'create semesters';
    case EDIT_SEMESTER = 'edit semesters';
    case DELETE_SEMESTER = 'delete semesters';
}
