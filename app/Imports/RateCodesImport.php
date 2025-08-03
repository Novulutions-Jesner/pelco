<?php

namespace App\Imports;

use App\Models\PropertyTypes;
use App\Models\BaseRate;
use App\Models\Rates;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;
use Maatwebsite\Excel\Concerns\SkipsFailures;
use Maatwebsite\Excel\Concerns\SkipsOnFailure;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Concerns\WithChunkReading;

class RateCodesImport implements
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
            'rate_code' => ['required'],
            'name'      => ['required'],
            'rate'      => ['required', 'numeric'],
            '0_10'      => ['required', 'numeric'],
            '11_20'     => ['required', 'numeric'],
            '21_30'     => ['required', 'numeric'],
            '31_40'     => ['required', 'numeric'],
            '41_50'     => ['required', 'numeric'],
            '51_60'     => ['required', 'numeric'],
        ];
    }

    public function customValidationMessages(): array
    {
        return [
            'rate_code.required' => 'Missing required field: rate_code',
            'name.required'      => 'Missing required field: name',
            'rate.required'      => 'Missing required field: rate',
            '*.required'         => 'One or more cumulative range fields are missing.',
            '*.numeric'          => 'Cumulative fields must be numeric.',
        ];
    }

    public function model(array $row)
    {
        $rowNum = $this->rowCounter++;
        $row = array_map('trim', $row);

        try {
            $property = PropertyTypes::updateOrCreate(
                ['rate_code' => $row['rate_code']],
                ['name' => $row['name']]
            );

            $baseRate = BaseRate::updateOrCreate(
                ['property_type_id' => $property->id],
                ['rate' => $row['rate']]
            );

            foreach ($row as $key => $value) {
                if (str_contains($key, '_')) {
                    $this->computeRateSteps($property->id, $baseRate->rate, $key, $value);
                }
            }

        } catch (\Exception $e) {
            Log::error('RateCodesImport: Failed to import row', [
                'sheet' => $this->sheetName,
                'row' => $row,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            $this->skippedRows[] = "Row $rowNum skipped: " . $e->getMessage();
        }

        return null;
    }

    protected function computeRateSteps(int $propertyTypeId, float $baseRate, string $range, float|string $charge)
    {
        [$from, $to] = explode('_', $range);
        $from = (int) $from;
        $to = (int) $to;
        $charge = (float) $charge;

        for ($cuM = $from; $cuM <= $to; $cuM++) {
            $previousAmount = Rates::where('property_types_id', $propertyTypeId)
                ->where('cu_m', $cuM - 1)
                ->value('amount') ?? 0;

            $amount = $from === 0 ? $baseRate : $previousAmount + $charge;

            Rates::updateOrCreate(
                ['property_types_id' => $propertyTypeId, 'cu_m' => $cuM],
                ['charge' => $charge, 'amount' => $amount]
            );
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

    public function getSkippedRows(): array
    {
        return $this->skippedRows;
    }

    public function getRowCounter(): int
    {
        return $this->rowCounter;
    }
}
