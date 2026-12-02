<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/**
 * Question upload template: a "questions" sheet to fill in and an "instructions" sheet.
 */
class QuestionsTemplateExport implements Export, WithMultipleSheets
{
    use Exportable;

    public const OPTION_LETTERS = ['a', 'b', 'c', 'd', 'e', 'f'];

    public const HEADINGS = ['question', 'option_a', 'option_b', 'option_c', 'option_d', 'option_e', 'option_f', 'correct', 'topic'];

    public function sheets(): array
    {
        return [
            new TemplateSheet('questions', self::HEADINGS, [
                ['Which bone is the longest in the human body?', 'Humerus', 'Femur', 'Tibia', 'Fibula', '', '', 'B', 'Skeletal System'],
            ]),
            new TemplateSheet('instructions', ['column', 'what to enter'], [
                ['question', 'The question text. Plain text only; add images or formatting later by editing the question.'],
                ['option_a to option_f', 'At least two options. Leave unused options empty.'],
                ['correct', 'The letter of the one correct option: A, B, C, D, E or F.'],
                ['topic', 'Optional. The topic within the course, e.g. Skeletal System. Use the same spelling for questions on the same topic so they can be selected together when setting an exam.'],
                ['', 'All questions are added to the course you pick when uploading.'],
                ['', 'Questions already in that course\'s bank are skipped, not duplicated.'],
                ['', 'Delete the sample row in the questions sheet before uploading.'],
            ]),
        ];
    }
}
