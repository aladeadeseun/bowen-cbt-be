<?php

namespace App\Services;

use App\Models\SchoolClass;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SchoolClassService extends BaseService
{
    public function __construct(
        protected SchoolClass $schoolClass
    ) {
        $this->model = $schoolClass;

        $this->defaultRelations = [
            'enrollments.student',
            'classSubjects.subject',
        ];
    }

    public function getClasses(Request $request) {
        return $this->model
            ->with([
                'classSubjects.subject',
            ])
            ->withCount('enrollments')
            ->orderBy('level_order')
            ->paginate($this->getPerPage($request));
    }

    function createClass(Request $request): SchoolClass{
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            //'section' => ['required', 'in:JSS,SS'],
            //'level_order' => ['required', 'integer', 'between:1,6'],
        ]);

        $this->createWithUnique($data, "name", $data['name']);

        return $this->create($data);
    }

    function updateClass(Request $request, string | int $id): SchoolClass{
        $schoolClass = $this->model->findOrFail($id);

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
}