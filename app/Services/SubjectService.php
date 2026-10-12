<?php

namespace App\Services;

use App\Enums\ModuleEnum;
use App\Enums\Permissions\SubjectEnum;
use App\Models\Subject;
use App\Utility\Helper;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SubjectService extends BaseService
{
    public function __construct(
        protected Subject $subject
    ) {
        
        parent::__construct(
            ...Helper::getPermissionArg(ModuleEnum::SUBJECT)
        );

        $this->model = $subject;

        $this->defaultRelations = [];
    }

    public function getSubjects(Request $request) {

        //$this->checkPermission(SubjectEnum::VIEW_SUBJECT->value);

        $query = $this->model
            ->with($this->defaultRelations)
            ->withCount([
                'questions',
                'exams',
                'studentSubjects',
            ]);

        // Optional filter: Include soft-deleted items
        if ($request->boolean('include_deleted')) {
            $query->withTrashed();
        }

        // Optional filter: Show ONLY soft-deleted items (trash bin)
        if ($request->boolean('only_deleted')) {
            $query->onlyTrashed();
        }

        return $query->latest()->get();
    }

    function createSubject(Request $request){

        $this->checkPermission(SubjectEnum::CREATE_SUBJECT->value);

        $request->merge([
            'name' => Helper::convertToUpperCase($request->input('name')),
        ]);
        
        $data = $request->validate([
            'name' => [
                'required', 'string', 'max:150',
                Rule::unique("subjects", 'name')->withoutTrashed(),
            ],
        ]);

        return $this->createWithUnique($data, "name", $data['name']);
    }

    function updateSubject(Request $request, int | string $id){
        
        $this->checkPermission(SubjectEnum::EDIT_SUBJECT->value);

        $subject = $this->model->withoutTrashed()->findOrFail($id);

        $request->merge([
            'name' => Helper::convertToUpperCase($request->input('name')),
        ]);

        $data = $request->validate([
            'name' => [
                'string', 'max:100', 
                Rule::unique('subjects', 'name')
                    ->withoutTrashed()
                    ->ignore($subject->id),
            ],
        ]);

        return $this->update($id, $data);
    }

    function deleteSubject(string | int $id): void{
        $this->checkPermission(SubjectEnum::DELETE_SUBJECT->value);

        $subjec = $this->model->findOrFail($id);

        $subjec->delete();
    }
}