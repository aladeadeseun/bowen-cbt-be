<?php

namespace App\Enums\Permissions;

use App\Traits\EnumHelpers;

enum StudentEnum: string
{
	use EnumHelpers;

    case VIEW_STUDENT       = 'view students';
    case CREATE_STUDENT     = 'create students';
    case EDIT_STUDENT       = 'edit students';
    case DELETE_STUDENT     = 'delete students';
    case PROMOTE_STUDENT    = 'promote students';
    case UPLOAD_STUDENT     = "upload students";
    case REASSIGN_STUDENT   = 're-assign student';
    case CHANGE_STATUS      = "change status";
    case WITHDRAWN_PROMOTION  = "withdrawn promotion";
}