<?php

namespace App\Imports;

use App\Models\ClientInformations;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\SkipsFailures;
use Maatwebsite\Excel\Concerns\SkipsOnFailure;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Http;

class ClientInformationImport implements ToCollection, WithHeadingRow, SkipsEmptyRows, SkipsOnFailure
{
    use SkipsFailures;

    protected $sheetName;
    protected $rowCounter = 3;
    protected $skippedRows = [];

    public function __construct($sheetName = 'Unknown Sheet')
    {
        $this->sheetName = $sheetName;
    }

    public function collection(Collection $rows)
    {
        try {

            $data = [];

            foreach ($rows as $row) {

                $key = strtoupper(trim($row['name'] ?? ''));
                $value = trim($row['value'] ?? '');

                if ($key === '' || $value === '') {
                    $this->skippedRows[] = "Row skipped: Empty value for $key.";
                    continue;
                }

                switch ($key) {
                    case 'LOGO URL':
                        $data['client_logo'] = 'client.png';
                        $this->uploadLogo($value);
                        break;
                    case 'COMPANY NAME / CLIENT NAME':
                        $data['company_client'] = $value;
                        break;
                    case 'ADDRESS':
                        $data['address'] = $value;
                        break;
                    case 'TELEPHONE NO.':
                        $data['tel_no'] = $value;
                        break;
                    case 'CELLPHONE NO.':
                        $data['phone_no'] = $value;
                        break;
                    case 'EMAIL ADDRESS':
                        $data['email'] = $value;
                        break;
                    case 'TIN NO.':
                        $data['tin_no'] = $value;
                        break;
                    case 'BANK ACCOUNT NO.':
                        $data['bank_account_no'] = $value;
                        break;
                }
            }

            $this->rowCounter = count($data);

            if (!empty($data)) {
                ClientInformations::updateOrCreate(
                    ['id' => 1], 
                    $data
                );
            }

        } catch (\Exception $e) {
            Log::error('Import error in Client Information Sheet', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
        }
    }

    public function uploadLogo($url)
    {
        $response = Http::get($url);

        if ($response->successful()) {
            Storage::disk('public')->put('image/client.png', $response->body());
        }

    }

    public function getRowCounter()
    {
        return $this->rowCounter; 
    }

    public function getSkippedRows()
    {
        return $this->skippedRows;
    }

    public function headingRow(): int
    {
        return 2;
    }
}
