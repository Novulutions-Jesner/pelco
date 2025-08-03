<?php

namespace App\Imports;

use App\Models\ClientInformations;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Http;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\SkipsFailures;
use Maatwebsite\Excel\Concerns\SkipsOnFailure;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;

class ClientInformationImport implements ToModel, WithHeadingRow, SkipsEmptyRows, SkipsOnFailure
{
    use SkipsFailures;

    protected array $data = [];
    protected int $rowCounter = 0;
    protected array $skippedRows = [];

    protected array $fieldMap = [
        'COMPANY NAME / CLIENT NAME' => 'company_client',
        'ADDRESS'                    => 'address',
        'TELEPHONE NO.'              => 'tel_no',
        'CELLPHONE NO.'              => 'phone_no',
        'EMAIL ADDRESS'              => 'email',
        'TIN NO.'                    => 'tin_no',
        'BANK ACCOUNT NO.'           => 'bank_account_no',
    ];

    public function model(array $row)
    {
        try {
            $key = $this->sanitize($row['name'] ?? '');
            $value = trim($row['value'] ?? '');

            if ($key === '' || $value === '') {
                $this->skippedRows[] = "Row skipped: Empty value for $key.";
                return null;
            }

            if ($key === 'LOGO URL') {
                $this->data['client_logo'] = 'client.png';
                $this->uploadLogo($value);
            } elseif (isset($this->fieldMap[$key])) {
                $this->data[$this->fieldMap[$key]] = $value;
            } else {
                $this->skippedRows[] = "Skipped: Unknown key '$key'.";
            }

            $this->rowCounter++;

        } catch (\Exception $e) {
            Log::error('Row error in ClientInformationImport', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
        }

        return null;
    }

    public function __destruct()
    {
        if (!empty($this->data)) {
            try {
                ClientInformations::updateOrCreate(['id' => 1], $this->data);
            } catch (\Exception $e) {
                Log::error('Saving ClientInformation failed', [
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                ]);
            }
        }
    }

    protected function uploadLogo(string $url): void
    {
        try {
            $response = Http::timeout(10)->get($url);

            if (
                $response->successful() &&
                str_starts_with($response->header('Content-Type', ''), 'image/')
            ) {
                Storage::disk('public')->put('image/client.png', $response->body());
            } else {
                $this->skippedRows[] = "Logo download failed: Invalid response or unsupported file type.";
            }
        } catch (\Exception $e) {
            Log::warning('Logo upload failed', [
                'url' => $url,
                'error' => $e->getMessage(),
            ]);

            $this->skippedRows[] = "Logo upload error: " . $e->getMessage();
        }
    }

    protected function sanitize(string $value): string
    {
        return strtoupper(trim($value));
    }

    public function getRowCounter(): int
    {
        return $this->rowCounter;
    }

    public function getSkippedRows(): array
    {
        return $this->skippedRows;
    }

    public function headingRow(): int
    {
        return 2;
    }
}
