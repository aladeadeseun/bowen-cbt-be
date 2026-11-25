<?php

namespace App\Enums\Permissions;

use App\Traits\EnumHelpers;

enum LevelEnum: string
{
    use EnumHelpers;

    case VIEW_LEVEL = 'view levels';
    case CREATE_LEVEL = 'create levels';
    case EDIT_LEVEL = 'edit levels';
    case DELETE_LEVEL = 'delete levels';
}
