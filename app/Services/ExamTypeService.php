<?php

namespace App\Services;

use App\Models\ExamType;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Collection;

class ExamTypeService extends BaseService
{
    public function __construct(
        protected ExamType $examType
    ) {
        $this->model = $examType;

        $this->defaultRelations = [];
    }

    public function getExamTypes(Request $request): Collection {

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
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
        ]);

        return $this->createWithUnique($data, "name", $data['name']);
    }

    public function updateExamType(string | int $id, Request $request): ExamType {

        $examType = $this->model->findOrFail($id);

        $data = $request->validate([
            'name' => [
                'sometimes', 'string', 'max:100',
                Rule::unique('exam_types', 'name')
                    ->withoutTrashed()
                    ->ignore($examType->id),
            ],
        ]);

        $examType->update($data);

        return $examType->fresh();
    }
}