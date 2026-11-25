<?php

namespace App\Enums;

use App\Traits\EnumHelpers;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
enum Semester: int
{
    use EnumHelpers;

    case FIRST = 1;
    case SECOND = 2;

    public function label(): string
    {
        return match ($this) {
            self::FIRST => 'First Semester',
            self::SECOND => 'Second Semester',
        };
    }
}
