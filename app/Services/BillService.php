<?php

namespace App\Services;

use Carbon\Carbon;
use App\Models\UserAccounts;
use Illuminate\Support\Facades\DB;
use App\Models\BaseRate;
use App\Models\Rates;
use Illuminate\Support\Facades\Auth;
use App\Models\Bill;
use App\Models\User;
use App\Models\Reading;
use Illuminate\Support\Str;

class BillService {

    public $paymentBreakdownService;
    public $paymentServiceFee;

    public function __construct(PaymentBreakdownService $paymentBreakdownService) {
        $this->paymentBreakdownService = $paymentBreakdownService;
    }

    // public function getReading($reference_no)
    // {
    //     $bill = DB::table('readings')
    //                 ->leftJoin('bill', 'readings.id','bill.reading_id')
    //                 ->select(
    //                     'bill.*', 
    //                     'readings.account_no', 
    //                     'readings.isReRead', 
    //                     'readings.reread_reference_no',
    //                     'readings.reader_name',
    //                     'readings.consumption',
    //                     'readings.previous_reading',
    //                     'readings.present_reading',
    //                     DB::raw("DATE_FORMAT(readings.created_at, '%Y-%m-%d') as created_at"),
    //                     DB::raw("DATE_FORMAT(readings.updated_at, '%Y-%m-%d') as updated_at"),
    //                 )
    //                 ->where('bill.reference_no', $reference_no)
    //                 ->first();
        
    //     $breakdown = DB::table('bill_breakdown')
    //                 ->where('bill_id', $bill->id)
    //                 ->get();

    //     $discounts = DB::table('bill_discount')
    //                 ->where('bill_id', $bill->id)
    //                 ->get();

    //     $account_no = $bill->account_no;

    //     $client = DB::table('users')
    //             ->join('concessioner_accounts', 'users.id', '=', 'concessioner_accounts.user_id')
    //             ->leftJoin('property_types', 'concessioner_accounts.rate_code', '=', 'property_types.rate_code')
    //             ->where('concessioner_accounts.account_no', $account_no)
    //             ->select(
    //                 'users.*',
    //                 'concessioner_accounts.id as account_id',
    //                 'concessioner_accounts.account_no',
    //                 'concessioner_accounts.rate_code',
    //                 'concessioner_accounts.meter_serial_no',
    //                 'concessioner_accounts.address',
    //                 'property_types.name as property_type_name'
    //             )
    //             ->first();
            
        
    //     $bill_period_to = $bill->bill_period_to;    
    //     $prevBilling = $previousConsumption = self::previousConsumption($account_no, $bill_period_to);

    //     return [
    //         'bill' => $bill,
    //         'breakdowns' => $breakdown,
    //         'discounts' => $discounts,
    //         'client'    => $client,
    //         'previousConsumption' => $prevBilling
    //     ];
    // }

    public function getReading($reference_no)
    {
        $bill = DB::table('readings')
            ->leftJoin('bill', 'readings.id', 'bill.reading_id')
            ->select(
                'bill.*',
                'readings.account_no',
                'readings.isReRead',
                'readings.reread_reference_no',
                'readings.reader_name',
                'readings.consumption',
                'readings.previous_reading',
                'readings.present_reading',
                DB::raw("DATE_FORMAT(readings.created_at, '%Y-%m-%d') as created_at"),
                DB::raw("DATE_FORMAT(readings.updated_at, '%Y-%m-%d') as updated_at"),
            )
            ->where('bill.reference_no', $reference_no)
            ->first();

        if (!$bill) {
            throw new \Exception('no bill found for `'.$reference_no.'`');
        }

        $breakdown = DB::table('bill_breakdown')
            ->where('bill_id', $bill->id)
            ->get();

        $discounts = DB::table('bill_discount')
            ->where('bill_id', $bill->id)
            ->get();

        $discount_information = DB::table('customer_payment_discount')
            ->where('account_no', $bill->account_no)
            ->whereDate('effective_date', '<=', $bill->bill_period_from)
            ->whereDate('expired_date', '>=', $bill->bill_period_from)
            ->first();

        $account_no = $bill->account_no;

        $client = DB::table('users')
            ->join('concessioner_accounts', 'users.id', '=', 'concessioner_accounts.user_id')
            ->leftJoin('property_types', 'concessioner_accounts.rate_code', '=', 'property_types.rate_code')
            ->where('concessioner_accounts.account_no', $account_no)
            ->select(
                'users.*',
                'concessioner_accounts.id as account_id',
                'concessioner_accounts.account_no',
                'concessioner_accounts.rate_code',
                'concessioner_accounts.meter_serial_no',
                'concessioner_accounts.address',
                'property_types.name as property_type_name'
            )
            ->first();

        if (!$client) {
            throw new \Exception('no concessionaire found for bill `'.$reference_no.'`');
        }

        $bill_period_to = $bill->bill_period_to;
        $prevBilling = $previousConsumption = self::previousConsumption($account_no, $bill_period_to);

        return [
            'bill' => $bill,
            'breakdowns' => $breakdown,
            'discounts' => $discounts,
            'client' => $client,
            'previousConsumption' => $prevBilling,
            'discount_information' => $discount_information
        ];
    }


