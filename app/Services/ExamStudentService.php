<?php

namespace App\Services;

use App\Enums\ModuleEnum;
use App\Enums\Permissions\ExamEnum;
use App\Enums\StudentEnrollmentEnum;
use App\Exception\AppException;
use App\Exception\ImportException;
use App\Exports\ExamStudentsTemplateExport;
use App\Imports\ExamStudentsImport;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\StudentEnrollment;
use App\Utility\Helper;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Admins add students to an exam (no self-registration). The exam is for one course in one session,
 * so the list is scoped to that exam's session and semester. Only students active in that session can be added.
 */
class ExamStudentService extends BaseService
{
    private const ENROLLMENT_RELATIONS = [
        'student:id,first_name,last_name,middle_name,matric_number,photo,department_id',
        'student.department:id,name,code',
        'level:id,name,sequence_level',
    ];

    public function __construct(protected Exam $exam)
    {
        parent::__construct(...Helper::getPermissionArg(ModuleEnum::EXAM));

        $this->model = $exam;
    }

    /** Session enrollments of the students added to the exam. */
    public function getExamStudents(int|string $examId): Collection
    {
        $this->checkPermission(ExamEnum::ADD_STUDENT->value);

        $exam = $this->findExam($examId);

        return StudentEnrollment::query()
            ->with(self::ENROLLMENT_RELATIONS)
            ->where('academic_session_id', $exam->academic_session_id)
            ->whereIn('student_id', $exam->students()->select('students.id'))
            ->select('student_enrollments.*')
            ->selectRaw('exists(select 1 from exam_attempts where exam_attempts.exam_id = ? and exam_attempts.student_id = student_enrollments.student_id) as has_attempted', [$exam->id])
            ->get()
            ->each(fn (StudentEnrollment $e) => $e->has_attempted = (bool) $e->has_attempted);
    }

    /**
     * Active students in the exam's session not yet on the exam.
     * Without `search`: students in the course's level and departments (pre-ticked on the FE).
     * With `search`: any student matching matric number or name, for carry-overs and other departments.
     */
    public function getCandidates(Request $request, int|string $examId): Collection
    {
        $this->checkPermission(ExamEnum::ADD_STUDENT->value);

        $exam = $this->findExam($examId);
        $exam->load('course:id,level_id', 'course.departments:id');

        $query = $this->activeEnrollments($exam)
            ->with(self::ENROLLMENT_RELATIONS)
            ->whereNotIn('student_id', $exam->students()->select('students.id'));

        $search = trim((string) $request->input('search'));

        if ($search !== '') {
            $query->whereHas('student', fn (Builder $q) => $q
                ->where('matric_number', 'like', "%{$search}%")
                ->orWhere('first_name', 'like', "%{$search}%")
                ->orWhere('last_name', 'like', "%{$search}%"))
                ->limit(50);
        } else {
            $query->where('level_id', $exam->course->level_id)
                ->whereHas('student', fn (Builder $q) => $q->whereIn('department_id', $exam->course->departments->pluck('id')));
        }

        return $query->get();
    }

    /**
     * Adds the selected enrollments' students to the exam.
     *
     * @return array{added: int}
     */
    public function addStudents(Request $request, int|string $examId): array
    {
        $this->checkPermission(ExamEnum::ADD_STUDENT->value);

        $exam = $this->findExam($examId);
        $this->ensureNotEnded($exam);

        $validated = $request->validate([
            'enrollment_ids' => ['required', 'array', 'min:1'],
            'enrollment_ids.*' => ['integer', 'distinct'],
        ]);

        $studentIds = $this->activeEnrollments($exam)->whereIn('id', $validated['enrollment_ids'])->pluck('student_id');

        return ['added' => $this->attach($exam, $studentIds->all())];
    }

    /**
     * Adds every active student in the given level and departments. Covers a course shared by several departments in one action.
     *
     * @return array{added: int, already_added: int}
     */
    public function addStudentsByGroup(Request $request, int|string $examId): array
    {
        $this->checkPermission(ExamEnum::ADD_STUDENT->value);

        $exam = $this->findExam($examId);
        $this->ensureNotEnded($exam);

        $validated = $request->validate([
            'level_id' => ['required', 'integer', 'exists:levels,id'],
            'department_ids' => ['required', 'array', 'min:1'],
            'department_ids.*' => ['integer', 'distinct', 'exists:departments,id'],
        ]);

        $studentIds = $this->activeEnrollments($exam)
            ->where('level_id', $validated['level_id'])
            ->whereHas('student', fn (Builder $q) => $q->whereIn('department_id', $validated['department_ids']))
            ->pluck('student_id');

        if ($studentIds->isEmpty()) {
            throw new AppException('No active student was found in the selected level and department(s) for this exam\'s session.');
        }

        $added = $this->attach($exam, $studentIds->all());

        return ['added' => $added, 'already_added' => $studentIds->count() - $added];
    }

