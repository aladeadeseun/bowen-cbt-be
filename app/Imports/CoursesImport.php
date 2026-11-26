<?php

namespace App\Imports;

use Maatwebsite\Excel\Concerns\Import;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

/**
 * Reads the course upload sheet into rows keyed by heading.
 * Validation and saving happen in CourseService::importCourses so all rows are checked before any is saved.
 */
class CoursesImport implements Import, SkipsEmptyRows, WithHeadingRow {}
