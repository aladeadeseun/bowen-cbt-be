<?php

namespace App\Imports;

use App\Models\Student;
use App\Models\StudentEnrollment;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Concerns\ToCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;

use function Illuminate\Support\now;

class StudentsImport implements ToCollection, WithHeadingRow, WithValidation, SkipsEmptyRows
{
    protected int $sessionId;
    protected int $classId;

    private $importCount = 0;

    private $studentIdArray = [];

    public function __construct(int $sessionId, int $classId)
    {
        $this->sessionId = $sessionId;
        $this->classId = $classId;
    }

    /**
     * Handle the collection of rows from the Excel sheet.
     */
    public function collection(Collection $rows) : void
    {
        foreach ($rows as $row) {
            // 1. Create or update the core student record
            $student = Student::updateOrCreate(
                ['student_number' => $row['student_number']],
                [
                    'first_name'  => $row['first_name'],
                    'middle_name' => $row['middle_name'] ?? null,
                    'last_name'   => $row['last_name'],
                    'gender'      => strtolower($row['gender']),
                    'phone'       => $row['phone'] ?? null,
                    'address'     => $row['address'] ?? null,
                ]
            );

            // 2. Automatically bind the student to the selected Class and Session
            StudentEnrollment::firstOrCreate(
                [
                    'student_id'            => $student->id,
                ],
                [
                    'class_id'              => $this->classId,
                    'status'                => 'active',
                    'enrolled_at'           => now(),
                    'academic_session_id'   => $this->sessionId,
                    'password'              => Hash::make("123456")
                ]
            );

            $this->studentIdArray[] = $student->id;

            ++$this->importCount;
        }
    }

    /**
     * Validation rules for each row in the Excel sheet.
     */
    public function rules(): array
    {
        return [
            'student_number' => ['required', 'string', 'max:50', 'unique:students,student_number'],
            'first_name'     => ['required', 'string', 'max:100'],
            'middle_name'    => ['nullable', 'string', 'max:100'],
            'last_name'      => ['required', 'string', 'max:100'],
            'gender'         => ['required', 'in:male,female,Male,Female'],
            'phone'          => ['nullable', 'string', 'max:30'],
            'address'        => ['nullable', 'string', 'max:300'],
        ];
    }

    function getImportCount(){
        return $this->importCount;
    }

    function getStudentIdArray(): array{
        return $this->studentIdArray;
    }
}
