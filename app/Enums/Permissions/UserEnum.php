<?php

namespace App\Enums\Permissions;

use App\Traits\EnumHelpers;

enum UserEnum: string
{
    use EnumHelpers;

    case VIEW_USERS = 'view users';
    case CREATE_USERS = 'create users';
    case EDIT_USERS = 'edit users';
    // case DELETE_USERS = "delete users";
    case USER_PERMISSION = 'user permissions';
    case TOGGLE_USER = 'toggle user';
    case RESET_PASSWORD = 'reset password';
}
