<?php

namespace App\Enums;

use App\Traits\EnumHelpers;

enum UserType: string
{
    use EnumHelpers;

    case STUDENT = 'student';
    case STAFF = 'staff';
    case ADMIN = 'admin';
}
