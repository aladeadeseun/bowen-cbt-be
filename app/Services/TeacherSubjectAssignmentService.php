<?php

namespace App\Services;

use App\Enums\ModuleEnum;
use App\Enums\Permissions\TeacherEnum;
use App\Enums\UserType;
use App\Models\TeacherSubjectAssignment;
use App\Models\User;
use App\Utility\Helper;
use Illuminate\Http\Request;

class TeacherSubjectAssignmentService extends BaseService
{
    public function __construct(
        protected TeacherSubjectAssignment $assignment
    ) {

        parent::__construct(...Helper::getPermissionArg(ModuleEnum::TEACHER));

        $this->model = $assignment;

        $this->defaultRelations = [
            "subject:id,name",
            "class:id,name",
            "teacher:id,name"
        ];
    }

    public function paginateTeacherAssignments(Request $request) {
        
        $this->checkPermission(TeacherEnum::VIEW_TEACHER->value);

        $query = $this->model->with($this->defaultRelations);

        //?int $userId = null,
        //?int $subjectId = null,
        //?int $classId = null

        // if ($request->filled('academic_session_id')) {
        //     $query->where('academic_session_id', $request->academic_session_id);
        // }

        if ($request->filled('class_id')) {
            $query->where('class_id', $request->input('class_id'));
        }

        if($request->filled('subject_id')){
            $query->where('class_id', $request->input('class_id'));
        }

        if($request->filled('search')){
            $search = $request->search;
            $query->whereHas("teacher", function($q) use ($search){
                $q->where("name", 'like', "%".$search."%");
            });
        }

        return $query
            ->latest()
            ->paginate($this->getPerPage($request));
    }

    public function assignTeacher(Request $request): TeacherSubjectAssignment {

        $this->checkPermission(TeacherEnum::ASSIGN_TEACHER->value);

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
            // 'academic_session_id' => [
            //     'required',
            //     'exists:academic_sessions,id',
            // ],
            'can_create_questions' => [
                'required', 'boolean'
            ],
            'can_edit_questions' => [
                'required', 'boolean'
            ]
        ]);

        $teacherSubjectAss = $this->model->select()->where(
            'subject_id', $data['subject_id']
            //'academic_session_id', $data['academic_session_id']
        )->where(
            'class_id', $data['class_id']
        )->limit(1)->first();

        if($teacherSubjectAss){
            $teacherSubjectAss->update($data);
        }else{
            $teacherSubjectAss = $this->model->create($data);
        }

        //return 
        return $this->model->with($this->defaultRelations)->find($teacherSubjectAss->id);
    }

    function teacherSubjects(Request $request){
        $currentTeacherId = $request->user()->id;

        return $this->model->select()->where("teacher_id", $currentTeacherId)
            ->latest();
    }

    function getAllStaffTeacher(){
        if($this->checkPermission(TeacherEnum::ASSIGN_TEACHER->value, false))
            return User::select("name", "id")->where("user_type", "<>", UserType::ADMIN)->where("is_active", true)->get();
        return [];
    }
}