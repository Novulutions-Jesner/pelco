<?php

namespace App\Imports;

use App\Models\PropertyTypes;
use App\Models\BaseRate;
use App\Models\Rates;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;
use Maatwebsite\Excel\Concerns\SkipsFailures;
use Maatwebsite\Excel\Concerns\SkipsOnFailure;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Concerns\WithChunkReading;

class AdvancesImport implements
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
    protected string $sheetName;

    public function __construct(string $sheetName = 'Unknown Sheet')
    {
        $this->sheetName = $sheetName;
    }

    public function rules(): array
    {
        return [
            'account_no' => ['required'],
            'amount'      => ['required', 'numeric'],
            'balance'      => ['required', 'numeric'],
            'as_of'      => ['required'],
        ];
    }

    public function customValidationMessages(): array
    {
        return [
            'account_no.required' => 'Missing required field: account_no',
            'amount.required'     => 'Missing required field: amount',
            'amount.numeric'      => 'Amount must be numeric.',
            'balance.required'    => 'Missing required field: balance',
            'balance.numeric'     => 'Balance must be numeric.',
            'as_of.required'      => 'Missing required field: as_of',
            'as_of.date'          => 'As of must be a valid date.',
        ];
    }

    public function model(array $row)
    {

        $rowNum = $this->rowCounter++;
        $row = array_map('trim', $row);

        try {
            
            DB::table('advances')->upsert(
                [[
                    'account_no' => $row['account_no'],
                    'amount' => $row['amount'],
                    'balance' => $row['balance'],
                    'isActive' => true,
                    'updated_at' => Carbon::parse($row['as_of'])->format('Y-m-d H:i:s'),
                    'created_at' => Carbon::parse($row['as_of'])->format('Y-m-d H:i:s'),
                ]],
                ['account_no'], 
                ['amount', 'balance', 'isActive', 'updated_at'] 
            );

        } catch (\Exception $e) {
            Log::error('Advances Import: Failed to import row', [
                'sheet' => $this->sheetName,
                'row' => $row,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            $this->skippedRows[] = "Row $rowNum skipped: " . $e->getMessage();
        }

        return null;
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
        return $this->rowCounter - 1;
    }
}
