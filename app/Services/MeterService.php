<?php

namespace App\Services;

use App\Models\Zones;
use App\Models\BaseRate;
use App\Models\User;
use App\Models\Bill;
use App\Models\BillBreakdown;
use App\Models\BillDiscount;
use App\Models\Rates;
use App\Models\Reading;
use App\Models\UserAccounts;
use App\Models\SeniorDiscount;
use App\Models\Ruling;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use PDO;

class MeterService {

    public $paymentBreakdownService;
    public $paymentServiceFee;

    public function __construct(PaymentBreakdownService $paymentBreakdownService) {
        $this->paymentBreakdownService = $paymentBreakdownService;
    }

    public function getZones(array $zones = [])
    {
        $query = Zones::select('zone', 'area');

        if (!empty($zones)) {
            $query->whereIn('zone', $zones);
        }

        return $query->get();
    }

    public function filterAccount(array $filter) {
        $query = UserAccounts::with('user');

        if (!empty($filter['zone']) && strtolower($filter['zone']) !== 'all') {
            $query->where('account_no', 'like', $filter['zone'] . '%');
        }

        if (!empty($filter['search']) && !empty($filter['search_by'])) {
            switch ($filter['search_by']) {
                case 'all':
                    $query->where(function ($q) use ($filter) {
                        $q->where('account_no', 'like', '%' . $filter['search'] . '%')
                        ->orWhere('meter_serial_no', 'like', '%' . $filter['search'] . '%')
                        ->orWhereHas('user', function ($uq) use ($filter) {
                            $uq->where('name', 'like', '%' . $filter['search'] . '%');
                        });
                    });
                    break;

                case 'account_no':
                    $query->where('account_no', $filter['search']);
                    break;

                case 'meter_serial_no':
                    $query->where('meter_serial_no', $filter['search']);
                    break;

                case 'name':
                    $query->whereHas('user', function ($q) use ($filter) {
                        $q->where('name', 'like', '%' . $filter['search'] . '%');
                    });
                    break;
            }
        }

        $limit = (isset($filter['filter']) && is_numeric($filter['filter'])) 
            ? (int) $filter['filter'] 
            : 50;

        return $query->limit($limit)->get()->toArray();
    }

    public function getAccount($meter_no) {
        return  UserAccounts::with('user')->where('account_no', $meter_no ?? '')
        ->orWhere('meter_serial_no', $meter_no ?? '')
        ->first();
    }

