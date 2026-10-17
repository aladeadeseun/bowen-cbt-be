<?php

namespace App\Exports;

use Illuminate\Database\Eloquent\Collection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\FromCollection;

class ExamResultExport implements WithHeadings, WithMapping, FromCollection
{
    // Accepts an array or collection of exam attempts/results
    public function __construct(protected mixed $data) {}

    /**
     * Provide the raw data source
     */
    public function collection(): Collection
    {
        return $this->data;
    }

    /**
     * Define the spreadsheet header titles (must match count of map)
     */
    public function headings(): array
    {
        return [
            'S/N',
            'Admission number',
            'Full Name',
            'Gender',
            'Score',
            'Total Marks',
            'Percentage (%)',
            'Status',
            'Started At',
            'Submitted At',
            'Status'
        ];
    }

    /**
     * Map each row of data to the columns
     * 
     * @param mixed $row
     * @return array
     */
    public function map($row): array
    {
        static $index = 0;
        $index++;

        $score = floatval(($row->score ?? 0));
        $total_marks = floatval($row->exam->total_marks);
        $percentage = ($score > 0 ? round($score / $total_marks, 2) : 0) * 100;

        $student = $row->student;

        return [
            $index, // S/N
            $student->student_number,
            $student->last_name . ($student->middlename ? (" ".$student->middlename) : " "). $student->first_name,
            $student->gender,
            $score,
            $row->exam->total_marks,
            $percentage . '%',
            $percentage >= 50 ? "Passed" : "Failed",
            $row->started_at?->format('M d, Y @ h:i A'),
            $row->submitted_at?->format('M d, Y @ h:i A'),
            $row->status,
        ];
    }
}