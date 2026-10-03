<?php

namespace App\Services;

use App\Enums\ModuleEnum;
use App\Enums\Permissions\ClassesEnum;
use App\Exception\ValidationBagsException;
use App\Models\SchoolClass;
use App\Utility\Helper;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;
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

    private function prepareForValidation(Request $request): void
    {
        if (!$request->filled('name')) {
            return;
        }

        $name = strtoupper(trim($request->input('name')));

        // Normalize multiple spaces.
        $name = preg_replace('/\s+/', ' ', $name);

        // Normalize "SS 1 A" -> "SS 1A"
        // Normalize "JSS 2 B" -> "JSS 2B"
        $name = preg_replace(
            '/^(JSS|SS)\s([1-3])\s([A-Z])$/',
            '$1 $2$3',
            $name
        );

        preg_match(
            '/^(JSS|SS)\s*([1-3])/',
            $name,
            $matches
        );

        $section = $matches[1] ?? null;
        $level = isset($matches[2])
            ? (int) $matches[2]
            : null;

        $request->merge([
            'name' => $name,
            'section' => $section,
            'level_order' => $level,
        ]);
    }

    private function getSequenceNumber(Request $request): int{
        $levelOrder = $request->input('level_order');

        if(!$levelOrder || !is_numeric($levelOrder) || $levelOrder < 0 || $levelOrder > 3){
            $msg = "Invalid class ". $request->input("name");  
            throw new ValidationBagsException($msg, ['name' => [$msg]]);
        }

        if($request->input("section") === "JSS"){
            return $levelOrder;
        }

        else if($request->input("section") === "SS"){
            //I am adding 3 is because JSS 3 sequence_level is 3
            //SS 1 level_sequence should be greater than 3
            return ($levelOrder + 3);
        }

        $msg = "Invalid class ". $request->input("name");  
        throw new ValidationBagsException($msg, ['name' => [$msg]]);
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

        $this->prepareForValidation($request);

        $validated = $request->validate(
            [
                'name' => [
                    'required', 'string', 'max:10',
                    //'regex:/^(JSS|SS)\s[1-3]\s?[A-Z]?$/i',
                    'regex:/^(JSS|SS)\s[1-3][A-Z]?$/',
                    Rule::unique("classes", 'name')->withoutTrashed(),
                ],
            ],
            [ 
                'name.required' => 'Class name is required.', 
                'name.regex' => 'Invalid class name. Use a format such as JSS 1, JSS 2A, JSS 2 B, SS 1, or SS 1A.',
            ]
        );

        
        $validated['sequence_level'] = $this->getSequenceNumber($request);

        $this->createWithUnique($validated, "name", $validated['name']);

        return $this->create($validated);
    }

    function updateClass(Request $request, string | int $id): SchoolClass{
        
        $this->checkPermission(ClassesEnum::EDIT_CLASS->value);

        $schoolClass = $this->model->withoutTrashed()->findOrFail($id);

        $this->prepareForValidation($request);

        $validated = $request->validate(
            [
                'name' => [
                    'required', 'string', 'max:10',
                    //'regex:/^(JSS|SS)\s[1-3]\s?[A-Z]?$/i',
                    'regex:/^(JSS|SS)\s[1-3][A-Z]?$/',
                    Rule::unique('classes', 'name')
                    ->withoutTrashed()
                    ->ignore($schoolClass->id),
                ],
            ],
            [ 
                'name.required' => 'Class name is required.', 
                'name.regex' => 'Invalid class name. Use a format such as JSS 1, JSS 2A, JSS 2 B, SS 1, or SS 1A.',
            ]
        );
        
        $validated['sequence_level'] = $this->getSequenceNumber($request);

        $schoolClass->update($validated);

        return $schoolClass->fresh();
    }

    function deleteClass(string | int $id): void{
        $this->checkPermission(ClassesEnum::DELETE_CLASS->value);

        $schoolClass = $this->model->findOrFail($id);

        $schoolClass->delete();
    }
}