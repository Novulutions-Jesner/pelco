<?php

namespace App\Imports;

use App\Models\Admin;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Concerns\SkipsFailures;
use Maatwebsite\Excel\Concerns\SkipsOnFailure;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;

class TechnicianAccountImport implements 
    ToModel, 
    WithHeadingRow, 
    WithValidation, 
    SkipsEmptyRows, 
    SkipsOnFailure,
    WithChunkReading
{
    use SkipsFailures;

    protected $skippedRows = [];
    protected $rowCounter = 3;

    public function rules(): array
    {
        return [
            'name' => ['required'],
            'zone_assigned' => ['required'],
            'email' => ['required'],
            'password' => ['required'],
        ];
    }

    public function customValidationMessages(): array
    {
        return [
            'name.required' => 'Name is required.',
            'zone_assigned.required' => 'Assigned zones are required.',
            'email.required' => 'Email is required.',
            'password.required' => 'Password is required.',
        ];
    }

    public function model(array $row)
    {
        $rowNum = $this->rowCounter++;
        $row = array_map('trim', $row);

        try {

            $zones = json_encode(explode(',', $row['zone_assigned']));

            Admin::updateOrCreate(
                ['email' => $row['email']], 
                [
                    'name' => $row['name'],
                    'zones' => $zones,
                    'contact_no' => $row['contact_no'],
                    'email' => $row['email'],
                    'user_type' => 'technician',
                    'password' => bcrypt($row['password'])
                ]
            );
            
        } catch (\Exception $e) {
            Log::error('Import error in Status Codes Sheet', [
                'error' => $e->getMessage(),
                'row'   => $row,
                'trace' => $e->getTraceAsString(),
            ]);

            $this->skippedRows[] = "Row $rowNum skipped: Exception - " . $e->getMessage();
            return null;
        }
    }

    public function headingRow(): int
    {
        return 2;
    }

    public function chunkSize(): int
    {
        return 100;
    }

    public function getSkippedRows()
    {
        return $this->skippedRows;
    }

    public function getRowCounter()
    {
        return $this->rowCounter;
    }
    

}