    public static function getReport(string $zone = null, string $date = null, string $search = null)
    {
        $isAll = $zone === 'all';
        $hasFilters = $zone || $date || $search;

        $query = DB::table('readings')
            ->leftJoin('bill', 'bill.reading_id', '=', 'readings.id')
            ->leftJoin('concessioner_accounts', 'concessioner_accounts.account_no', '=', 'readings.account_no')
            ->leftJoin('users', 'users.id', '=', 'concessioner_accounts.user_id')
            ->where('readings.isReRead', false)
            ->select([
                'readings.*',
                'bill.id as bill_id',
                'bill.amount_due as bill_total',
                'bill.reference_no',
                'users.name as name',
            ]);

        if (!$hasFilters) {
            return $query->get();
        }


        if ($zone && !$isAll) {
            $query->where('readings.zone', 'like', "%$zone%");
        }

        if ($date && preg_match('/^\d{4}-\d{2}$/', $date)) {
            [$year, $month] = explode('-', $date);
            $query->whereYear('readings.created_at', $year)
                ->whereMonth('readings.created_at', $month);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('readings.account_no', 'like', "%$search%")
                    ->orWhere('users.name', 'like', "%$search%")
                    ->orWhere('bill.reference_no', 'like', "%$search%");
            });
        }

        $readings = $query->get();

        if ($isAll) {
            return $readings->values();
        }

        return collect($readings)
            ->groupBy(fn($r) => $r->zone ?? 'Unknown')
            ->map(fn($group) => $group->values())
            ->values()
            ->all();
    }

    public static function getData(?int $id = null) {

        if(!is_null($id)) {
            return Rates::with('property_types')->where('id', $id)
                ->first() ?? null;
        }

        return Rates::with('property_types')->get();

    }

    public static function getPayments(string $filter, string $zone = null, string $date = null, string $search = null)
    {
        $isPaid = $filter === 'paid';

        $query = DB::table('bill')
            ->join('readings', 'readings.id', '=', 'bill.reading_id')
            ->leftJoin('concessioner_accounts', 'concessioner_accounts.account_no', '=', 'readings.account_no')
            ->leftJoin('users', 'users.id', '=', 'concessioner_accounts.user_id')
            ->where('readings.isReRead', false)
            ->where('bill.isPaid', $isPaid)
            ->select([
                'bill.*',
                'readings.zone',
                'readings.account_no',
                'readings.created_at as reading_created_at',
                'users.name'
            ]);

        if (!empty($zone) && $zone !== 'all') {
            $query->where('readings.zone', 'like', "%$zone%");
        }

        if (!empty($date) && preg_match('/^\d{4}-\d{2}$/', $date)) {
            [$year, $month] = explode('-', $date);
            $query->whereYear('readings.created_at', $year)
                ->whereMonth('readings.created_at', $month);
        }

        if (!empty($search)) {
            $query->where('readings.account_no', 'like', "%$search%")
                ->orWhere('users.name', 'like', "%$search%")
                ->orWhere('bill.reference_no', 'like', "%$search%");
        }

        $bills = $query->get();

        if ($zone === 'all') {
            if (!empty($date)) {
                return collect($bills)
                    ->groupBy(fn($bill) => \Carbon\Carbon::parse($bill->reading_created_at)->toDateString())
                    ->map(fn($group) => $group->values())
                    ->values()
                    ->all();
            }

            return $bills->values();
        }

        return $bills->values();
    }

    public function locate(array $payload) {    

        $account = $this->getAccount($payload['meter_no']);

        if (!$account) {
            return [
                'status' => 'error',
                'message' => 'No client found'
            ];
        }
    
        return [
            'status' => 'success',
            'account' => $account,
            'reading' => $previous_reading
        ];
    }

    public function getLatestReadingMonth()
    {
        return Reading::where('isReRead', false)
            ->latest('created_at')
            ->value('created_at')?->format('Y-m');
    }

    public static function create(array $payload) {

        DB::beginTransaction();
        try {

            Rates::create([
                'property_types_id' => $payload['property_type'],
                'cubic_from' => $payload['cubic_from'],
                'cubic_to' => $payload['cubic_to'],
                'rates' => $payload['rate']
            ]);

            DB::commit();

            return [
                'status' => 'success',
                'message' => 'Rate added.'
            ];

        } catch (\Exception $e) {
            
            DB::rollBack();

            return [
                'status' => 'error',
                'message' => 'Error occured: ' . $e->getMessage()
            ];
        }

    }

    public static function update(int $id, array $payload) {

        DB::beginTransaction();

        try {
            
            $updateData = [
                'property_types_id' => $payload['property_type'],
                'cubic_from' => $payload['cubic_from'],
                'cubic_to' => $payload['cubic_to'],
                'rates' => $payload['rate']
            ];

            Rates::where('id', $id)->update($updateData);

            DB::commit();

            return [
                'status' => 'success',
                'message' => 'Rate  updated.'
            ];

        } catch (\Exception $e) {
            
            DB::rollBack();

            return [
                'status' => 'error',
                'message' => 'Error occured: ' . $e->getMessage()
            ];
        }

    }

    public static function delete(int $id) {

        DB::beginTransaction();

        try {
            
            $data = Rates::where('id', $id)->first();
                
            $data->delete();

            DB::commit();

            return [
                'status' => 'success',
                'message' => 'Rate deleted.'
            ];

        } catch (\Exception $e) {
            
            DB::rollBack();

            return [
                'status' => 'error',
                'message' => 'Error occured: ' . $e->getMessage()
            ];
        }

    }

}

