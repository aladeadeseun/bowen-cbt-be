<?php

namespace App\Services;

use App\Enums\ModuleEnum;
use App\Enums\Permissions\DepartmentEnum;
use App\Exception\AppException;
use App\Models\Department;
use App\Utility\Helper;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DepartmentService extends BaseService
{
    public function __construct(protected Department $department)
    {
        parent::__construct(...Helper::getPermissionArg(ModuleEnum::DEPARTMENT));

        $this->model = $department;

        $this->defaultRelations = ['faculty:id,name,code'];
    }

    /**
     * Departments are used as dropdown data across the app, so viewing is not permission-gated.
     * Optional filter: faculty_id.
     */
    public function getDepartments(Request $request): Collection
    {
        $query = $this->model->newQuery()
            ->with($this->defaultRelations)
            ->withCount(['students', 'courses']);

        if ($request->filled('faculty_id')) {
            $query->where('faculty_id', $request->integer('faculty_id'));
        }

        return $query->orderBy('name')->get();
    }

    public function createDepartment(Request $request): Department
    {
        $this->checkPermission(DepartmentEnum::CREATE_DEPARTMENT->value);

        $data = $this->validateDepartment($request);

        return $this->createWithUnique($data, 'code', $data['code'])
            ->load($this->defaultRelations)
            ->loadCount(['students', 'courses']);
    }

    public function updateDepartment(Request $request, int|string $id): Department
    {
        $this->checkPermission(DepartmentEnum::EDIT_DEPARTMENT->value);

        $department = $this->model->findOrFail($id);

        $department->update($this->validateDepartment($request, $department->id));

        return $department->fresh()
            ->load($this->defaultRelations)
            ->loadCount(['students', 'courses']);
    }

    public function deleteDepartment(int|string $id): void
    {
        $this->checkPermission(DepartmentEnum::DELETE_DEPARTMENT->value);

        $department = $this->model->withCount(['students', 'courses'])->findOrFail($id);

        if ($department->students_count > 0 || $department->courses_count > 0) {
            throw new AppException('Department still has students or courses and cannot be deleted.');
        }

        $department->delete();
    }

    /**
     * @return array{faculty_id: int, name: string, code: string}
     */
    private function validateDepartment(Request $request, ?int $ignoreId = null): array
    {
        $request->merge([
            'name' => Helper::convertToUpperCase($request->input('name')),
            'code' => Helper::convertToUpperCase($request->input('code')),
        ]);

        return $request->validate([
            'faculty_id' => ['required', 'integer', Rule::exists('faculties', 'id')->withoutTrashed()],
            'name' => [
                'required', 'string', 'max:150',
                Rule::unique('departments', 'name')
                    ->where('faculty_id', $request->input('faculty_id'))
                    ->ignore($ignoreId),
            ],
            'code' => ['required', 'string', 'max:20', 'alpha_num', Rule::unique('departments', 'code')->withoutTrashed()->ignore($ignoreId)],
        ], [], ['faculty_id' => 'faculty']);
    }
}
