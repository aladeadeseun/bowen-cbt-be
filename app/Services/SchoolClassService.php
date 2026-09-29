<?php

namespace App\Services;

use App\Enums\ModuleEnum;
use App\Enums\Permissions\ClassesEnum;
use App\Models\SchoolClass;
use App\Utility\Helper;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SchoolClassService extends BaseService
{
    public function __construct(
        protected SchoolClass $schoolClass
    ) {
        parent::__construct(
            ...Helper::getPermissionArg(ModuleEnum::CLASSES)
        );
        $this->model = $schoolClass;

        $this->defaultRelations = [];
    }

    public function getClasses(Request $request) {
        //I want to access this from other part of the apps
        //$this->checkPermission(ClassesEnum::VIEW_CLASS->value);

        $query = $this->model;

        // Optional filter: Include soft-deleted items
        if ($request->boolean('include_deleted')) {
            $query->withTrashed();
        }

        // Optional filter: Show ONLY soft-deleted items (trash bin)
        if ($request->boolean('only_deleted')) {
            $query->onlyTrashed();
        }

        // Fetch the results (using pagination is recommended for lists)
        return $query->orderBy('created_at', 'desc')->get();
    }

    function createClass(Request $request): SchoolClass{
        
        $this->checkPermission(ClassesEnum::CREATE_CLASS->value);

        $request->merge([
            'name' => Helper::convertToUpperCase($request->input('name')),
        ]);

        $data = $request->validate([
            'name' => [
                'required', 'string', 'max:100', 
                Rule::unique("classes", 'name')->withoutTrashed(),
            ],
            //'section' => ['required', 'in:JSS,SS'],
            //'level_order' => ['required', 'integer', 'between:1,6'],
        ]);

        $this->createWithUnique($data, "name", $data['name']);

        return $this->create($data);
    }

    function updateClass(Request $request, string | int $id): SchoolClass{
        
        $this->checkPermission(ClassesEnum::EDIT_CLASS->value);

        $schoolClass = $this->model->findOrFail($id);

        $request->merge([
            'name' => Helper::convertToUpperCase($request->input('name')),
        ]);

        $data = $request->validate([
            'name' => [
                'string', 'max:100', 
                Rule::unique('classes', 'name')
                    ->withoutTrashed()
                    ->ignore($schoolClass->id),
            ],
        ]);

        return $this->update($id, $data);
    }

    function deleteClass(string | int $id): void{
        $this->checkPermission(ClassesEnum::DELETE_CLASS->value);

        $schoolClass = $this->model->findOrFail($id);

        $schoolClass->delete();
    }
}