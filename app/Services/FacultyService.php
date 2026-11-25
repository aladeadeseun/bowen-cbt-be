<?php

namespace App\Services;

use App\Enums\ModuleEnum;
use App\Enums\Permissions\FacultyEnum;
use App\Exception\AppException;
use App\Models\Faculty;
use App\Utility\Helper;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class FacultyService extends BaseService
{
    public function __construct(protected Faculty $faculty)
    {
        parent::__construct(...Helper::getPermissionArg(ModuleEnum::FACULTY));

        $this->model = $faculty;
    }

    /**
     * Faculties are used as dropdown data across the app, so viewing is not permission-gated.
     */
    public function getFaculties(Request $request): Collection
    {
        $query = $this->model->newQuery()->withCount('departments');

        if ($request->boolean('only_deleted')) {
            $query->onlyTrashed();
        }

        return $query->orderBy('name')->get();
    }

    public function createFaculty(Request $request): Faculty
    {
        $this->checkPermission(FacultyEnum::CREATE_FACULTY->value);

        $data = $this->validateFaculty($request);

        return $this->createWithUnique($data, 'code', $data['code'])->loadCount('departments');
    }

    public function updateFaculty(Request $request, int|string $id): Faculty
    {
        $this->checkPermission(FacultyEnum::EDIT_FACULTY->value);

        $faculty = $this->model->findOrFail($id);

        $faculty->update($this->validateFaculty($request, $faculty->id));

        return $faculty->fresh()->loadCount('departments');
    }

    public function deleteFaculty(int|string $id): void
    {
        $this->checkPermission(FacultyEnum::DELETE_FACULTY->value);

        $faculty = $this->model->withCount('departments')->findOrFail($id);

        if ($faculty->departments_count > 0) {
            throw new AppException('Faculty still has departments. Move or delete them first.');
        }

        $faculty->delete();
    }

    /**
     * @return array{name: string, code: string}
     */
    private function validateFaculty(Request $request, ?int $ignoreId = null): array
    {
        $request->merge([
            'name' => Helper::convertToUpperCase($request->input('name')),
            'code' => Helper::convertToUpperCase($request->input('code')),
        ]);

        return $request->validate([
            'name' => ['required', 'string', 'max:150', Rule::unique('faculties', 'name')->ignore($ignoreId)],
            'code' => ['required', 'string', 'max:20', 'alpha_num', Rule::unique('faculties', 'code')->withoutTrashed()->ignore($ignoreId)],
        ]);
    }
}
