<?php
namespace App\Enums;

use App\Traits\EnumHelpers;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
enum StudentEnrollmentEnum: string
{
    use EnumHelpers;

    //'active','promoted','withdrawn','graduated','transferred','cancelled'
    case ACTIVE     = "active";
    case PROMOTED   = 'promoted';
    case WITHDRAWN  = 'withdrawn';
    case GRADUATED  = 'graduated';
    case TRANSFERED = 'transferred';
    case CANCELLED  = 'cancelled';
}