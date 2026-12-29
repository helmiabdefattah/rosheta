<?php

use App\Http\Controllers\Api\AreaController;
use App\Http\Controllers\Api\CityController;
use App\Http\Controllers\Api\ClientAddressController;
use App\Http\Controllers\Api\OfferController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\AuthResetController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ClientRequestController;
use App\Http\Controllers\WebviewBridgeController;

// Public routes
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);
Route::post('/password/send-code', [AuthResetController::class, 'sendCode'])->middleware('throttle:10,1');
Route::post('/password/check-code', [AuthResetController::class, 'checkCode'])->middleware('throttle:20,1');
Route::post('/password/reset', [AuthResetController::class, 'resetPassword'])->middleware('throttle:20,1');

// Patients: sign in / sign up with just a phone number and a one-time code.
Route::post('/auth/phone/send-code', [\App\Http\Controllers\Api\PhoneAuthController::class, 'sendCode'])->middleware('throttle:10,1');
Route::post('/auth/phone/verify', [\App\Http\Controllers\Api\PhoneAuthController::class, 'verify'])->middleware('throttle:20,1');
// Public endpoints for areas and cities
Route::get('/areas', [AreaController::class, 'index']);
Route::get('/cities', [CityController::class, 'index']);
// Which services are active, coming_soon or hidden, for the app's home screen.
Route::get('/services', fn () => response()->json(['data' => collect(\App\Support\ServiceAvailability::SERVICES)
    ->map(fn ($names, $service) => $names + ['status' => \App\Support\ServiceAvailability::status($service)])]));
// Medicine type-ahead (patient request form, app). Searches the English and
// Arabic trade names and the active ingredient. (It used to query a
// `generic_name` column that does not exist, so every search failed with 500.)
Route::get('/medicines/search', function (Request $request) {
    $search = trim((string) $request->get('search', ''));

    $medicines = \App\Models\Medicine::query()
        ->when($search !== '', function ($query) use ($search) {
            $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $search).'%';
            $query->where(fn ($q) => $q->where('name', 'like', $like)
                ->orWhere('arabic', 'like', $like)
                ->orWhere('active_ingredient', 'like', $like));
        })
        ->select('id', 'name', 'arabic', 'dosage_form', 'price')
        // Names that start with the search first, then the rest alphabetically.
        ->when($search !== '', fn ($q) => $q->orderByRaw('CASE WHEN name LIKE ? THEN 0 ELSE 1 END', [$search.'%']))
        ->orderBy('name')
        ->paginate(25);

    return response()->json([
        'data' => $medicines->map(fn ($medicine) => [
            'id' => $medicine->id,
            'text' => $medicine->name,
            'arabic' => $medicine->arabic,
            'dosage_form' => $medicine->dosage_form,
            'price' => $medicine->price,
        ]),
        'next_page_url' => $medicines->nextPageUrl(),
    ]);
})->name('medicines.search');

// Authenticated (staff User or Client)
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/verify', [AuthController::class, 'verify']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    Route::post('/fcm-token', [\App\Http\Controllers\Api\FcmTokenController::class, 'update']);
    Route::delete('/fcm-token', [\App\Http\Controllers\Api\FcmTokenController::class, 'remove']);

    // Staff app reports Bluetooth ticket-printer connection state for its clinics.
    Route::post('/printer-status', [\App\Http\Controllers\Api\PrinterStatusController::class, 'update']);

    Route::post('/webview-bridge', [WebviewBridgeController::class, 'issue']);

    // Patient (client) API only
    Route::middleware('client.api')->group(function () {
        Route::get('/client-requests', [ClientRequestController::class, 'index']);
        Route::post('/client-requests', [ClientRequestController::class, 'store'])->middleware('service:pharmacy');
        Route::get('/offers/list', [OfferController::class, 'offersList']);
        Route::get('/offers/confirmed', [OfferController::class, 'confirmedTestOffersList']);
        Route::post('/offers/action', [OrderController::class, 'handleOffer']);
        Route::post('/offers/direct', [OfferController::class, 'createDirectOffer'])->middleware('service:test_lab');
        Route::get('/orders/{orderId}/track', [OrderController::class, 'trackOrder']);
        Route::post('/orders/{order}/cancel', [OrderController::class, 'cancel']);
        Route::get('/client-orders', [OfferController::class, 'clientOrders']);

        Route::get('/medicines', [ClientRequestController::class, 'medicineList']);
        Route::get('/medical-tests', [ClientRequestController::class, 'testsList']);
        Route::get('/radiology-tests', [ClientRequestController::class, 'radiologyList']);
        Route::post('/medical-test-requests', [ClientRequestController::class, 'test_requests'])->middleware('service');
        Route::get('/medical-test-offers', [OfferController::class, 'medicalTestOffersList']);
        Route::get('/labs', [OfferController::class, 'labList']);

        // Pregnancy follow-up (as the doctor dated it) + due-date calculator.
        Route::get('/pregnancy', [\App\Http\Controllers\Api\PregnancyController::class, 'show']);
        Route::get('/pregnancy/calculate', [\App\Http\Controllers\Api\PregnancyController::class, 'calculate']);

        Route::get('/client/addresses', [ClientAddressController::class, 'index']);
        Route::post('/client-addresses', [ClientAddressController::class, 'store']);
        Route::put('/client-addresses/{id}', [ClientAddressController::class, 'update']);
        Route::delete('/client-addresses/{id}', [ClientAddressController::class, 'destroy']);
    });
});
