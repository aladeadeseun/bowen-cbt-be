<?php

namespace App\Services;

use App\Models\Subject;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SubjectService extends BaseService
{
    public function __construct(
        protected Subject $subject
    ) {
        $this->model = $subject;

        $this->defaultRelations = [
            'classSubjects.schoolClass',
        ];
    }

    public function getSubjects(Request $request) {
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

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
        ]);

        return $this->createWithUnique($data, "name", $data['name']);
    }

    function updateSubject(Request $request, int | string $id){
        $subject = $this->model->findOrFail($id);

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
}