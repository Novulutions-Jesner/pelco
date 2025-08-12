<?php

use App\Http\Controllers\Api\CallbackController;
use App\Http\Controllers\Api\InspectionController;
use App\Http\Controllers\Api\LoginController;
use App\Http\Controllers\Api\MeterController;
use App\Http\Controllers\Api\SyncController;
use App\Http\Controllers\PaymentController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

Route::fallback(function () {
    abort(404);
});

Route::post('login', [LoginController::class, 'login']);
Route::post('logout', [LoginController::class, 'logout']);


Route::middleware(['auth:sanctum'])->group(function () {
    Route::prefix('inspection')->group(function () {
        Route::post('search', [InspectionController::class, 'search']);
        Route::post('update', [InspectionController::class, 'update']);
    });

    Route::prefix('meter')->group(function () {
        Route::get('search', [MeterController::class, 'search'])
            ->name('api.meter.search');
        Route::post('reading', [MeterController::class, 'reading'])
            ->name('api.meter.reading');
        Route::get('re-reading', [MeterController::class, 'reading'])
            ->name('api.meter.re-reading');
        Route::get('bill/{reference_no}', [MeterController::class, 'bill'])
            ->name('api.meter.bill');
        Route::get('bill/latest/{account_no}', [MeterController::class, 'previous_bill'])
            ->name('api.meter.latest_bill');
    });

    Route::get('sync-in', [SyncController::class, 'syncIn']);
    Route::post('sync-out', [SyncController::class, 'syncOut']);
    Route::get('rates', [SyncController::class, 'getRates']);
    Route::get('rules', [SyncController::class, 'getRules']);

});

Route::prefix('v1')->group(function() {
    Route::post('callback/{reference_no}', [PaymentController::class, 'callback']);
});