<?php

namespace App\Enums\Permissions;

use App\Traits\EnumHelpers;

enum IpManagementEnum: string
{
    use EnumHelpers;

    case VIEW_IP_RULE = 'view ip rules';
    case MANAGE_IP_RULES = 'manage ip rules';
}