    # The $payload array can have two possible structures:
    # 1. Full reading details with optional flags and metadata:
    #    [
    #        "reading_month" => "2025-12-03",
    #        "account_no" => "101-12-00010",
    #        "previous_reading" => "20",
    #        "present_reading" => "25",
    #        "is_high_consumption" => "no",
    #        "isReRead" => "false",        
    #        "reader_name" => "Admin User" 
    #    ]
    #
    # 2. This use in import previous billing:
    #    [
    #        "client_reference_no" => "sample",
    #        "reading_month" => "2025-12-03",
    #        "account_no" => "101-12-00010",
    #        "previous_reading" => "20",
    #        "present_reading" => "25",
    #        "is_high_consumption" => "no",
    #        "isReRead" => "false",        
    #        "reader_name" => "Admin User,
    #        "rate_import" => "25",
    #        "arrears" => "25",
    #    ]
    public function generateReading(array $payload) 
    {
        $isReRead = $payload['isReRead'] === 'true'; # if reread

        if($isReRead) {
            # delete the old read when reread
            $this->deleteBillWhenReRead($account_no, $date);
        }

        $rules = $this->getRules();  # Get system-wide billing rules

        $account_no = $payload['account_no'];
        $date = $payload['reading_month'];  # Billing period end date
        $present_reading = (int) $payload['present_reading'];  # Current meter reading
        $previous_reading = (int) $payload['previous_reading'];  # Previous meter reading

        $billing_to = $date;  # Billing end date is based on reading month

        $consumption = $present_reading - $previous_reading;  # Compute consumption

        $customer = $this->getConcessionaires($account_no);  # Get customer details

        # Determine rate (from payload or auto-computed based on property type and usage)
        $rate = $payload['rate_import'] ?? $this->getBasicCharge($customer->rate_code, $consumption);

        # Load billing rule values
        $due_date_rule               = $rules->due_date;  # "last" or number of days
        $disconnection_date_rule     = $rules->disconnection_date;  # "last" or number of days
        $disconnection_rule          = $rules->disconnection_rule;  # no. of months before disconnection
        $snr_dc_rule                 = $rules->snr_dc_rule;  # max consumption for disconnection
        $penalty_percentage_rule     = $rules->penalty_percentage;  # penalty rate applied after due date

        $lastReading = $this->lastReading($account_no)['reading'];  # Get last reading (if any)

        if ($lastReading) {
            # Set billing start date to one day after last billing end
            $billing_from = \Carbon\Carbon::parse($lastReading->bill_period_to)
                ->addDay()
                ->format('Y-m-d');
        } else {
            # If no last reading, set start date to 1 month ago
            $billing_from = $payload['billing_from'] ?? now()->subMonth()->format('Y-m-d');
        }

        # Calculate due and disconnection dates based on rules
        $due_date  = $this->getDues($due_date_rule, $date);
        $disconnection_date  = $this->getDues($disconnection_date_rule, $date);

        # Compute applicable discounts and payment breakdowns
        $discounts = $this->getDiscounts($account_no, $date, $rate, $consumption);
        $breakdowns = $this->breakdowns($account_no, $date, $rate);

        $basic_charge = $rate;  # Assign base rate

        $total_discount = $discounts['total_discount'];  # Sum of discounts
        $total_breakdown = $breakdowns['total_breakdown'];  # Sum of other charges

        # Compute billing before penalty
        $current_billing = ($basic_charge - $total_discount) + $total_breakdown;

        if($total_discount != 0) {
            $discounted_basic_charge = $basic_charge - $total_discount;
        }

        # Penalty computed based on rule percentage
        $penalty = ($discounted_basic_charge ?? $basic_charge) * $penalty_percentage_rule;

        $unpaidBills = $this->getUpaidBills($account_no);
        $oBalanceRecord = $this->getOutstandingBalance($account_no);

        $oBalance = $oBalanceRecord['amount'] ?? 0;

        # Mark as inactive if it exists
        if (!is_null($oBalanceRecord['id'])) {
            DB::table('outstanding_balance')
                ->where('id', $oBalanceRecord['id'])
                ->update(['isActive' => false]);
        }

        # If payload has arrears, get the arrears from unpaid bills and outstanding balance
        if(isset($payload['arrears'])){
            $arrears = $payload['arrears'];
        } else {
            $arrears = $unpaidBills + $oBalance;
        }

        # Total amount due before and after penalty
        $initial_amount_due = (float) $arrears + (float) $current_billing;

        # Deduct any available advances from the initial amount due
        $advances = $this->deductAdvances($account_no, $initial_amount_due);

        # The remaining amount due after applying advances
        $amount_due = $advances['remaining_amount_due'];

        # Calculate the amount after due date (includes penalty)
        $amount_after_due = $amount_due + $penalty;

        # If the amount due is zero after advances, set amount after due to zero as well
        if ($amount_due == 0) {
            $amount_after_due = 0;
        }

        # Prepare reading record for database
        $reading = [
            'client_reference_no' => $payload['client_reference_no'] ?? null,
            'account_no' => $account_no,
            'previous_reading' => $previous_reading,
            'present_reading' => $present_reading,
            'consumption' => $consumption,
            'billing_to' => $billing_to,
            'reader_name' => $payload['reader_name']
        ];

        $reading_id = $this->insertReading($reading);  # Insert reading and get its ID

        $reference_no = isset($payload['client_reference_no'])
            ? env('REF_PREFIX') . '-' . $payload['client_reference_no']
            : $this->generateReferenceNo();  # Generate bill reference no.

        # Mark if flagged for high consumption
        $isHighConsumption = $payload['is_high_consumption'] == 'yes' ? true : false;

        # Prepare billing data
        $billing = [
            'reading_id'        => $reading_id,
            'reference_no'      => $reference_no,
            'bill_period_from'  => $billing_from ?? null,
            'bill_period_to'    => $billing_to,
            'arrears'           => $arrears,
            'basic_charge'      => $basic_charge,
            'breakdown'         => $total_breakdown,
            'discount'          => $total_discount,
            'penalty'           => $penalty,
            'current_billing'   => $current_billing,
            'amount_due'        => $amount_due,
            'amount_after_due'  => $amount_after_due,
            'due_date'          => $due_date,
            'disconnection_date'=> $disconnection_date,
            'isHighConsumption' => $isHighConsumption,
        ];

        $bill_id = $this->insertBill($billing);  # Save billing info

        # Save applied discounts
        foreach ($discounts['applied_discounts'] as $discount){
            $this->insertDiscount($bill_id, $discount);
        }

        # Save breakdown details
        foreach ($breakdowns['applied_breakdowns'] as $breakdown) {
            $this->insertBreakdown($bill_id, $breakdown);
        }

        # Save breakdown of advance
        if($advances['total_advance_used'] != 0){
            $this->insertBreakdown($bill_id, [
                'name' => 'Advance',
                'amount' => $advances['total_advance_used']
            ]);
        }

        # Return final status and bill ID
        return [
            'status' => 'success',
            'message' => 'bill created',
            'redirect_url' => route('reading.show', ['reference_no' => $reference_no]),
        ];
    }

