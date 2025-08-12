<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Api\AsyncService;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;

class SyncController extends Controller
{

    public $asyncService;

    public function __construct(AsyncService $asyncService) {
        $this->asyncService = $asyncService;
    }

    public function syncIn() {
        $response = $this->asyncService->syncIn();
        return response($response);
    }

    public function syncOut(Request $request) 
    {
        $payload = $request->all();
        DB::beginTransaction();
        try {
            $response = $this->asyncService->syncOut($payload);
            DB::commit();
            return response()->json($response);
        } catch (\Exception $e) {
            DB::rollback();
            return response(['status' => 'error', 'message' => $e->getMessage()]);
        }
    }

    public function getRates()
    {
        $rates = DB::table('property_types')
                ->leftJoin('rates', 'property_types.id', 'rates.property_types_id')
                ->select('property_types.name', 'property_types.rate_code', 'rates.cu_m', 'rates.amount')
                ->get();;

        return response($rates);
    }

    public function getRules()
    {
        $rules = DB::table('global_ruling')->first();

        if (!$rules) {
            return response()->json([
                'message' => 'No rules found'
            ], 404);
        }

        return response()->json($rules);
    }

}
