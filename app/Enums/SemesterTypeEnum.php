<?php

namespace App\Enums;

use App\Traits\EnumHelpers;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Regular semesters (First, Second) are when courses are taught: every course belongs to one.
 * A resit period (e.g. ERP) has no courses of its own: an exam in it may be for a course from any semester.
 */
#[TypeScript]
enum SemesterTypeEnum: string
{
    use EnumHelpers;

    case REGULAR = 'regular';
    case RESIT = 'resit';
}
