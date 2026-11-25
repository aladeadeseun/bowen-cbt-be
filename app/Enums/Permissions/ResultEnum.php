<?php

namespace App\Enums\Permissions;

use App\Traits\EnumHelpers;

enum ResultEnum: string
{
    use EnumHelpers;

    case VIEW_RESULT = 'view results';
    case RELEASE_RESULT = 'release results';
    case DOWNLOAD_RESULT = 'download results';
}
