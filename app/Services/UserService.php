<?php

namespace App\Services;

use App\Enums\ModuleEnum;
use App\Enums\Permissions\UserEnum;
use App\Enums\UserType;
use App\Exception\AppException;
use App\Models\Permission;
use App\Models\User;
use App\Utility\Helper;
use App\Utility\UserAuthorization;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UserService extends BaseService
{
    public function __construct(
        protected User $user
    ) {
        parent::__construct(...Helper::getPermissionArg(ModuleEnum::USERS));

        $this->model = $user;
    }

    public function paginateUsers(Request $request) {
        
        $this->checkPermission(UserEnum::VIEW_USERS->value);

        $search = $request->input('search');
                
        $query = $this->model->select()->where('user_type', "<>", UserType::ADMIN->value);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        return $query
            ->latest()
            ->paginate($this->getPerPage($request));
    }

    public function createUser(Request $request) {
    
        $this->checkPermission(UserEnum::CREATE_USERS->value);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['nullable', 'email', 'unique:users,email', "max:70"],
            'phone' => ['required', 'string', 'max:15', 'min:11', 'unique:users,phone'],
        ]);

        $defaultPassword = Str::password(8, true, true, false);

        $data['password'] = Hash::make($defaultPassword);

        $data['change_psd'] = false;

        $data['user_type'] = UserType::STAFF->value;

        $data['is_active'] = true;

        //dd($data);

        $user = $this->model->create($data);

        return [ "user" => $user->fresh(), "defaultPassword" => $defaultPassword ];
    }

    public function updateUser(Request $request, string | int $id,): User {

        $this->checkPermission(UserEnum::EDIT_USERS->value);

        $user = $this->model->findOrFail($id);

        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:100'],
            'phone' => [
                'sometimes', 'string', 'max:30',
                Rule::unique("users", "phone")->ignore($user->id)
            ],
            'email' => [
                'sometimes', 
                'email', 
                'max:150',
                Rule::unique("users", "email")->ignore($user->id)
            ],
        ]);

        $user->update($data);

        return $user->fresh();
    }

    function toggleStaffAccount(Request $request, string $id){

        $currentUser = $request->user();

        $this->checkPermission(permType:UserEnum::EDIT_USERS->value);
        
        $id = Helper::isNumeric($id);

        if($id == $currentUser->id) throw new AppException("You cannot update your data by yourself.");

        $user = User::findOrFail($id);

        $user->is_active = !$user->is_active;

        $user->save();

        return $user;
    }

    function savePermission(Request $request, string $id){
        
        //$permissions
        $this->checkPermission(UserEnum::USER_PERMISSION->value);

        $currentUser = $request->user();
        

        $id = Helper::isNumeric($id);

        if($currentUser->id == $id) throw new AppException(
            "You are not authorized to add permission to your account."
        );

        $user = User::findOrFail($id);

        $userModPerm = $request->input('mod_perms');

        if(!is_array($userModPerm)){
            throw new AppException("Invalid user permission(s)");
        }

        //I want to be able to filter out module with empty permission that is why I need to create this variable
        $validModPerm = [];

        if(count($userModPerm) > 0){
            
            //I need to turn this array to object for easy validation
            $permAsObject = [];
            
            foreach(UserAuthorization::getAllPermission() as $modPerms){
                $permAsObject[$modPerms['module']] = [];
                foreach($modPerms['permissions'] as $item){
                    $permAsObject[$modPerms['module']][] = $item['value'];    
                }
            }

            foreach($userModPerm as $mod => $permissions){
                if(!isset($permAsObject[$mod])){
                    throw new AppException("Invalid module ".$mod);
                }
                if(!is_array($permissions)){
                    throw new AppException("Invalid permission in ".$mod);
                }
                //This filter out module with empty permission
                if(count($permissions) < 1) continue;

                //Add module to list 
                if(!isset($validModPerm[$mod]))
                    $validModPerm[$mod] = [];

                foreach($permissions as $p){
                    //isset($permAsObject[$mod][$p])
                    if(!in_array($p, $permAsObject[$mod])){
                        throw new AppException("Invalid permission ".$p." in ".$mod);
                    }
                    //save permission 
                    $validModPerm[$mod][] = $p;
                }//end foreach
            }//end foreach
        }

        Permission::updateOrCreate(
                ['user_id' => $user->id], // condition
                [
                    'content' => json_encode($validModPerm),
                    'user_id' => $user->id,
                ]
            );
        //$userIn
        //$permissions = UserAuthorization::getAllPermission()
        //"User account successfully ".($user->active ? "enabled" : "disabled")

        return (object)$validModPerm;
    }


    function getPermissions(Request $request){
        $this->checkPermission(UserEnum::USER_PERMISSION->value);

        return UserAuthorization::getAllPermission();
    }

    function getUserPermission(Request $request, string $id){
        $this->checkPermission(UserEnum::USER_PERMISSION->value);

        $permission = Permission::select("content")->where("user_id", $id)->limit(1)->first();

        if(!$permission || !$permission->content) return (object)[];

        return json_decode($permission->content, null);
    }

    function resetPassword(Request $request, string $id){
        $this->checkPermission(UserEnum::RESET_PASSWORD->value);

        $user = User::findOrFail($id);

        $currentUserId = $request->user()->id;

        if($user->id == $currentUserId){
            throw new AppException("You cannot reset your own password by yourself.");
        }

        $defaultPassword = Str::password(8, true, true, false);

        $user->update(["password" => Hash::make($defaultPassword), "change_psd" => false]);

        return $defaultPassword;
    }
}