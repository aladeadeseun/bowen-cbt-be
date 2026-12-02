<?php

namespace App\Imports;

use Maatwebsite\Excel\Concerns\Import;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

/**
 * Reads the exam student sheet (matric_number) into rows keyed by heading.
 * Validation and saving happen in ExamStudentService::importStudents.
 */
class ExamStudentsImport implements Import, SkipsEmptyRows, WithHeadingRow {}
