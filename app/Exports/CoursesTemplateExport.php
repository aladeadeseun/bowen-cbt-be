<?php

namespace App\Exports;

use App\Enums\SemesterTypeEnum;
use App\Models\Department;
use App\Models\Level;
use App\Models\Semester;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/**
 * Course upload template: a "courses" sheet to fill in, plus reference sheets
 * listing the valid level names, semester names and department codes.
 */
class CoursesTemplateExport implements Export, WithMultipleSheets
{
    use Exportable;

    public const HEADINGS = ['code', 'title', 'level', 'semester', 'units', 'department_codes'];

    public function sheets(): array
    {
        $levels = Level::orderBy('sequence_level')->pluck('name')->map(fn ($n) => [$n])->all();

        $semesters = Semester::where('type', SemesterTypeEnum::REGULAR->value)->orderBy('sequence')->pluck('name')->map(fn ($n) => [$n])->all();

        $departments = Department::with('faculty:id,name')->orderBy('code')->get()
            ->map(fn (Department $d) => [$d->code, $d->name, $d->faculty?->name])->all();

        return [
            new TemplateSheet('courses', self::HEADINGS, [
                ['ANA 201', 'GROSS ANATOMY I', $levels[0][0] ?? '200 Level', $semesters[0][0] ?? 'FIRST SEMESTER', '3', $departments[0][0] ?? 'ANA'],
            ]),
            new TemplateSheet('instructions', ['column', 'what to enter'], [
                ['code', 'Course code such as GST 111, ANA: 201 or BUI-LIB 101. An existing code updates that course.'],
                ['title', 'Course title.'],
                ['level', 'Level name exactly as on the "levels" sheet.'],
                ['semester', 'Semester name exactly as on the "semesters" sheet.'],
                ['units', 'Credit units, 0 to 20.'],
                ['department_codes', 'One or more department codes from the "departments" sheet, separated by commas, e.g. ANA, PHS.'],
                ['', 'Delete the sample row in the courses sheet before uploading.'],
            ]),
            new TemplateSheet('levels', ['level'], $levels),
            new TemplateSheet('semesters', ['semester'], $semesters),
            new TemplateSheet('departments', ['department_code', 'department_name', 'faculty'], $departments),
        ];
    }
}
