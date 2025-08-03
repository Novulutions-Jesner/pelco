<?php

namespace App\Imports;

use App\Models\CustomerPaymentDiscount;
use App\Models\PaymentDiscount;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Concerns\SkipsFailures;
use Maatwebsite\Excel\Concerns\SkipsOnFailure;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;
use PhpOffice\PhpSpreadsheet\Shared\Date;

class SCDiscountImport implements 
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
            'account_no' => [
                function ($attribute, $value, $fail) {
                    if (empty($value)) {
                        $fail("Missing required field: account_no");
                    }
                }
            ],
            'id_no'            => ['required'],
            'effectivity_date' => ['required'],
            'expired_date'     => ['required'],
            'type'             => ['required'],
        ];
    }

    public function customValidationMessages(): array
    {
        return [
            'id_no.required'            => 'Missing required field: id_no',
            'effectivity_date.required' => 'Missing required field: effectivity_date',
            'expired_date.required'     => 'Missing required field: expired_date',
            'expired_date.required'     => 'Missing required field: type',
        ];
    }

    public function model(array $row)
    {
        $rowNum = $this->rowCounter++;
        $row = array_map('trim', $row);

        try {
            $accountNo = $row['account_no'] ?? null;
            $idNo = $row['id_no'] ?? null;
            $effectiveDate = $this->parseDate($row['effectivity_date'] ?? null);
            $expiredDate = $this->parseDate($row['expired_date'] ?? null);
            $type = $row['type'] ?? 1;

            $payment_discount = PaymentDiscount::where('id', $type)->first();

            $existing = CustomerPaymentDiscount::where('account_no', $accountNo)->first();

            if ($existing) {
                $existing->update([
                    'payment_discount_id'   => $type,
                    'id_no'                 => $idNo,
                    'effective_date'        => $effectiveDate,
                    'expired_date'          => $expiredDate,
                    'amount'                => $payment_discount->amount
                ]);

                $this->skippedRows[] = "Row $rowNum skipped: Existing record updated.";
                return null;
            }

            return new CustomerPaymentDiscount([
                'payment_discount_id'   => $type,
                'account_no'            => $accountNo,
                'id_no'                 => $idNo,
                'effective_date'        => $effectiveDate,
                'expired_date'          => $expiredDate,
                'amount'                => $payment_discount->amount
            ]);

        } catch (\Exception $e) {
            $this->skippedRows[] = "Row $rowNum skipped: Exception - " . $e->getMessage();

            Log::error('Import error in Senior Citizen Discount Sheet', [
                'error' => $e->getMessage(),
                'row'   => $row,
                'trace' => $e->getTraceAsString(),
            ]);

            return null;
        }
    }

    private function parseDate($value)
    {
        if (is_numeric($value)) {
            return Date::excelToDateTimeObject($value)->format('Y-m-d');
        }

        $timestamp = strtotime($value);
        return $timestamp ? date('Y-m-d', $timestamp) : null;
    }

    public function headingRow(): int
    {
        return 2;
    }

    public function chunkSize(): int
    {
        return 1000;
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
