<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

abstract class BaseService
{
    protected Model $model;

    protected array $defaultRelations = [];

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

        return (bool) $record->delete();
    }
}