<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/**
 * Exam student template: one matric number per row, for carry-overs, electives and any student
 * the department/level option does not cover.
 */
class ExamStudentsTemplateExport implements Export, WithMultipleSheets
{
    use Exportable;

    public const HEADINGS = ['matric_number'];

    public function sheets(): array
    {
        return [
            new TemplateSheet('students', self::HEADINGS, [['MMC/22/0001']]),
            new TemplateSheet('instructions', ['column', 'what to enter'], [
                ['matric_number', 'The student\'s matric number, one per row. The student must be active in the exam\'s academic session.'],
                ['', 'Students already added to the exam are skipped.'],
                ['', 'Delete the sample row in the students sheet before uploading.'],
            ]),
        ];
    }
}
