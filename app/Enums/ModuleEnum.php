<?php

namespace App\Enums;

use App\Traits\EnumHelpers;

enum ModuleEnum: string
{
	use EnumHelpers;

	case NONE             = "";
	case STUDENTS         = "Students";
	case TEACHER          = "Teachers";
	case CLASSES          = "Classes";
	case SUBJECT          = "Subjects";
	case QUESTION         = "Questions";
	case EXAM             = "Exams";
	case EXAM_CREDENTIALS = "Exam Credentials";
	case EXAM_MANAGEMENT  = "Exam management";
	case IP_MANAGEMENT    = "IP management";
	case RESULTS          = "Results";
	case AUDIT            = "Audit";
	case USERS            = "Users";
	case roles            = "Roles";
}

