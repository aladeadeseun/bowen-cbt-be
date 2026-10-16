<?php
namespace App\Enums;

use App\Traits\EnumHelpers;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
enum ExamAttemptEnum: string
{
    use EnumHelpers;

    //['not_started','in_progress','paused','submitted','expired','terminated','re_permitted',]
    case NOT_STARTED    = "not_started";
    case IN_PROGRESS    = "in_progress";
    case PAUSED         = "paused";
    case SUBMITTED      = "submitted";
    case EXPIRED        = "expired";
    case TERMINATED     = "terminated";
    case RE_PERMITTED   = "re_permitted";
    case CANCELLED      = "cancelled";
}