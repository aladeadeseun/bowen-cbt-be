<?php

namespace App\Enums\Permissions;

use App\Traits\EnumHelpers;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
enum AcademicSessionEnum: string
{
    use EnumHelpers;

    case VIEW_ACADEMIC_SESSION = 'view academic session';
    case CREATE_ACADEMIC_SESSION = 'create academic session';
    case EDIT_ACADEMIC_SESSION = 'edit academic session';
    case SET_CURRENT_ACADEMIC_SESSION = 'set current academic session';
    // case DELETE_ACADEMIC_SESSION = 'delete academic session';
}
