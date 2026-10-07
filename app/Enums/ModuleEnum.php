<?php

namespace App\Enums;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

use App\Traits\EnumHelpers;

#[TypeScript]
enum ModuleEnum: string
{
	use EnumHelpers;

	case NONE             	= "";
	case STUDENTS         	= "Students";
	case TEACHER          	= "Teachers";
	case CLASSES          	= "Classes";
	case SUBJECT          	= "Subjects";
	case QUESTION         	= "Questions";
	case EXAM             	= "Exams";
	case EXAM_CREDENTIALS 	= "Exam Credentials";
	case EXAM_MANAGEMENT  	= "Exam Management";
	case IP_MANAGEMENT    	= "IP Management";
	case RESULTS          	= "Results";
	case AUDIT            	= "Audit";
	case USERS            	= "Users";
	case ACADEMIC_SESSION 	= "Academic Session";
	case EXAM_TYPE 			= "Exam Types";
}

