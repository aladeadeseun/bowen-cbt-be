<?php

namespace App\Enums;

use App\Traits\EnumHelpers;

enum ActivityEventEnum: string
{
    use EnumHelpers;

    case LOGIN = 'login';
    case LOGIN_FAILED = 'login_failed';
    case LOGOUT = 'logout';
    case PASSWORD_CHANGED = 'password_changed';
    case CREATE = 'create';
    case UPDATE = 'update';
    case DELETE = 'delete';
    case DOWNLOAD = 'download';

    public function label(): string
    {
        return match ($this) {
            self::LOGIN => 'Signed in',
            self::LOGIN_FAILED => 'Failed sign-in',
            self::LOGOUT => 'Signed out',
            self::PASSWORD_CHANGED => 'Changed password',
            self::CREATE => 'Created',
            self::UPDATE => 'Updated',
            self::DELETE => 'Deleted',
            self::DOWNLOAD => 'Downloaded',
        };
    }
}
