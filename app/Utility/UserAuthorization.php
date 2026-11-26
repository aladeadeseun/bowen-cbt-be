<?php

namespace App\Utility;

use App\Enums\ModuleEnum;
use App\Enums\Permissions\AcademicSessionEnum;
use App\Enums\Permissions\AuditEnum;
use App\Enums\Permissions\CourseEnum;
use App\Enums\Permissions\DepartmentEnum;
use App\Enums\Permissions\ExamCredentialEnum;
use App\Enums\Permissions\ExamEnum;
use App\Enums\Permissions\ExamManagementEnum;
use App\Enums\Permissions\ExamTypeEnum;
use App\Enums\Permissions\FacultyEnum;
use App\Enums\Permissions\IpManagementEnum;
use App\Enums\Permissions\LecturerEnum;
use App\Enums\Permissions\LevelEnum;
use App\Enums\Permissions\QuestionEnum;
use App\Enums\Permissions\ResultEnum;
use App\Enums\Permissions\SemesterEnum;
use App\Enums\Permissions\StudentEnum;
use App\Enums\Permissions\UserEnum;
use App\Models\Permission;
use App\Models\User;

// use App\Enums\QuestionType;

class UserAuthorization
{
    public static function getModulePermissionHelper(string $mod)
    {
        // Users, Students, Lecturers, Faculties, Departments, Levels, Courses, Questions, Exams,
        // Exam Credentials, Exam Management, IP Management, Results,
        // Audit, Exam Access Log
        return match ($mod) {
            'Academic Session' => AcademicSessionEnum::values(),
            'Users' => UserEnum::values(),
            'Students' => StudentEnum::values(),
            'Lecturers' => LecturerEnum::values(),
            'Faculties' => FacultyEnum::values(),
            'Departments' => DepartmentEnum::values(),
            'Levels' => LevelEnum::values(),
            'Semesters' => SemesterEnum::values(),
            'Courses' => CourseEnum::values(),
            'Questions' => QuestionEnum::values(),
            'Exams' => ExamEnum::values(),
            'Exam Management' => ExamManagementEnum::values(),
            'IP Management' => IpManagementEnum::values(),
            'Results' => ResultEnum::values(),
            'Audit' => AuditEnum::values(),
            'Exam Credentials' => ExamCredentialEnum::values(),
            'Exam Types' => ExamTypeEnum::values(),
            default => []
        };
    }

    public static function getUserPermission(
        array $userModuleWithPermission,
        string $userType = '',
    ) {
        /***
         *
         */
        $output = [];

        foreach (ModuleEnum::values() as $mod) {

            if (! $mod) {
                continue;
            }

            $hasMod = isset($userModuleWithPermission[$mod]);

            $isAdmin = User::isAdmin($userType);

            $output[] = [
                'module' => $mod,
                'permissions' => array_map(
                    fn ($val) => [
                        'type' => $val,
                        'assigned' => (
                            $isAdmin
                            ? true
                            : (
                                $hasMod
                                ? in_array($val, $userModuleWithPermission[$mod])
                                : false
                            )
                        ),
                    ],
                    static::getModulePermissionHelper($mod)
                ),
            ];
        }

        return $output;
    }

    public static function getPermission()
    {
        return [];
    }

    public static function getCurrentUserPermission(string|int $user_id, bool $is_staff)
    {
        $content = [];
        if (! $is_staff) {
            return $content;
        }
        // get user permission
        $perm = Permission::select()->where('user_id', $user_id)->limit(1)->first();

        if ($perm) {
            try {
                $content = json_decode($perm->content, true);
            } catch (\Exception $e) {
            }
        }

        return $content;
    }

    public static function getAllPermission()
    {
        return [
            [
                'module' => ModuleEnum::USERS->value,
                'permissions' => UserEnum::toSelectOptions(),
            ],
            [
                'module' => ModuleEnum::ACADEMIC_SESSION->value,
                'permissions' => AcademicSessionEnum::toSelectOptions(),
            ],
            [
                'module' => ModuleEnum::FACULTY->value,
                'permissions' => FacultyEnum::toSelectOptions(),
            ],
            [
                'module' => ModuleEnum::DEPARTMENT->value,
                'permissions' => DepartmentEnum::toSelectOptions(),
            ],
            [
                'module' => ModuleEnum::LEVEL->value,
                'permissions' => LevelEnum::toSelectOptions(),
            ],
            [
                'module' => ModuleEnum::SEMESTER->value,
                'permissions' => SemesterEnum::toSelectOptions(),
            ],
            [
                'module' => ModuleEnum::COURSE->value,
                'permissions' => CourseEnum::toSelectOptions(),
            ],
            [
                'module' => ModuleEnum::STUDENTS->value,
                'permissions' => StudentEnum::toSelectOptions(),
            ],
            [
                'module' => ModuleEnum::EXAM_TYPE->value,
                'permissions' => ExamTypeEnum::toSelectOptions(),
            ],
            [
                'module' => ModuleEnum::QUESTION->value,
                'permissions' => QuestionEnum::toSelectOptions(),
            ],
            [
                'module' => ModuleEnum::LECTURER->value,
                'permissions' => LecturerEnum::toSelectOptions(),
            ],
            [
                'module' => ModuleEnum::EXAM->value,
                'permissions' => ExamEnum::toSelectOptions(),
            ],
        ];
    }
}
