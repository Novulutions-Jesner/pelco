<?php

namespace App\Imports;

use App\Models\User;
use App\Models\UserAccounts;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;
use Maatwebsite\Excel\Concerns\SkipsFailures;
use Maatwebsite\Excel\Concerns\SkipsOnFailure;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Concerns\WithChunkReading;

class ConcessionaireImport implements 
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
            'zone' => ['required'],
            'name' => ['required'],
            'account_no' => [
                function ($attribute, $value, $fail) {
                    if (empty($value)) {
                        $fail("Missing required field: account no.");
                        return;
                    }

                    if (DB::table('concessioner_accounts')->where('account_no', $value)->exists()) {
                        $fail("Account no `{$value}` has already been taken.");
                    }
                },
            ],
        ];
    }

    public function customValidationMessages(): array
    {
        return [
            'zone.required' => 'Missing required field: zone.',
            'name.required' => 'Missing required field: name.',
        ];
    }

    public function model(array $row)
    {
        $rowNum = $this->rowCounter++;
        $row = array_map('trim', $row);

        try {
            $user = User::create([
                'name'       => $row['name'],
                'contact_no' => $row['contact_no'] ?? null,
            ]);

            if ($user) {
                UserAccounts::create([
                    'user_id'         => $user->id,
                    'zone'            => $row['zone'] ?? null,
                    'account_no'      => $row['account_no'] ?? null,
                    'address'         => $row['address'] ?? null,
                    'property_type'   => $this->getPropertyType($row['rate_code'] ?? null),
                    'rate_code'       => $row['rate_code'] ?? null,
                    'status'          => $row['status'] ?? null,
                    'meter_brand'     => $row['meter_brand'] ?? null,
                    'meter_serial_no' => $row['meter_serial_no'] ?? null,
                    'sc_no'           => $row['sc_no'] ?? null,
                    'date_connected'  => $this->formatDate($row['date_connected'] ?? null),
                    'sequence_no'     => $row['sequence_no'] ?? null,
                ]);
            }

        } catch (\Exception $e) {
            Log::error('ConcessionaireImport: Row import failed.', [
                'row_number' => $rowNum,
                'row_data'   => $row,
                'error'      => $e->getMessage(),
            ]);

            $this->skippedRows[] = "Row $rowNum skipped: " . $e->getMessage();
        }

        return null;
    }

    protected function formatDate(?string $date): ?string
    {
        if (empty($date)) {
            return null;
        }

        try {
            return \Carbon\Carbon::parse($date)->format('Y-m-d');
        } catch (\Exception $e) {
            return null;
        }
    }

    protected function getPropertyType($rateCode): ?int
    {
        return match((int) $rateCode) {
            12 => 1,
            13 => 2,
            15 => 3,
            16 => 4,
            19 => 5,
            22 => 6,
            32 => 7,
            34 => 8,
            37 => 9,
            38 => 10,
            42 => 11,
            63 => 12,
            64 => 13,
            67 => 14,
            default => null,
        };
    }

    public function headingRow(): int
    {
        return 2;
    }

    public function chunkSize(): int
    {
        return 1000;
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
