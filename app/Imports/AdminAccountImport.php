<?php

namespace App\Imports;

use App\Models\Admin;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;
use Maatwebsite\Excel\Concerns\SkipsFailures;
use Maatwebsite\Excel\Concerns\SkipsOnFailure;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Concerns\WithChunkReading;

class AdminAccountImport implements 
    ToModel, 
    WithHeadingRow, 
    WithValidation, 
    SkipsEmptyRows, 
    SkipsOnFailure,
    WithChunkReading
{
    use SkipsFailures;

    protected array $skippedRows = [];
    protected int $rowCounter = 3;

    public function rules(): array
    {
        return [
            'name'     => ['required'],
            'role'     => ['required', 'in:admin,cashier'],
            'email'    => ['required', 'email'],
            'password' => ['required'],
        ];
    }

    public function customValidationMessages(): array
    {
        return [
            'name.required'     => 'Please provide a name.',
            'role.required'     => 'Please specify a role.',
            'role.in'           => 'Role must be either admin or cashier.',
            'email.required'    => 'Please provide an email address.',
            'email.email'       => 'Email must be a valid email address.',
            'password.required' => 'Please provide a password.',
        ];
    }

    public function model(array $row)
    {
        $rowNum = $this->rowCounter++;
        $row = array_map('trim', $row);

        try {
            Admin::updateOrCreate(
                ['email' => $row['email']],
                [
                    'name'      => $row['name'],
                    'email'     => $row['email'],
                    'user_type' => $row['role'],
                    'password'  => bcrypt($row['password']),
                ]
            );
        } catch (\Exception $e) {
            Log::error('AdminAccountImport: Failed to import row', [
                'row_number' => $rowNum,
                'row_data'   => $row,
                'error'      => $e->getMessage(),
            ]);

            $this->skippedRows[] = "Row $rowNum skipped: " . $e->getMessage();
            return null;
        }

        return null;
    }

    public function headingRow(): int
    {
        return 2;
    }

    public function chunkSize(): int
    {
        return 100;
    }

    public function getSkippedRows(): array
    {
        return $this->skippedRows;
    }

    public function getRowCounter(): int
    {
        return $this->rowCounter;
    }
}
