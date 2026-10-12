<?php
namespace App\Enums;

use App\Traits\EnumHelpers;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
enum ExamStatusEnum: string
{
    use EnumHelpers;

    //"draft" 
    //"scheduled"
    //"ongoing"
    //"completed"
    //"cancelled";
    case DRAFT      = "draft";
    case SCHEDULE   = "scheduled";
    case ONGOING    = "ongoing";
    case COMPLETED  = "completed";
    case CANCELLED  = "cancelled";
}