    /**
     * Removes students (by enrollment id) from the exam.
     *
     * @return array{removed: int}
     */
    public function removeStudents(Request $request, int|string $examId): array
    {
        $this->checkPermission(ExamEnum::ADD_STUDENT->value);

        $exam = $this->findExam($examId);

        $validated = $request->validate([
            'enrollment_ids' => ['required', 'array', 'min:1'],
            'enrollment_ids.*' => ['integer'],
        ]);

        $studentIds = StudentEnrollment::whereIn('id', $validated['enrollment_ids'])
            ->where('academic_session_id', $exam->academic_session_id)
            ->pluck('student_id');

        // a student who has attempted the exam keeps their place so the attempt and result stay linked to the exam
        $attempted = ExamAttempt::where('exam_id', $exam->id)
            ->whereIn('student_id', $studentIds)
            ->join('students', 'students.id', '=', 'exam_attempts.student_id')
            ->distinct()
            ->pluck('students.matric_number');

        if ($attempted->isNotEmpty()) {
            throw new AppException('These students have already attempted this exam and cannot be removed: '.$attempted->implode(', ').'.');
        }

        return ['removed' => $exam->students()->detach($studentIds->all())];
    }

    public function downloadTemplate(): BinaryFileResponse
    {
        $this->checkPermission(ExamEnum::ADD_STUDENT->value);

        return Excel::download(new ExamStudentsTemplateExport, 'exam_students_template.xlsx');
    }

    /**
     * Adds students from an Excel sheet of matric numbers. Every row is checked first; nothing is saved
     * if any row is invalid. Students already on the exam are skipped.
     *
     * @return array{added: int, skipped: int}
     */
    public function importStudents(Request $request, int|string $examId): array
    {
        $this->checkPermission(ExamEnum::ADD_STUDENT->value);

        $exam = $this->findExam($examId);
        $this->ensureNotEnded($exam);

        $request->validate(['file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:5120']]);

        $rows = Excel::toCollection(new ExamStudentsImport, $request->file('file'))->first() ?? collect();

        if ($rows->isEmpty()) {
            throw new AppException('The uploaded file has no student rows.');
        }

        if (! array_key_exists('matric_number', $rows->first()->toArray())) {
            throw new AppException('The file is missing the matric_number column. Download a new template.');
        }

        $matrics = $rows->map(fn ($r) => strtoupper(trim((string) $r['matric_number'])))->filter()->unique();

        $studentIds = $this->activeEnrollments($exam)
            ->join('students', 'students.id', '=', 'student_enrollments.student_id')
            ->whereIn('students.matric_number', $matrics)
            ->pluck('student_enrollments.student_id', 'students.matric_number')
            ->mapWithKeys(fn ($id, $matric) => [strtoupper($matric) => $id]);

        $errors = [];
        $ids = [];

        foreach ($rows as $index => $row) {
            $rowNumber = $index + 2;
            $matric = strtoupper(trim((string) $row['matric_number']));

            if ($matric === '') {
                $errors['row'.count($errors)] = ["Row {$rowNumber} (matric number is required)"];
            } elseif (! $studentIds->has($matric)) {
                $errors['row'.count($errors)] = ["Row {$rowNumber} (no active student with matric number {$matric} in this exam's session)"];
            } else {
                $ids[$studentIds->get($matric)] = true;
            }

            if (count($errors) >= 10) {
                break;
            }
        }

        if ($errors !== []) {
            throw new ImportException(msg: 'The Excel file contains validation errors. No student was added.', errors: $errors, importedCount: 0);
        }

        $added = $this->attach($exam, array_keys($ids));

        return ['added' => $added, 'skipped' => count($ids) - $added];
    }

    /** @param  array<int>  $studentIds */
    private function attach(Exam $exam, array $studentIds): int
    {
        return DB::transaction(fn () => count($exam->students()->syncWithoutDetaching($studentIds)['attached']));
    }

    /** Students cannot be added once the exam's end time has passed; extending the end time allows it again. */
    private function ensureNotEnded(Exam $exam): void
    {
        if (now()->greaterThan($exam->ends_at)) {
            throw new AppException('This exam has ended, so students can no longer be added. Extend the exam end date to add students.');
        }
    }

    private function findExam(int|string $examId): Exam
    {
        Helper::isNumeric($examId);

        return $this->model->newQuery()->findOrFail($examId);
    }

    private function activeEnrollments(Exam $exam): Builder
    {
        return StudentEnrollment::query()
            ->where('academic_session_id', $exam->academic_session_id)
            ->where('status', StudentEnrollmentEnum::ACTIVE->value);
    }
}
