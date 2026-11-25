<?php

namespace App\Services;

use App\Enums\ModuleEnum;
use App\Enums\Permissions\LevelEnum;
use App\Exception\AppException;
use App\Models\Level;
use App\Utility\Helper;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LevelService extends BaseService
{
    public function __construct(protected Level $level)
    {
        parent::__construct(...Helper::getPermissionArg(ModuleEnum::LEVEL));

        $this->model = $level;
    }

    /**
     * Levels are used as dropdown data across the app, so viewing is not permission-gated.
     */
    public function getLevels(Request $request): Collection
    {
        return $this->model->newQuery()
            ->withCount('courses')
            ->orderBy('sequence_level')
            ->get();
    }

    /**
     * The admin supplies the sequence (1 = 100 Level, 2 = 200 Level ...); the name is derived from it.
     */
    public function createLevel(Request $request): Level
    {
        $this->checkPermission(LevelEnum::CREATE_LEVEL->value);

        $data = $this->validateLevel($request);

        return $this->createWithUnique($data, 'sequence_level', $data['sequence_level'])->loadCount('courses');
    }

    public function updateLevel(Request $request, int|string $id): Level
    {
        $this->checkPermission(LevelEnum::EDIT_LEVEL->value);

        $level = $this->model->findOrFail($id);

        $level->update($this->validateLevel($request, $level->id));

        return $level->fresh()->loadCount('courses');
    }

    public function deleteLevel(int|string $id): void
    {
        $this->checkPermission(LevelEnum::DELETE_LEVEL->value);

        $level = $this->model->withCount(['courses', 'enrollments'])->findOrFail($id);

        if ($level->courses_count > 0 || $level->enrollments_count > 0) {
            throw new AppException('Level still has courses or students and cannot be deleted.');
        }

        $level->delete();
    }

    /**
     * @return array{sequence_level: int, name: string}
     */
    private function validateLevel(Request $request, ?int $ignoreId = null): array
    {
        $data = $request->validate([
            'sequence_level' => [
                'required', 'integer', 'between:1,9',
                Rule::unique('levels', 'sequence_level')->withoutTrashed()->ignore($ignoreId),
            ],
        ], [], ['sequence_level' => 'level']);

        $data['name'] = ($data['sequence_level'] * 100).' Level';

        return $data;
    }
}
