<?php

namespace App\Http\Controllers;

use App\Models\PaymentServiceFee;
use App\Models\User;
use App\Models\Bill;
use App\Models\BillBreakdown;
use App\Models\Reading;
use App\Services\GenerateService;
use App\Services\MeterService;
use App\Services\BillService;
use App\Services\ClientService;
use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;


class ReadingController extends Controller
{
    public $meterService;
    public $billService;
    public $clientService;
    public $paymentServiceFee;
    public $generateService;
    public $isTesting = false;
    public $user;

    public function __construct(MeterService $meterService, 
        BillService $billService, 
        PaymentServiceFee $paymentServiceFee,
        GenerateService $generateService,
        ClientService $clientService)
    {

        $this->meterService = $meterService;
        $this->billService = $billService;
        $this->paymentServiceFee = $paymentServiceFee;
        $this->generateService = $generateService;
        $this->clientService = $clientService;

        $this->isTesting = env('IS_TEST_READING');
    }

    public function index(Request $request) 
    {

        $this->user = Auth::user();

        $isReRead = false;
        $reference_no = 123;
        $zones = [];

        return view('reading.index', compact('isReRead', 'reference_no', 'zones'));
    }

    public function show(string $reference_no) 
    {

        $data = $this->billService->getReading($reference_no);

        $isLatest = false;

        if(empty($data['bill'])) {
            return redirect()->back()->with('alert', [
                'status' => 'error',
                'message' => 'No bill found'
            ]);
        }

        if(empty($data['client'])) {
            return redirect()->back()->with('alert', [
                'status' => 'error',
                'message' => 'No concessionaire found with this bill'
            ]);
        }

        $url = env('NOVUPAY_URL') . '/payment/merchants/' . $reference_no;

        $qr_code = $this->generateService::qr_code($url, 80);

        $data['company_information'] = $this->clientService->getInfo();
        $data = json_decode(json_encode($data), true);

        $account_no = $data['bill']['account_no'];

        $latest_reading = Reading::where('account_no', $account_no)->latest()->first();

        if($data['bill']['id'] === $latest_reading->id) {
            $isLatest = true;
        }

        $isReRead = [
            'status' => $data['bill']['isReRead'] ?? false,
            'isLatest' => $isLatest,
            'reference_no' => $data['bill']['reread_reference_no'] ?? null
        ];
        
        return view('reading.show', compact('data', 'isReRead', 'reference_no', 'qr_code'));
    }

    public function report(Request $request) 
    {
        if(Auth::user()->user_type == 'technician') {
            $zones = json_decode($this->user->zones, true);
            $zones = $this->meterService->getZones($zones);
        } else {
            $zones = $this->meterService->getZones();
        }

        $zone = $request->zone ?? 'all';

        $entries = $request->entries ?? 10;
        $toSearch = $request->search ?? '';
        $date = $request->date ?? $this->meterService->getLatestReadingMonth();

        $collection = collect($this->meterService::getReport($zone, $date, $toSearch))
            ->flatten(2); 

        foreach ($zones as $zn) {

            $totalConcessionnairesPerZone = DB::table('concessioner_accounts')
                                            ->where('zone', $zn['zone'])
                                            ->where('status', 'AB')
                                            ->count();
            
            $count = DB::table('readings')
                ->where('zone', $zn['zone'])
                ->whereYear('created_at', date('Y', strtotime($date)))
                ->whereMonth('created_at', date('m', strtotime($date)))
                ->count();

            $zn['count'] = $count . ' / ' . $totalConcessionnairesPerZone;
        }

        $currentPage = LengthAwarePaginator::resolveCurrentPage();
        $currentItems = $collection->slice(($currentPage - 1) * $entries, $entries)->values();

        $data = new LengthAwarePaginator(
            $currentItems,
            $collection->count(),
            $entries,
            $currentPage,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('reading.report', compact('data', 'entries', 'zones', 'zone', 'date', 'toSearch'));

    }

    private function convertAmount(float $amount): string
    {
        $amountFloat = floatval(str_replace(',', '', $amount));

        if (fmod($amountFloat, 1) === 0.0) {
            return number_format($amountFloat, 2, '', ''); 
        } else {
        
            $amountNoDot = str_replace('.', '', number_format($amountFloat, 2, '.', ''));
            return $amountNoDot;
        }
    }

    private function generatePaymentQR(string $reference_no, array $payload) 
    {

        // $api = env('NOVUPAY_URL') . '/api/v1/save/transaction';
        $api = 'http://localhost/api/v1/save/transaction';

        $ch = curl_init($api);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json'
        ]);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload)); 
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_errno($ch) ? curl_error($ch) : null;
        curl_close($ch);
        
        $decodedResponse = json_decode($response, true);
        
        if(is_null($decodedResponse)) {
            Log::error('error: ' . $decodedResponse);
            return false;
        }

        if ($httpCode == 200) {
           
            if ($decodedResponse['status'] == 'success' && isset($decodedResponse['reference_no'])) {
                return true;
            } else {
                Log::error('error: ' . $decodedResponse);
                return false;
            }

        } else {
            Log::error('error: ' . $decodedResponse);
            return false;
        }

    }

    public function datatable($query)
    {
        return DataTables::of($query)
            ->addIndexColumn()
            ->editColumn('account_no', function ($row) {
                return $row->account_no;
            })
            ->editColumn('created_at', function ($row) {
                return Carbon::parse($row->created_at)->format('F d, Y');
            })
            ->addColumn('actions', function ($row) {
                return 
                    '<div class="d-flex align-items-center gap-2">
                        <a href="' . route('reading.show', $row->bill->reference_no) . '" 
                            class="btn btn-primary text-white text-uppercase fw-bold" 
                            id="show-btn" data-id="' . e($row->id) . '">
                            <i class="bx bx-receipt"></i>
                        </a>
                    </div>';
            })
            ->rawColumns(['actions'])
            ->make(true);
    }

}
