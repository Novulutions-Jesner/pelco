<?php

namespace App\Services;

use App\Models\PaymentBreakdown;
use App\Models\PaymentBreakdownPenalty;
use App\Models\PaymentDiscount;
use App\Models\PaymentServiceFee;
use App\Models\Ruling;
use Illuminate\Support\Facades\DB;

class PaymentBreakdownService {

    public static function getData(?int $id = null) {

        if(!is_null($id)) {
            return PaymentBreakdown::where('id', $id)
                ->first() ?? null;
        }

        return PaymentBreakdown::get();

    }

    public static function getPenalty() {

        return Ruling::first();

    }

     public static function getDiscounts(?int $id = null) {

        if(!is_null($id)) {
            return PaymentDiscount::where('id', $id)
                ->first() ?? null;
        }

        return PaymentDiscount::all();

    }

    public static function create(array $payload) {
        DB::beginTransaction();

        try {
            $message = '';
            
            switch ($payload['action']) {
                case 'regular':
                    $model = PaymentBreakdown::create([
                        'name' => $payload['name'],
                        'type' => $payload['type'],
                        'percentage_of' => $payload['percentage_of'],
                        'amount' => $payload['amount'],
                    ]);
                    $message = 'Payment breakdown added';
                    break;

                case 'discount':
                    $model = PaymentDiscount::create([
                        'eligible' => $payload['eligible'],
                        'name' => $payload['name'],
                        'type' => $payload['type'],
                        'percentage_of' => $payload['percentage_of'],
                        'amount' => $payload['amount'],
                    ]);
                    $message = 'Payment discount added';
                    break;

                default:
                    throw new \Exception('Invalid action provided.');
            }

            DB::commit();

            return [
                'status' => 'success',
                'message' => $message ?: 'Operation completed successfully',
            ];

        } catch (\Exception $e) {
            DB::rollBack();

            return [
                'status' => 'error',
                'message' => 'Error occurred: ' . $e->getMessage(),
            ];
        }
    }


    public static function update(?int $id, array $payload) {

        DB::beginTransaction();

        try {
            
            $updateData = [
                'name' => $payload['name'],
                'type' => $payload['type'],
                'amount' => $payload['amount'], 
            ];

            PaymentBreakdown::where('id', $id)->update($updateData);

            DB::commit();

            return [
                'status' => 'success',
                'message' => 'Payment breakdown  updated.'
            ];

        } catch (\Exception $e) {
            
            DB::rollBack();

            return [
                'status' => 'error',
                'message' => 'Error occured: ' . $e->getMessage()
            ];
        }

    }

    public static function delete(string $action, ?int $id) {

        DB::beginTransaction();

        try {

            if($action == 'regular') {
                $data = PaymentBreakdown::where('id', $id)->first();
                $data->delete();
            }

            if($action == 'discount') {
                $data = PaymentDiscount::where('id', $id)->first();
                $data->delete();
            }

            DB::commit();

            $message = [
                'regular' => 'Payment breakdown removed.',
                'discount' => 'Payment discount removed.'
            ];

            return [
                'status' => 'success',
                'message' => $message[$action] ?? 'An error occured'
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