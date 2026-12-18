<?php

namespace App\Services;

use App\Enums\ModuleEnum;
use App\Enums\Permissions\SemesterEnum;
use App\Enums\SemesterTypeEnum;
use App\Exception\AppException;
use App\Exception\ValidationBagsException;
use App\Models\AcademicSession;
use App\Models\Semester;
use App\Utility\Helper;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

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
            ->withCount(['courses', 'exams'])
            ->orderBy('sequence')
            ->get();
    }

    public function createSemester(Request $request): Semester
    {
        $this->checkPermission(SemesterEnum::CREATE_SEMESTER->value);

        $data = $this->validateSemester($request);

        return $this->createWithUnique($data, 'sequence', $data['sequence'])->loadCount(['courses', 'exams']);
    }

    public function updateSemester(Request $request, int|string $id): Semester
    {
        $this->checkPermission(SemesterEnum::EDIT_SEMESTER->value);

        $semester = $this->model->withCount(['courses', 'exams'])->findOrFail($id);

        $data = $this->validateSemester($request, $semester->id);

        if ($data['type'] !== $semester->type->value) {
            // courses belong to regular semesters only, and existing exams were checked against the old type
            if ($semester->courses_count > 0 || $semester->exams_count > 0) {
                throw new ValidationBagsException('Semester update error.', [
                    'type' => ['The type cannot be changed while the semester has courses or exams.'],
                ]);
            }
        }

        $semester->update($data);

        return $semester->fresh()->loadCount(['courses', 'exams']);
    }

    public function deleteSemester(int|string $id): void
    {
        $this->checkPermission(SemesterEnum::DELETE_SEMESTER->value);

        $semester = $this->model->withCount(['courses', 'exams'])->findOrFail($id);

        $isCurrent = AcademicSession::where('current_semester_id', $semester->id)->exists();

        if ($semester->courses_count > 0 || $semester->exams_count > 0 || $isCurrent) {
            throw new AppException('Semester still has courses or exams, or is the current semester of a session, and cannot be deleted.');
        }

        $semester->delete();
    }

    /**
     * @return array{name: string, sequence: int, type: string}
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
            'type' => ['required', new Enum(SemesterTypeEnum::class)],
        ], [], ['sequence' => 'order']);
    }
}
