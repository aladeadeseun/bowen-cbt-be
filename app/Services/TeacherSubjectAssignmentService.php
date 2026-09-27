<?php

namespace App\Services;

use App\Models\TeacherSubjectAssignment;
use Illuminate\Http\Request;

class TeacherSubjectAssignmentService extends BaseService
{
    public function __construct(
        protected TeacherSubjectAssignment $assignment
    ) {
        $this->model = $assignment;

        $this->defaultRelations = [];
    }

    public function paginateTeacherAssignments(Request $request) {
        $query = $this->model->with($this->defaultRelations);

        //?int $userId = null,
        //?int $subjectId = null,
        //?int $classId = null

        if ($request->filled('academic_session_id')) {
            $query->where('academic_session_id', $request->academic_session_id);
        }

        if ($request->filled('class_id')) {
            $query->where('class_id', $request->input('class_id'));
        }

        if($request->filled('subject_id')){
            $query->where('class_id', $request->input('class_id'));
        }

        if($request->filled('search')){
            $search = $request->search;
            $query->whereHas("teacherAssignments", function($q) use ($search){
                $q->where("name", 'like', "%".$search."%");
            });
        }

        return $query
            ->latest()
            ->paginate($this->getPerPage($request));
    }

    public function assignTeacher(Request $request): TeacherSubjectAssignment {

        $data = $request->validate([
            'teacher_id' => [
                'required',
                'exists:users,id',
            ],
            'subject_id' => [
                'required',
                'exists:subjects,id',
            ],
            'class_id' => [
                'required',
                'exists:classes,id',
            ],
            //
            'academic_session_id' => [
                'required',
                'exists:academic_sessions,id',
            ],
            'can_create_questions' => [
                'required', 'boolean'
            ],
            'can_edit_questions' => [
                'required', 'boolean'
            ]
        ]);

        $teacherSubjectAss = $this->model->select()->where(
            'subject_id', $data['subject_id'],
            'class_id', $data['class_id'],
            'academic_session_id', $data['academic_session_id']
        );

        if($teacherSubjectAss){
            $teacherSubjectAss->update($data);

            return $teacherSubjectAss;
        }

        return $this->model->create($data);
    }

    function teacherSubjects(Request $request){
        $currentTeacherId = $request->user()->id;

        return $this->model->select()->where("teacher_id", $currentTeacherId)
            ->latest()->paginate($this->getPerPage($request));
    }
}