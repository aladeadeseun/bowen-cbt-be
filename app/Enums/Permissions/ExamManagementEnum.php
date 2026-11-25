<?php

namespace App\Enums\Permissions;

use App\Traits\EnumHelpers;

enum ExamManagementEnum: string
{
    use EnumHelpers;

    case RE_PERMIT = 're-permit students';
    case TERMINATE_EXAM_ATTEMPTS = 'terminate exam attempts';
    case VIEW_EXAM_ACCESS_LOGS = 'view exam access logs';
}
