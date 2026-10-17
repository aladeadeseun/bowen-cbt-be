<?php

namespace App\Enums\Permissions;

use App\Traits\EnumHelpers;

enum ExamEnum: string
{
	use EnumHelpers;

    case VIEW_EXAM          = 'view exam';
    case CREATE_EXAM        = 'create exam';
    case EDIT_EXAM          = 'edit exam';
    case ADD_QUESTION       = "add question";
    case ADD_STUDENT        = "add student";
    case VIEW_RESULT        = 'view result';
    case RE_PERMIT          = 're-permit students';
    case DOWNLOAD_RESULT    = 'donwload result';
    //I have not implemented it, after implementing it I can uncomment this.
    //case RELEASE_RESULT     = "release result";
}