    public function deleteBillWhenReRead($account_no, $date)
    {
        $reading = DB::table('readings')
            ->where('account_no', $account_no)
            ->where('created_at', $date)
            ->first();

        if (!$reading) {
            throw new \Exception('unable to delete previous reading for re-read');
        };

         $bill = DB::table('bill')->where('reading_id', $reading->id)->first();

        if ($bill) {
            // Delete related breakdowns and discounts first (children)
            DB::table('bill_breakdown')->where('bill_id', $bill->id)->delete();
            DB::table('bill_discount')->where('bill_id', $bill->id)->delete();

            // Then delete the bill itself
            DB::table('bill')->where('id', $bill->id)->delete();
        }

        DB::table('readings')->where('id', $reading->id)->delete();
    }
    
    private static function previousConsumption(string $account_no, string $bill_period_to) 
    {    
        $billDate = Carbon::parse($bill_period_to);

        $targetMonths = collect();

        for ($i = 1; $i <= 6; $i++) {
            $date = $billDate->copy()->subMonths($i);
            $targetMonths->push([
                'month' => $date->format('M'),
                'month_number' => $date->month,
                'year' => $date->year,
                'value' => 0
            ]);
        }

        $start = $billDate->copy()->subMonths(6)->startOfMonth();
        $end = $billDate->copy()->subMonth()->endOfMonth();

        $readings = Reading::select(
                DB::raw('MONTH(created_at) as month_number'),
                DB::raw('YEAR(created_at) as year_number'),
                'consumption'
            )
            ->where('account_no', $account_no)
            ->whereBetween('created_at', [$start, $end])
            ->get()
            ->unique(fn($item) => $item->year_number . '-' . $item->month_number);

        $result = $targetMonths->map(function ($month) use ($readings) {
            $reading = $readings->first(function ($r) use ($month) {
                return $r->month_number == $month['month_number'] &&
                    $r->year_number == $month['year'];
            });

            return [
                'month' => $month['month'],
                'year' => $month['year'],
                'value' => $reading ? (int) $reading->consumption : 0
            ];
        });

        return $result->toArray();
    }

