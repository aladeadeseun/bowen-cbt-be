<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;

class StudentsTemplateExport implements FromArray, WithHeadings
{
    /**
     * Define the column headings matching your validation rules.
     */
    public function headings(): array
    {
        return [
            'student_number',
            'first_name',
            'middle_name',
            'last_name',
            'gender',
            'phone',
            'address',
        ];
    }

    /**
     * Optional: Provide a sample row so admins know the expected data format.
     */
    public function array(): array
    {
        return [];
    }
}