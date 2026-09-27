<?php

namespace App\Services;

use App\Enums\ModuleEnum;
use App\Exception\AppException;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;

abstract class BaseService
{
    protected Model $model;

    protected array $defaultRelations = [];

    function __construct(
        private string $module = ModuleEnum::NONE->value, 
        private array $permObject = [], 
        private string $userType = ''
    ){}

    protected function checkPermission(string $permType, bool $throwError=true){
        
        //I will need this for log later
        request()->attributes->add(["action"=>["module"=>$this->module, "perm"=>$permType]]);

        if(
            User::isAdmin(userType:$this->userType) 
            || 
            (
                isset($this->permObject[$this->module]) 
                && in_array($permType, $this->permObject[$this->module])
            )
        ) return true;

        if($throwError)
            throw new AppException('You are not authorized to access resources.');

        return false;
    }

    public function paginate(
        int $perPage = 20,
        array $relations = []
    ): LengthAwarePaginator {
        $relations = $relations ?: $this->defaultRelations;

        return $this->model
            ->with($relations)
            ->latest()
            ->paginate($perPage);
    }

    public function find(
        int|string $id,
        array $relations = []
    ): Model {
        $relations = $relations ?: $this->defaultRelations;

        return $this->model
            ->with($relations)
            ->findOrFail($id);
    }

    function createWithUnique(array $data, string $fielName, mixed $uniqeFieldValue){
        // Check if the record already exists, including soft-deleted ones
        $existingStep = $this->model->withTrashed()
            ->where($fielName, $uniqeFieldValue)
            ->limit(1)
            ->first();

        if ($existingStep) {
            if ($existingStep->trashed()) {
                // Restore the soft-deleted step and update its payload data
                $existingStep->restore();
                $existingStep->update($data);
            }
            return $existingStep;
        }

        return $this->create($data);
    }

    public function create(array $data): Model
    {
        return $this->model->create($data);
    }

    public function update(
        int|string $id,
        array $data
    ): Model {
        $record = $this->model->findOrFail($id);

        $record->update($data);

        return $record->fresh($this->defaultRelations);
    }

    public function delete(int|string $id): bool
    {
        $record = $this->model->findOrFail($id);

        $record->delete();

        return true;
    }

    protected function getPerPage(Request $request, ?int $max=100): int{
        return min(
            (int) $request->input('per_page', 20),
            $max
        );
    }
}