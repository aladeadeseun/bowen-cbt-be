<?php

namespace App\Enums\Permissions;

use App\Traits\EnumHelpers;

enum ExamCredentialEnum: string
{
    use EnumHelpers;

    case GENERATE_CREDENTIAL = 'generate exam credentials';
    case TOGGLE_CREDENTIAL = 'toggle exam credentials';
    case VIEW_EXAM_CREDENTIAL = 'view exam credential';
}
