<?php

namespace App\Enums\Permissions;

use App\Traits\EnumHelpers;

enum DepartmentEnum: string
{
    use EnumHelpers;

    case VIEW_DEPARTMENT = 'view departments';
    case CREATE_DEPARTMENT = 'create departments';
    case EDIT_DEPARTMENT = 'edit departments';
    case DELETE_DEPARTMENT = 'delete departments';
}
