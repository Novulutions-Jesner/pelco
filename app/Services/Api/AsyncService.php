<?php

namespace App\Services\Api;

use App\Models\User;
use App\Models\UserAccounts;
use App\Models\ClientInformations;
use App\Models\StatusCode;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AsyncService {

    public function syncIn()
    {
        // Step 1: Fetch all accounts
        $accounts = DB::table('concessioner_accounts')
            ->leftJoin('users', 'users.id', '=', 'concessioner_accounts.user_id')
            ->select(
                'concessioner_accounts.account_no',
                'concessioner_accounts.address',
                'concessioner_accounts.rate_code',
                'concessioner_accounts.meter_serial_no',
                'users.name',
                'users.contact_no',
                'users.email'
            )
            ->get();

        if ($accounts->isEmpty()) {
            return collect();
        }

        $accountNos = $accounts->pluck('account_no');

        // Step 2: Get latest readings for all accounts in one query
        $latestReadings = DB::table('readings')
            ->leftJoin('bill', 'readings.id', '=', 'bill.reading_id')
            ->select('readings.*', 'bill.isPaid', 'bill.amount_after_due', 'bill.bill_period_from', 'bill.bill_period_to')
            ->whereIn('readings.account_no', $accountNos)
            ->orderBy('readings.created_at', 'desc')
            ->get()
            ->unique('account_no')
            ->keyBy('account_no');

        // Step 3: Get advances
        $advances = DB::table('advances')
            ->whereIn('account_no', $accountNos)
            ->where('balance', '!=', 0)
            ->orderBy('id')
            ->get()
            ->groupBy('account_no');

        // Step 4: Outstanding balances
        $outstandingBalances = DB::table('outstanding_balance')
            ->whereIn('account_no', $accountNos)
            ->where('isActive', true)
            ->latest()
            ->get()
            ->unique('account_no')
            ->pluck('amount', 'account_no');

        // Step 5: Eligible discounts
        $customerDiscounts = DB::table('customer_payment_discount')
            ->leftJoin('payment_discount', 'customer_payment_discount.payment_discount_id', '=', 'payment_discount.id')
            ->whereIn('customer_payment_discount.account_no', $accountNos)
            ->whereDate('customer_payment_discount.expired_date', '>=', now()->toDateString())
            ->select(
                'customer_payment_discount.account_no',
                'payment_discount.name',
                'customer_payment_discount.amount',
                'payment_discount.maximum_of as max_cum',
                'payment_discount.type'
            )
            ->get()
            ->keyBy('account_no');

        // Step 6: Eligible breakdowns
        $customerBreakdowns = DB::table('customer_payment_breakdown')
            ->leftJoin('payment_breakdowns', 'customer_payment_breakdown.payment_breakdown_id', '=', 'payment_breakdowns.id')
            ->whereIn('customer_payment_breakdown.account_no', $accountNos)
            ->select(
                'customer_payment_breakdown.account_no',
                'payment_breakdowns.name',
                'customer_payment_breakdown.amount',
                'customer_payment_breakdown.due_from',
                'customer_payment_breakdown.due_to'
            )
            ->get()
            ->groupBy('account_no');

        // Step 7: Map data back to accounts
        foreach ($accounts as $account) {
            $account_no = $account->account_no;

            $latestReading = $latestReadings->get($account_no);
            $totalAdvanceBalance = $advances->has($account_no) ? $advances[$account_no]->sum('balance') : 0;
            $outstandingAmount = $outstandingBalances->get($account_no, 0);

            $arrears = 0;
            $reading = [];
            $customer_breakdown = null;

            if ($latestReading) {
                $arrears += $outstandingAmount;

                if (!$latestReading->isPaid) {
                    $arrears = $latestReading->amount_after_due + $outstandingAmount;
                }

                $breakdownsForAccount = $customerBreakdowns->get($account_no, collect());
                $customer_breakdown = $breakdownsForAccount
                    ->first(function ($b) use ($latestReading) {
                        return $b->due_from <= $latestReading->bill_period_to && $b->due_to >= $latestReading->bill_period_to;
                    });

                $reading = [
                    'previous_reading' => $latestReading->previous_reading,
                    'present_reading' => $latestReading->present_reading,
                    'bill_period_from' => $latestReading->bill_period_from,
                    'bill_period_to' => $latestReading->bill_period_to,
                    'arrears' => $arrears,
                    'advances' => $totalAdvanceBalance
                ];
            }

            $account->previous_reading = $reading;
            $account->eligible_discounts = $customerDiscounts->get($account_no);
            $account->eligible_breakdowns = $customer_breakdown;
        }

        return $accounts;
    }

    public function syncOut(array $payload) {
        
        $reading = $payload['reading'];
        $bill = $payload['bill'];
        $breakdowns = $payload['breakdowns'];
        $discounts = $payload['discounts'];

        $isReRead = $reading['isReRead'] === 'true';

        if($isReRead) {
            $this->deleteWhenReread($reading['account_no'], $reading['reading_month']);
        }

        $reading_id = DB::table('readings')
            ->insertGetId([
                'zone'             => isset($reading['account_no']) ? explode('-', $reading['account_no'])[0] : null,
                'account_no'       => $reading['account_no'] ?? null,
                'previous_reading' => $reading['previous_reading'] ?? 0,
                'present_reading'  => $reading['present_reading'] ?? 0,
                'consumption'      => $reading['consumption'] ?? 0,
                'reader_name'      => $reading['reader_name'],
                'created_at'       => $bill['bill_period_to'] ?? now(),
                'updated_at'       => $bill['bill_period_to'] ?? now(),
            ]);

        $bill_id = DB::table('bill')
            ->insertGetId([
                'reading_id'            => $reading_id,
                'reference_no'          => $bill['reference_no'],
                'bill_period_from'      => $bill['bill_period_from'],
                'bill_period_to'        => $bill['bill_period_to'],
                'arrears'               => $bill['arrears'] ?? 0,
                'basic_charge'          => $bill['basic_charge'] ?? 0,
                'breakdown'             => $bill['breakdown'] ?? 0,
                'discount'              => $bill['discount'] ?? 0,
                'penalty'               => $bill['penalty'] ?? 0,
                'current_billing'       => $bill['current_billing'] ?? 0,
                'amount_due'            => $bill['amount_due'] ?? 0,
                'amount_after_due'      => $bill['amount_after_due'] ?? 0,
                'due_date'              => $bill['due_date'],
                'disconnection_date'    => $bill['disconnection_date'],
            ]);
        
        foreach($breakdowns as $breakdown) {
            DB::table('bill_breakdown')->insert([
                'bill_id'   => $bill_id,
                'name'      => $breakdown['name'],
                'amount'    => $breakdown['amount']
            ]);
        }

        foreach($discounts as $discount) {
            DB::table('bill_discount')->insert([
                'bill_id'   => $bill_id,
                'name'      => $discount['name'],
                'amount'    => $discount['amount']
            ]);
        }

        return [
            'status' => 'success',
            'message' => 'bill created',
            'reference_no' => $bill['reference_no'],
            'isReRead' => $reading['isReRead'],
            'redirect_url' => route('reading.show', ['reference_no' => $bill['reference_no']]),
        ];

    }

    public function deleteWhenReread(string $account_no, string $date) {
        $reading = DB::table('readings')
            ->where('account_no', $account_no)
            ->whereDate('created_at', $date) 
            ->latest('created_at')
            ->first();

        if (!$reading) {
            throw new \Exception('unable to delete previous reading for re-read');
        };

        $bill = DB::table('bill')->where('reading_id', $reading->id)->first();


        if ($bill) {
            DB::table('bill_breakdown')->where('bill_id', $bill->id)->delete();
            DB::table('bill_discount')->where('bill_id', $bill->id)->delete();

            DB::table('bill')->where('id', $bill->id)->delete();
        }

        DB::table('readings')->where('id', $reading->id)->delete();
    }
    
}