    private function deductAdvances($account_no, $amount_due)
    {
        $advances = DB::table('advances')
            ->where('account_no', $account_no)
            ->where('balance', '!=', 0)
            ->orderBy('id')
            ->get();

        $total_advance_used = 0;  # track how much advance was used

        foreach ($advances as $advance) {
            if ($amount_due <= 0) {
                break;
            }

            $remaining_balance = $advance->balance;

            if ($remaining_balance >= $amount_due) {
                $new_balance = $remaining_balance - $amount_due;

                # update advance balance
                DB::table('advances')->where('id', $advance->id)->update([
                    'balance' => $new_balance
                ]);

                $total_advance_used += $amount_due;  # track full deduction
                $amount_due = 0;
            } else {
                $amount_due -= $remaining_balance;

                DB::table('advances')->where('id', $advance->id)->update([
                    'balance' => 0
                ]);

                $total_advance_used += $remaining_balance;  # use full balance
            }
        }

        # You can return both the remaining amount and the used amount
        return [
            'remaining_amount_due' => $amount_due,
            'total_advance_used'   => $total_advance_used
        ];
    }

    private function getOutstandingBalance($account_no)
    {
        $record = DB::table('outstanding_balance')
            ->where('account_no', $account_no)
            ->where('isActive', true)
            ->latest()
            ->first();

        return [
            'id' => $record->id ?? null,
            'amount' => $record->amount ?? 0
        ];
    }

    private function insertBreakdown($bill_id, $payload)
    {
        return DB::table('bill_breakdown')->insert([
            'bill_id'   => $bill_id,
            'name'      => $payload['name'],
            'amount'    => $payload['amount']
        ]);
    }

    private function insertDiscount($bill_id, $payload)
    {
        return DB::table('bill_discount')->insert([
            'bill_id'   => $bill_id,
            'name'      => $payload['discount_name'],
            'amount'    => $payload['discount_applied']
        ]);
    }

