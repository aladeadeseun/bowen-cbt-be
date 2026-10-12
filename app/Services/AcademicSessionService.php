<?php

namespace App\Services;

use App\Enums\ModuleEnum;
use App\Enums\Permissions\AcademicSessionEnum;
use App\Models\AcademicSession;
use App\Utility\Helper;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Collection;

class AcademicSessionService extends BaseService
{
    public function __construct(
        protected AcademicSession $academicSession
    ) {
        parent::__construct(
            ...Helper::getPermissionArg(ModuleEnum::ACADEMIC_SESSION)
        );

        $this->model = $academicSession;

        $this->defaultRelations = [];
    }

    public function getSessions(Request $request): Collection {
        //I want to access this from other part of the apps
        //$this->checkPermission(AcademicSessionEnum::VIEW_ACADEMIC_SESSION->value);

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

    public function createSession(Request $request): AcademicSession
    {
        $this->checkPermission(AcademicSessionEnum::CREATE_ACADEMIC_SESSION->value);

        $data = $request->validate([
            'name' => [
                'required', 'string', 'max:100',
                Rule::unique("academic_sessions", 'name')->withoutTrashed(),
            ],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'is_current' => ['boolean'],
        ]);

        //set all previous session as not current
        if($data['is_current']){
            $this->model->update(['is_current' => false]);
        }

        $created =  $this->createWithUnique($data, "name", $data['name']);

        return $created->fresh();
    }

    public function updateSession(
        int $id,
        Request $request
    ): AcademicSession {

        $this->checkPermission(AcademicSessionEnum::EDIT_ACADEMIC_SESSION->value);

        $session = $this->model->findOrFail($id);

        $data = $request->validate([
            'name' => [
                'sometimes', 'string', 'max:100',
                Rule::unique('academic_sessions', 'name')
                    ->withoutTrashed()
                    ->ignore($session->id),
            ],
            'starts_at' => ['sometimes', 'date'],
            'ends_at' => ['sometimes', 'date'],
            'is_current' => ['sometimes', 'boolean'],
        ]);

        //set all previous session as not current
        if($data['is_current']){
            $this->model
            ->whereKeyNot($id)
            ->update(['is_current' => false]);
        }

        $session->update($data);

        return $session->fresh();
    }

    public function setCurrent(int $id): AcademicSession {
        
        $this->checkPermission(AcademicSessionEnum::SET_CURRENT_ACADEMIC_SESSION->value);

        $session = $this->model->findOrFail($id);

        $this->model
            ->whereKeyNot($id)
            ->update(['is_current' => false]);

        $session->update(['is_current' => true,]);

        return $session->fresh();
    }

    function getCurrentAcademicSession(){
        //($this->model)
        return ($this->model)::getCurrentAcademicSession(false);
    }
}