<?php

namespace App\Enums\Permissions;

use App\Traits\EnumHelpers;

enum SubjectEnum: string
{
	use EnumHelpers;

    case VIEW_SUBJECT = 'view subjects';
    case CREATE_SUBJECT = 'create subjects';
    case EDIT_SUBJECT = 'edit subjects';
    case DELETE_SUBJECT = 'delete subjects';
    
}