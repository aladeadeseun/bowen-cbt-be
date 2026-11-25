<?php

namespace App\Enums\Permissions;

use App\Traits\EnumHelpers;

enum EnrollmentStatusEnum: string
{
    use EnumHelpers;

    case VIEW_AUDIT_LOG = 'view audit logs';
    case RELEASE_RESULT = 'release results';
    case DOWNLOAD_RESULT = 'download results';
}
