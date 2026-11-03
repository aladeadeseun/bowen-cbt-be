<?php
namespace App\Utility;

use App\Enums\ModuleEnum;
use App\Enums\Permissions\AcademicSessionEnum;
use App\Enums\Permissions\AuditEnum;
use App\Enums\Permissions\ClassesEnum;
use App\Enums\Permissions\ExamCredentialEnum;
use App\Enums\Permissions\ExamEnum;
use App\Enums\Permissions\ExamManagementEnum;
use App\Enums\Permissions\ExamTypeEnum;
use App\Enums\Permissions\IpManagementEnum;
use App\Enums\Permissions\QuestionEnum;
use App\Enums\Permissions\ResultEnum;
use App\Enums\Permissions\StudentEnum;
use App\Enums\Permissions\SubjectEnum;
use App\Enums\Permissions\TeacherEnum;
use App\Enums\Permissions\UserEnum;
use App\Models\Permission;
use App\Models\User;

//use App\Enums\QuestionType;

class UserAuthorization {

    static function getModulePermissionHelper(string $mod){
        //Users, Students, Teachers, Classes, Subjects, Questions, Exams,
        //Exam Credentials, Exam Management, IP Management, Results,
        //Audit, Exam Access Log
        return match ($mod) {
            'Academic Session'  => AcademicSessionEnum::values(),
            'Users'             => UserEnum::values(), 
            'Students'          => StudentEnum::values(), 
            'Teachers'          => TeacherEnum::values(),
            'Classes'           => ClassesEnum::values(),
            'Subjects'          => SubjectEnum::values(),
            'Questions'         => QuestionEnum::values(),
            'Exams'             => ExamEnum::values(),
            'Exam Management'   => ExamManagementEnum::values(),
            'IP Management'     => IpManagementEnum::values(),
            'Results'           => ResultEnum::values(),
            'Audit'             => AuditEnum::values(),
            'Exam Credentials'  => ExamCredentialEnum::values(),
            'Exam Types'        => ExamTypeEnum::values(),
            default             => []
        };
    }

    static function getUserPermission(
        array $userModuleWithPermission, 
        string $userType='',
    ){
        /***
         * 
         */
        $output = [];
        
        foreach(ModuleEnum::values() as $mod){

            if(!$mod) continue;

            $hasMod = isset($userModuleWithPermission[$mod]);

            $isAdmin = User::isAdmin($userType);

            $output[] = [
                "module" => $mod,
                "permissions" => array_map(
                    fn($val) => [
                        "type" => $val, 
                        "assigned" => (
                            $isAdmin 
                            ? true 
                            : (
                                $hasMod 
                                ? in_array($val, $userModuleWithPermission[$mod]) 
                                : false
                            )
                        )
                    ], 
                    static::getModulePermissionHelper($mod)
                ),
            ];
        }

        return $output;
    }

    static function getPermission(){
        return [];
    }

    static function getCurrentUserPermission(string | int $user_id, bool $is_staff){
        $content = [];
        if(!$is_staff) return $content;
        //get user permission
        $perm = Permission::select()->where("user_id", $user_id)->limit(1)->first();

        if($perm){
            try{
                $content = json_decode($perm->content, true);
            }
            catch(\Exception $e){}
        }

        return $content;
    }

    static function getAllPermission(){
        return [
            [
                'module' => ModuleEnum::USERS->value,
                'permissions' => UserEnum::toSelectOptions()
            ],
            [
                'module' => ModuleEnum::ACADEMIC_SESSION->value,
                'permissions' => AcademicSessionEnum::toSelectOptions()
            ],
            [
                'module' => ModuleEnum::CLASSES->value,
                'permissions' => ClassesEnum::toSelectOptions()
            ],
            [
                'module' => ModuleEnum::SUBJECT->value,
                'permissions' => SubjectEnum::toSelectOptions()
            ],
            [
                'module' => ModuleEnum::STUDENTS->value,
                'permissions' => StudentEnum::toSelectOptions()
            ],
            [
                'module' => ModuleEnum::EXAM_TYPE->value,
                'permissions' => ExamTypeEnum::toSelectOptions()
            ],
            [
                'module' => ModuleEnum::QUESTION->value,
                'permissions' => QuestionEnum::toSelectOptions()
            ],
            [
                'module' => ModuleEnum::TEACHER->value,
                'permissions' => TeacherEnum::toSelectOptions()
            ],
            [
                'module' => ModuleEnum::EXAM->value,
                'permissions' => ExamEnum::toSelectOptions()
            ],
        ];
    }
}