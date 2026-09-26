<?php
namespace App\Utility;

use App\Enums\ExamStatus;
use App\Enums\ModuleEnum;
use App\Enums\Permissions\UserEnum;
use App\Models\Permission;
use App\Models\User;

//use App\Enums\QuestionType;

class UserAuthorization {

    static function getModPerm(string $mod){
        return match ($mod) {
            'Users' => UserEnum::values(), 
            'manager' => ['catalog:*', 'inventory:*', 'sales:*', 'purchases:*', 'reports:*'], 
            'storekeeper' => ['inventory:*', 'purchases:*'], 
            default => []
        };
    }

    static function getUserPermission(array $userModuleWithPermission, string $userType=''){
        /***
         * 
         */
        $output = [];
        
        foreach(ModuleEnum::values() as $mod){

            $hasMod = isset($userModuleWithPermission[$mod]);

            $isAdmin = User::isAdmin($userType);

            $output[] = [
                "module" => $mod,
                "permissions" => array_map(
                    fn($val) => ["type" => $val, "assigned" => ($isAdmin ? true : ($hasMod ? in_array($val, $userModuleWithPermission[$mod]) : false))], 
                    static::getModPerm($mod)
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
            ]
        ];
    }
}