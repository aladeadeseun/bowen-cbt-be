<?php

namespace App\Enums\Permissions;

use App\Traits\EnumHelpers;

enum ClassesEnum: string
{
	use EnumHelpers;

    case VIEW_CLASS = 'view classes';
    case CREATE_CLASS = 'create classes';
    case EDIT_CLASS = 'edit classes';
    case DELETE_CLASS = 'delete classes';
    
}