    private function breakdowns($account_no, $date, $basic_charge)
    {
        $breakdowns = DB::table('payment_breakdowns')
            ->leftJoin('customer_payment_breakdown', function ($join) use ($account_no, $date) {
                $join->on('payment_breakdowns.id', '=', 'customer_payment_breakdown.payment_breakdown_id')
                    ->where('customer_payment_breakdown.account_no', $account_no)
                    ->whereDate('customer_payment_breakdown.due_from', '<=', $date)
                    ->whereDate('customer_payment_breakdown.due_to', '>=', $date);
            })
            ->where('payment_breakdowns.isActive', true)
            ->select(
                'payment_breakdowns.name',
                'payment_breakdowns.type',
                'payment_breakdowns.amount as setup_amount',
                'payment_breakdowns.is_deduction',
                'payment_breakdowns.is_show_when_zero',
                'customer_payment_breakdown.amount as override_amount'
            )
            ->get();

        $mappedBreakdowns = $breakdowns->map(function ($item) use ($basic_charge) {
            $finalAmount = 0;

            if (!is_null($item->override_amount)) {
                $finalAmount = $item->override_amount;
            } else {
                if ($item->type === 'fixed') {
                    $finalAmount = $item->setup_amount;
                } elseif ($item->type === 'percentage') {
                    $finalAmount = ($item->setup_amount / 100) * $basic_charge;
                }
            }

            return [
                'name' => $item->name,
                'is_show_when_zero' => (bool) $item->is_show_when_zero,
                'amount' => round($finalAmount, 2)
            ];
        })->filter(function ($item) {
            return $item['amount'] != 0 || $item['is_show_when_zero'] === true;
        })->values();

        $totalBreakdown = $mappedBreakdowns->sum('amount');

        return [
            'total_breakdown' => $totalBreakdown,
            'applied_breakdowns' => $mappedBreakdowns
        ];
    }

    private function getDiscounts($account_no, $date, $rate, $consumption)
    {
        $discounts = DB::table('customer_payment_discount')
            ->leftJoin('payment_discount', 'customer_payment_discount.payment_discount_id', '=', 'payment_discount.id')
            ->where('customer_payment_discount.account_no', $account_no)
            ->whereDate('customer_payment_discount.effective_date', '<=', $date)
            ->whereDate('customer_payment_discount.expired_date', '>=', $date)
            ->get()
            ->map(function ($item) use ($rate, $consumption) {

                $computed_discount = 0;

                if ($consumption <= $item->maximum_of) {
                    if ($item->type === 'percentage') {
                        $computed_discount = round($rate * $item->amount, 2);
                    } else {
                        $computed_discount = round($item->amount, 2);
                    }
                }

                return [
                    'discount_name'    => $item->name,
                    'discount_applied' => $computed_discount,
                ];
            });

        $totalDiscount = $discounts->sum('discount_applied');

        return [
            'total_discount' => $totalDiscount,
            'applied_discounts' => $discounts
        ];
    }

    private function getBasicCharge($rate_code, $consumption)
    {   
        if(config('app.product') === 'novustream') {
            # novustream
            $rate = DB::table('rates')
                ->leftJoin('property_types', 'rates.property_types_id', '=', 'property_types.id')
                ->where('rates.cu_m', $consumption)
                ->where('property_types.rate_code', $rate_code)
                ->value('amount');

            if(is_null($rate)) {
                $lastRate = DB::table('rates')
                            ->leftJoin('property_types', 'rates.property_types_id', '=', 'property_types.id')
                            ->where('property_types.rate_code', $rate_code)
                            ->orderByDesc('rates.cu_m')
                            ->select('rates.cu_m', 'rates.charge', 'rates.amount')
                            ->first();
                
                $cum = $lastRate->cu_m;
                $charge = $lastRate->charge;
                $total_amount = $lastRate->amount;
                
                for($i = $cum; $i <= $consumption; $i++) {
                    $total_amount += $charge;    
                }

                $rate = $total_amount;
            }

        } else {
            # novusurge
            $base_rate = DB::table('base_rate')
                ->leftJoin('property_types', 'base_rate.property_types_id', '=', 'property_types.id')
                ->where('property_types.rate_code', $rate_code)
                ->value('rate') ?? 0;
            $rate = $base_rate * $consumption;
        }

        return $rate;
    }

    private function checkScDiscount($account_no, $consumption, $snr_dc_rule)
    {
        $sc_discount = SeniorDiscount::where('account_no', $account_no)
            ->first();
        
        if(!is_null($sc_discount) && $consumption <= $snr_dc_rule)
        {
            return [
                'is_sc' => true,
                'sc_start_at' => $sc_discount->effective_date,
                'sc_start_end' => $sc_discount->expired_date,
            ];
        }
    }

