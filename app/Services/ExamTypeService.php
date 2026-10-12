<?php

namespace App\Services;

use App\Enums\ModuleEnum;
use App\Enums\Permissions\ExamTypeEnum;
use App\Models\ExamType;
use App\Utility\Helper;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Collection;

class ExamTypeService extends BaseService
{
    public function __construct(
        protected ExamType $examType
    ) {
        parent::__construct(
            ...Helper::getPermissionArg(ModuleEnum::EXAM_TYPE)
        );
        $this->model = $examType;

        $this->defaultRelations = [];
    }

    public function getExamTypes(Request $request): Collection {

        //$this->checkPermission(ExamTypeEnum::VIEW_EXAM_TYPE->value);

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

    public function createExamType(Request $request): ExamType
    {
        $this->checkPermission(ExamTypeEnum::CREATE_EXAM_TYPE->value);
        
        $request->merge([
            'name' => Helper::convertToUpperCase($request->input('name')),
        ]);

        $data = $request->validate([
            'name' => [
                'required', 'string', 'max:100', 'min:3',
                Rule::unique("exam_types", 'name')->withoutTrashed(),
            ],
        ]);

        return $this->createWithUnique($data, "name", $data['name']);
    }

    public function updateExamType(string | int $id, Request $request): ExamType {

        $this->checkPermission(ExamTypeEnum::EDIT_EXAM_TYPE->value);

        $examType = $this->model->findOrFail($id);

        $request->merge([
            'name' => Helper::convertToUpperCase($request->input('name')),
        ]);

        $data = $request->validate([
            'name' => [
                'sometimes', 'string', 'max:100', 'min:3',
                Rule::unique('exam_types', 'name')
                    ->withoutTrashed()
                    ->ignore($examType->id),
            ],
        ]);

        $examType->update($data);

        return $examType->fresh();
    }

    function deleteExamType(string | int $id): void{
        $this->checkPermission(ExamTypeEnum::DELETE_EXAM_TYPE->value);

        $schoolClass = $this->model->findOrFail($id);

        $schoolClass->delete();
    }
}