<?php

namespace App\Imports;

use Maatwebsite\Excel\Concerns\Import;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

/**
 * Reads the question upload sheet into rows keyed by heading.
 * Validation and saving happen in QuestionService::importQuestions so all rows are checked before any is saved.
 */
class QuestionsImport implements Import, SkipsEmptyRows, WithHeadingRow {}
