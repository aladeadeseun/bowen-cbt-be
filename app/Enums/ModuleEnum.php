<?php

namespace App\Enums;

use App\Traits\EnumHelpers;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
enum ModuleEnum: string
{
    use EnumHelpers;

    case NONE = '';
    case STUDENTS = 'Students';
    case LECTURER = 'Lecturers';
    case FACULTY = 'Faculties';
    case DEPARTMENT = 'Departments';
    case LEVEL = 'Levels';
    case SEMESTER = 'Semesters';
    case COURSE = 'Courses';
    case QUESTION = 'Questions';
    case EXAM = 'Exams';
    case EXAM_CREDENTIALS = 'Exam Credentials';
    case EXAM_MANAGEMENT = 'Exam Management';
    case IP_MANAGEMENT = 'IP Management';
    case RESULTS = 'Results';
    case AUDIT = 'Audit';
    case USERS = 'Users';
    case ACADEMIC_SESSION = 'Academic Session';
    case EXAM_TYPE = 'Exam Types';
}
