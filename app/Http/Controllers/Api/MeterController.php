<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Bill;
use App\Models\BillBreakdown;
use App\Models\Reading;
use App\Models\User;
use App\Services\BillService;
use App\Services\ClientService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;
use Zxing\QrReader;
use App\Http\Requests\StoreReadingRequest;

class MeterController extends Controller
{

    public $billService;
    public $clientService;

    public function __construct(BillService $billService, ClientService $clientService)  {
        $this->billService = $billService;
        $this->clientService = $clientService;
    }

    public function search(Request $request) {
        $payload = $request->all();
        try {
            $response = $this->clientService->getData($payload);
            return response()->json($response);
        } catch (\Exception $e) {
            return response(['status' => 'error', 'message' => $e->getMessage()]);
        }
    }

    public function reading(StoreReadingRequest $request)
    {
        $payload = $request->validated();

        $payload['reader_name'] = Auth::guard('admins')->user()->name ?? 'N/A';

        DB::beginTransaction();
        try {
            $response = $this->billService->generateReading($payload);
            DB::commit();
            return response($response);
        } catch (\Exception $e) {
            DB::rollback();
            return response(['status' => 'error', 'message' => $e->getMessage()]);
        }

    }

    public function bill(string $reference_no)
    {
        try {
            $response = $this->billService->getReading($reference_no);
            return response($response);
        } catch (\Exception $e) {
            return response(['status' => 'error', 'message' => $e->getMessage()]);
        }

    }

    public function previous_bill(string $account_no) {
        try {
            $response = $this->billService->lastReading($account_no);
            return response($response);
        } catch (\Exception $e) {
            return response(['status' => 'error', 'message' => $e->getMessage()]);
        }

    }
}
