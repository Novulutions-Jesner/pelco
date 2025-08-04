<?php

namespace App\Jobs;

use App\Services\BillService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Bus\Batch;

class ProcessPreviousBillingJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $payload;
    protected $batchId = null;

    public function __construct(array $payload)
    {
        $this->payload = $payload;
    }

    public function withBatchId(string $batchId)
    {
        $this->batchId = $batchId;
        return $this;
    }

    public function handle(BillService $billService): void
    {
        foreach ($this->payload as $row) {
            try {
                $bill = $billService->generateReading($row);
                \Log::info('Bill created (Batch: ' . ($this->batchId ?? 'none') . '):', ['data' => $bill]);
            } catch (\Throwable $e) {
                \Log::error('Error processing previous billing:', [
                    'batch_id' => $this->batchId,
                    'row' => $row,
                    'exception' => $e->getMessage(),
                ]);
            }
        }
    }
}
