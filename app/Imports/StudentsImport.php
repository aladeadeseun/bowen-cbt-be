<?php

namespace App\Imports;

use App\Models\Student;
use App\Models\StudentEnrollment;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;

/**
 * Imports students from the template sheet into one department and level for the given session.
 */
class StudentsImport implements SkipsEmptyRows, ToCollection, WithHeadingRow, WithValidation
{
    private int $importCount = 0;

    /** @var array<int> */
    private array $studentIdArray = [];

    public function __construct(
        protected int $sessionId,
        protected int $levelId,
        protected int $departmentId,
    ) {}

    /**
     * Handle the collection of rows from the Excel sheet.
     */
    public function collection(Collection $rows): void
    {
        foreach ($rows as $row) {
            $student = Student::updateOrCreate(
                ['matric_number' => strtoupper(trim((string) $row['matric_number']))],
                [
                    'department_id' => $this->departmentId,
                    'first_name' => $row['first_name'],
                    'middle_name' => $row['middle_name'] ?? null,
                    'last_name' => $row['last_name'],
                    'gender' => strtolower($row['gender']),
                    'phone' => isset($row['phone']) ? (string) $row['phone'] : null,
                    'address' => $row['address'] ?? null,
                    'password' => Hash::make('123456'),
                ]
            );

            StudentEnrollment::firstOrCreate(
                ['student_id' => $student->id],
                [
                    'level_id' => $this->levelId,
                    'status' => 'active',
                    'enrolled_at' => now(),
                    'academic_session_id' => $this->sessionId,
                ]
            );

            $this->studentIdArray[] = $student->id;

            $this->importCount++;
        }
    }

    /**
     * Validation rules for each row in the Excel sheet.
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'matric_number' => ['required', 'max:50', 'unique:students,matric_number'],
            'first_name' => ['required', 'string', 'max:100'],
            'middle_name' => ['nullable', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'gender' => ['required', 'in:male,female,Male,Female,MALE,FEMALE'],
            'phone' => ['nullable', 'regex:/^\+?\d{7,15}$/'],
            'address' => ['nullable', 'string', 'max:300'],
        ];
    }

    public function getImportCount(): int
    {
        return $this->importCount;
    }

    /**
     * @return array<int>
     */
    public function getStudentIdArray(): array
    {
        return $this->studentIdArray;
    }
}
