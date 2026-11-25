<?php

namespace App\Enums\Permissions;

use App\Traits\EnumHelpers;

enum QuestionEnum: string
{
    use EnumHelpers;

    case VIEW_QUESTION = 'view questions';
    case CREATE_QUESTION = 'create questions';
    case EDIT_QUESTION = 'edit questions';
    case DELETE_QUESTION = 'delete questions';
    case UPLOAD_IMAGE = 'upload image';
}