    private function getDues($rule, $date)
    {
        $carbonDate = \Carbon\Carbon::parse($date);

        if ($rule === 'last') {
            return $carbonDate->copy()->endOfMonth()->format('Y-m-d');
        } else {
            return $carbonDate->copy()->addDays((int)$rule)->format('Y-m-d');
        }
    }

    private function getUpaidBills($account_no)
    {
        $unpaidAmount = DB::table('bill')
            ->join('readings', 'bill.reading_id', '=', 'readings.id')
            ->where('bill.isPaid', false)
            ->whereNotNull('bill.current_billing')
            ->where('readings.account_no', $account_no)
            ->where('readings.isReRead', false)
            ->sum('bill.amount_after_due'); 

        return $unpaidAmount;
    }

    public function lastReading($account_no)
    {
        $record = DB::table('readings')
            ->leftJoin('bill', 'bill.reading_id', '=', 'readings.id')
            ->where('readings.account_no', $account_no)
            ->orderByDesc('readings.id')
            ->select(
                'readings.*',
                'bill.*',
                'readings.created_at as readings_created_at',
                'readings.updated_at as readings_updated_at',
                'bill.created_at as bill_created_at',
                'bill.updated_at as bill_updated_at'
            )
            ->first();

        if(!is_null($record) && $record->readings_created_at) {
            $reading_month = Carbon::parse($record->readings_created_at)
                ->addMonth()
                ->format('Y-m-d');
        } else {
            $reading_month = Carbon::now()->format('Y-m-d');
        }
        return [
            'reading' => $record,
            'reading_month' => $reading_month
        ];
    }

    private function insertBill($payload)
    {
        return DB::table('bill')->insertGetId([
            'reading_id'            => $payload['reading_id'] ?? null,
            'reference_no'          => $payload['reference_no'] ?? null,
            'bill_period_from'      => $payload['bill_period_from'] ?? null,
            'bill_period_to'        => $payload['bill_period_to'] ?? null,
            'arrears'               => $payload['arrears'] ?? 0,
            'basic_charge'          => $payload['basic_charge'] ?? 0,
            'breakdown'             => $payload['breakdown'] ?? 0,
            'discount'              => $payload['discount'] ?? 0,
            'penalty'               => $payload['penalty'] ?? 0,
            'current_billing'       => $payload['current_billing'] ?? 0,
            'amount_due'            => $payload['amount_due'] ?? 0,
            'amount_after_due'      => $payload['amount_after_due'] ?? 0,
            'due_date'              => $payload['due_date'] ?? null,
            'disconnection_date'    => $payload['disconnection_date'] ?? null,
        ]);
    }

    private function insertReading($payload)
    {
        $id = DB::table('readings')->insertGetId([
            'client_reference_no' => $payload['client_reference_no'] ?? null,
            'zone'             => isset($payload['account_no']) ? explode('-', $payload['account_no'])[0] : null,
            'account_no'       => $payload['account_no'] ?? null,
            'previous_reading' => $payload['previous_reading'] ?? 0,
            'present_reading'  => $payload['present_reading'] ?? 0,
            'consumption'      => $payload['consumption'] ?? 0,
            'reader_name'      => $payload['reader_name'],
            'created_at'       => $payload['billing_to'] ?? now(),
            'updated_at'       => $payload['billing_to'] ?? now(),
        ]);

        return $id;
    }

    private function getConcessionaires($account_no)
    {
        return UserAccounts::with('user')->where('account_no', $account_no)->first();
    }
    
    private function getRules()
    {
        return DB::table('global_ruling')->first();
    }

    public function generateReferenceNo($reference_no = null) 
    {
        $prefix = env('REF_PREFIX', 'REF');
        $now = Carbon::now();
        $datePart = $now->format('ym'); 

        $base = "{$prefix}-{$datePart}";

        $latest = DB::table('bill')
            ->where('reference_no', 'like', $base . '%')
            ->orderBy('reference_no', 'desc')
            ->value('reference_no');

        if ($latest) {
            $lastNumber = (int) substr($latest, -6); 
            $nextNumber = str_pad($lastNumber + 1, 6, '0', STR_PAD_LEFT);
        } else {
            $nextNumber = '000001';
        }

        return "{$base}{$nextNumber}";
    }

}