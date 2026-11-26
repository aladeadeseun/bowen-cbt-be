<?php

namespace App\Services;

use App\Enums\ModuleEnum;
use App\Enums\Permissions\SemesterEnum;
use App\Exception\AppException;
use App\Models\AcademicSession;
use App\Models\Semester;
use App\Utility\Helper;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SemesterService extends BaseService
{
    public function __construct(protected Semester $semester)
    {
        parent::__construct(...Helper::getPermissionArg(ModuleEnum::SEMESTER));

        $this->model = $semester;
    }

    /**
     * Semesters are used as dropdown data across the app, so viewing is not permission-gated.
     */
    public function getSemesters(Request $request): Collection
    {
        return $this->model->newQuery()
            ->withCount('courses')
            ->orderBy('sequence')
            ->get();
    }

    public function createSemester(Request $request): Semester
    {
        $this->checkPermission(SemesterEnum::CREATE_SEMESTER->value);

        $data = $this->validateSemester($request);

        return $this->createWithUnique($data, 'sequence', $data['sequence'])->loadCount('courses');
    }

    public function updateSemester(Request $request, int|string $id): Semester
    {
        $this->checkPermission(SemesterEnum::EDIT_SEMESTER->value);

        $semester = $this->model->findOrFail($id);

        $semester->update($this->validateSemester($request, $semester->id));

        return $semester->fresh()->loadCount('courses');
    }

    public function deleteSemester(int|string $id): void
    {
        $this->checkPermission(SemesterEnum::DELETE_SEMESTER->value);

        $semester = $this->model->withCount('courses')->findOrFail($id);

        $isCurrent = AcademicSession::where('current_semester_id', $semester->id)->exists();

        if ($semester->courses_count > 0 || $isCurrent) {
            throw new AppException('Semester still has courses or is the current semester of a session and cannot be deleted.');
        }

        $semester->delete();
    }

    /**
     * @return array{name: string, sequence: int}
     */
    private function validateSemester(Request $request, ?int $ignoreId = null): array
    {
        $request->merge(['name' => Helper::convertToUpperCase($request->input('name'))]);

        return $request->validate([
            'name' => [
                'required', 'string', 'max:50',
                Rule::unique('semesters', 'name')->withoutTrashed()->ignore($ignoreId),
            ],
            'sequence' => [
                'required', 'integer', 'between:1,9',
                Rule::unique('semesters', 'sequence')->withoutTrashed()->ignore($ignoreId),
            ],
        ], [], ['sequence' => 'order']);
    }
}
