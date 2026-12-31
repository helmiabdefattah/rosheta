
<?php

use App\Http\Controllers\NurseOfferController;
use App\Http\Controllers\WebviewBridgeController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\OfferController;
use App\Http\Controllers\LocaleController;
use App\Models\Offer;
use App\Models\Client;
use App\Models\ClientRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

Route::get('/', App\Http\Controllers\WelcomeController::class)->name('welcome');

Route::get('/terms', function () {
    return view('terms');
})->name('terms');

Route::get('/privacy', function () {
    return view('privacy');
})->name('privacy');

Route::get('/pricing', function () {
    return view('pricing');
})->name('pricing');

Route::get('/about', function () {
    return view('about');
})->name('about');

Route::get('/contact', function () {
    return view('contact');
})->name('contact');

// Post-demo landing: "create your real account". Deliberately NOT the register
// form (a logged-in demo user would be bounced to a dashboard) — it presents
// the system features and funnels to pricing / contact instead.
Route::get('/create-account', function () {
    return view('create-account');
})->name('create-account');

// Public "subscribe to a package" flow (captures details, no account created).
Route::get('/subscribe', [App\Http\Controllers\SubscribeController::class, 'create'])->name('subscribe.create');
Route::post('/subscribe', [App\Http\Controllers\SubscribeController::class, 'store'])->name('subscribe.store');
Route::get('/subscribe/thank-you', [App\Http\Controllers\SubscribeController::class, 'thanks'])->name('subscribe.thanks');

// Facebook Lead Ads → CRM webhook. Paste this URL into the ad's "Connect your
// CRM" integration. GET verifies the callback; POST receives new leads.
Route::get('/webhooks/facebook/leads', [App\Http\Controllers\FacebookLeadWebhookController::class, 'verify'])->name('webhooks.facebook.leads.verify');
Route::post('/webhooks/facebook/leads', [App\Http\Controllers\FacebookLeadWebhookController::class, 'handle'])->name('webhooks.facebook.leads');

Route::get('/feedback', function () {
    if (Auth::guard('client')->check()) {
        return redirect()->route('client.feedback.create');
    }
    return redirect()->route('login')->with('info', app()->getLocale() === 'ar' 
        ? 'يرجى تسجيل الدخول لإرسال ملاحظة' 
        : 'Please login to submit feedback');
})->name('feedback');

Route::get('/locale/{locale}', [LocaleController::class, 'switch'])->name('locale');

// Public "get the app" share link: renders a branded page with Open Graph tags
// (so WhatsApp/social show the logo + a preview) and redirects real visitors to
// the Google Play listing. Kept public and crawler-friendly on purpose.
Route::get('/get-app', function () {
    return view('public.get-app');
})->name('get-app');

// Mobile app WebView: one-time session bridge (signed URL from POST /api/webview-bridge)
Route::get('/app/webview-bridge', [WebviewBridgeController::class, 'establish'])
    ->name('webview.bridge.establish');

// FCM Token Management (for authenticated users - works for both web auth and client auth)
Route::post('/fcm-token', [App\Http\Controllers\FcmTokenController::class, 'update'])->name('fcm-token.update');
Route::delete('/fcm-token', [App\Http\Controllers\FcmTokenController::class, 'remove'])->name('fcm-token.remove');

// Notifications (for authenticated users)
Route::get('/notifications', [App\Http\Controllers\NotificationController::class, 'index'])->name('notifications.index');
Route::get('/notifications/unread', [App\Http\Controllers\NotificationController::class, 'unread'])->name('notifications.unread');
Route::post('/notifications/{id}/read', [App\Http\Controllers\NotificationController::class, 'markAsRead'])->name('notifications.mark-read');
Route::post('/notifications/read-all', [App\Http\Controllers\NotificationController::class, 'markAllAsRead'])->name('notifications.mark-all-read');
Route::delete('/notifications/{id}', [App\Http\Controllers\NotificationController::class, 'destroy'])->name('notifications.destroy');
Route::delete('/notifications', [App\Http\Controllers\NotificationController::class, 'destroyAll'])->name('notifications.destroy-all');

// User Profile (for system users: Admin, Lab, pharmacy, Nurse)
Route::middleware('auth')->group(function() {
    Route::get('/user/profile', [App\Http\Controllers\UserProfileController::class, 'edit'])->name('user.profile.edit');
    Route::put('/user/profile', [App\Http\Controllers\UserProfileController::class, 'update'])->name('user.profile.update');
});

// Auth routes
Route::get('/login', [App\Http\Controllers\Auth\LoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [App\Http\Controllers\Auth\LoginController::class, 'login']);

// Patients: sign in / sign up with just a phone number and a one-time code.
Route::get('/login/phone', [App\Http\Controllers\Auth\PhoneLoginController::class, 'show'])->name('login.phone');
Route::post('/login/phone/send', [App\Http\Controllers\Auth\PhoneLoginController::class, 'sendCode'])->middleware('throttle:10,1')->name('login.phone.send');
Route::post('/login/phone/verify', [App\Http\Controllers\Auth\PhoneLoginController::class, 'verify'])->middleware('throttle:20,1')->name('login.phone.verify');
Route::post('/login/phone/reset', [App\Http\Controllers\Auth\PhoneLoginController::class, 'reset'])->name('login.phone.reset');
Route::post('/admin/logout', [App\Http\Controllers\Auth\LoginController::class, 'logout'])->name('logout');

// Developer mode only: one-click sign-in as an admin from the login page.
if (app()->environment('local')) {
    Route::post('/dev/login-admin', [App\Http\Controllers\Auth\LoginController::class, 'devLoginAdmin'])->name('dev.login-admin');
}

// Registration routes
Route::get('/register', [App\Http\Controllers\Auth\RegisterController::class, 'showRegistrationForm'])->name('register');
Route::post('/register', [App\Http\Controllers\Auth\RegisterController::class, 'register']);

// Service provider self-registration (pending admin activation)
Route::get('/service-provider/register', [App\Http\Controllers\Auth\ServiceProviderRegisterController::class, 'select'])->name('service-provider.register');
Route::get('/service-provider/register/{type}', [App\Http\Controllers\Auth\ServiceProviderRegisterController::class, 'create'])->name('service-provider.register.create');
Route::post('/service-provider/register/{type}', [App\Http\Controllers\Auth\ServiceProviderRegisterController::class, 'store'])->name('service-provider.register.store');

Route::prefix('nurse')->name('nurse.')->middleware(['auth', 'active'])->group(function () {

    Route::get('offers', [NurseOfferController::class, 'index'])->name('offers.index');
    Route::get('offers/create', [NurseOfferController::class, 'create'])->name('offers.create');
    Route::post('offers', [NurseOfferController::class, 'store'])->name('offers.store');
    Route::get('dashboard', [\App\Http\Controllers\NurseDashboardController::class, 'index'])->name('dashboard');
    Route::get('offers', [\App\Http\Controllers\NurseOfferController::class, 'index'])->name('offers.index');
    Route::get('requests', [\App\Http\Controllers\NurseController::class, 'requestsList'])->name('requests.index');
    Route::get('visits', [\App\Http\Controllers\NurseDashboardController::class, 'index'])->name('visits.index');
    // Nurse visits actions
    Route::put('visits/{visit}/status', [\App\Http\Controllers\NurseVisitController::class, 'updateStatus'])->name('visits.update-status');
    Route::put('visits/{visit}/toggle-paid', [\App\Http\Controllers\NurseVisitController::class, 'togglePaid'])->name('visits.toggle-paid');
    
    // Support Tickets
    Route::get('support-tickets', [App\Http\Controllers\NurseSupportTicketController::class, 'create'])->name('support-tickets.create');
    Route::post('support-tickets', [App\Http\Controllers\NurseSupportTicketController::class, 'store'])->name('support-tickets.store');
    Route::get('support-tickets/history', [App\Http\Controllers\NurseSupportTicketController::class, 'index'])->name('support-tickets.index');
    });
// A nurse edits their own profile (admins use admin.nurses.*).
Route::resource('nurses', App\Http\Controllers\NurseController::class)->only(['edit', 'update'])->middleware(['auth', 'active']);

// Nurse routes
Route::middleware(['auth', 'active'])->prefix('nurse')->name('nurse.')->group(function () {
	Route::resource('offers', \App\Http\Controllers\NurseOfferController::class)->except(['show']);
});
// Client Dashboard
Route::middleware('auth:client')->prefix('client')->name('client.')->group(function () {
    Route::get('/dashboard', [App\Http\Controllers\ClientDashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/search/medical-tests', [App\Http\Controllers\ClientDashboardController::class, 'searchMedicalTests'])->name('dashboard.search.medical-tests');
    Route::get('/dashboard/search/laboratories', [App\Http\Controllers\ClientDashboardController::class, 'searchLaboratories'])->name('dashboard.search.laboratories');

    // Patient-uploaded files for their medical record (optionally tied to an appointment)
    Route::post('/attachments', [App\Http\Controllers\ClientAttachmentController::class, 'store'])->name('attachments.store');
    Route::put('/attachments/{attachment}', [App\Http\Controllers\ClientAttachmentController::class, 'update'])->name('attachments.update');
    Route::delete('/attachments/{attachment}', [App\Http\Controllers\ClientAttachmentController::class, 'destroy'])->name('attachments.destroy');

    // All requests (pharmacy / lab / nursing)
    Route::get('/my-requests', [App\Http\Controllers\ClientMyRequestsController::class, 'index'])->name('requests.index');
    Route::get('/requests/pharmacy-lab/{clientRequest}', [App\Http\Controllers\ClientMyRequestsController::class, 'showClientRequest'])->name('requests.pharmacy-lab.show');
    Route::get('/requests/pharmacy-lab/{clientRequest}/edit', [App\Http\Controllers\ClientMyRequestsController::class, 'editClientRequest'])->name('requests.pharmacy-lab.edit');
    Route::put('/requests/pharmacy-lab/{clientRequest}', [App\Http\Controllers\ClientMyRequestsController::class, 'updateClientRequest'])->name('requests.pharmacy-lab.update');
    Route::delete('/requests/pharmacy-lab/{clientRequest}', [App\Http\Controllers\ClientMyRequestsController::class, 'destroyClientRequest'])->name('requests.pharmacy-lab.destroy');
    Route::post('/requests/pharmacy-lab/{clientRequest}/repeat', [App\Http\Controllers\ClientMyRequestsController::class, 'repeatClientRequest'])->middleware('service:pharmacy')->name('requests.pharmacy-lab.repeat');
    Route::delete('/requests/nurse/{home_nurse_request}', [App\Http\Controllers\ClientMyRequestsController::class, 'destroyNurseRequest'])->name('requests.nurse.destroy');
    Route::get('/requests/clinic/{appointment}', [App\Http\Controllers\ClientMyRequestsController::class, 'showAppointment'])->name('requests.clinic.show');
    Route::get('/requests/clinic/{appointment}/edit', [App\Http\Controllers\ClientMyRequestsController::class, 'editAppointment'])->name('requests.clinic.edit');
    Route::put('/requests/clinic/{appointment}', [App\Http\Controllers\ClientMyRequestsController::class, 'updateAppointment'])->name('requests.clinic.update');
    Route::delete('/requests/clinic/{appointment}', [App\Http\Controllers\ClientMyRequestsController::class, 'cancelAppointment'])->name('requests.clinic.cancel');

    // Test Requests
    Route::get('/test-requests/create/{type}', [App\Http\Controllers\ClientTestRequestController::class, 'create'])->middleware('service')->name('test-requests.create');
    Route::post('/test-requests/{type}', [App\Http\Controllers\ClientTestRequestController::class, 'store'])->middleware('service')->name('test-requests.store');

    // Medicine Requests (simple create page that posts to test-requests.store with type=medicine)
    Route::get('/medicine-requests/create', function (Request $request) {
        return view('client.medicine-requests.create');
    })->middleware('service:pharmacy')->name('medicine-requests.create');

    // Reviews
    Route::post('/reviews', [App\Http\Controllers\ClientReviewController::class, 'store'])->name('reviews.store');

    // My pregnancy: today's figures from the doctor's file + a due-date calculator.
    Route::get('/pregnancy', [App\Http\Controllers\ClientPregnancyController::class, 'index'])->name('pregnancy.index');

    // Home nurse requests
    Route::get('/nurse-requests', [App\Http\Controllers\ClientNurseRequestController::class, 'index'])->name('nurse-requests.index');
    Route::get('/nurse-visits', [App\Http\Controllers\ClientNurseRequestController::class, 'visitsList'])->name('nurse-visits.index');
    Route::post('visits/{visit}/rate', [App\Http\Controllers\ClientNurseRequestController::class, 'rateVisit'])->name('visits.rate');
    Route::get('/nurse-requests/create', [App\Http\Controllers\ClientNurseRequestController::class, 'create'])->middleware('service:nursing')->name('nurse-requests.create');
    Route::post('/nurse-requests', [App\Http\Controllers\ClientNurseRequestController::class, 'store'])->middleware('service:nursing')->name('nurse-requests.store');
    Route::get('/nurse-requests/{home_nurse_request}', [App\Http\Controllers\ClientNurseRequestController::class, 'show'])->name('nurse-requests.show');
    Route::get('/nurse-requests/{home_nurse_request}/edit', [App\Http\Controllers\ClientNurseRequestController::class, 'edit'])->name('nurse-requests.edit');
    Route::put('/nurse-requests/{home_nurse_request}', [App\Http\Controllers\ClientNurseRequestController::class, 'update'])->name('nurse-requests.update');

    // Nurse offers actions
    Route::put('/nurse-offers/{nurse_offer}/accept', [App\Http\Controllers\ClientNurseRequestController::class, 'acceptOffer'])->name('nurse-offers.accept');
    Route::put('/nurse-offers/{nurse_offer}/reject', [App\Http\Controllers\ClientNurseRequestController::class, 'rejectOffer'])->name('nurse-offers.reject');
    // Offers
    Route::get('/offers', [App\Http\Controllers\ClientOfferController::class, 'index'])->name('offers.index');
    Route::get('/offers/get', [App\Http\Controllers\ClientOfferController::class, 'getOffers'])->name('offers.get');
    Route::put('/offers/{offer}/accept', [App\Http\Controllers\ClientOfferController::class, 'accept'])->name('offers.accept');
    Route::put('/offers/{offer}/reject', [App\Http\Controllers\ClientOfferController::class, 'reject'])->name('offers.reject');
    Route::put('/orders/{order}/cancel', [App\Http\Controllers\ClientOrderController::class, 'cancel'])->name('orders.cancel');
    Route::post('/offers/direct', [App\Http\Controllers\ClientOfferController::class, 'createDirectOffer'])->middleware('service:test_lab')->name('offers.direct');

    // Addresses
    Route::get('/addresses', [App\Http\Controllers\ClientAddressController::class, 'index'])->name('addresses.index');
    Route::get('/addresses/create', [App\Http\Controllers\ClientAddressController::class, 'create'])->name('addresses.create');
    Route::post('/addresses', [App\Http\Controllers\ClientAddressController::class, 'store'])->name('addresses.store');
    Route::get('/addresses/{address}/edit', [App\Http\Controllers\ClientAddressController::class, 'edit'])->name('addresses.edit');
    Route::put('/addresses/{address}', [App\Http\Controllers\ClientAddressController::class, 'update'])->name('addresses.update');
    Route::delete('/addresses/{address}', [App\Http\Controllers\ClientAddressController::class, 'destroy'])->name('addresses.destroy');

    // Profile
    Route::get('/profile/edit', [App\Http\Controllers\ClientProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [App\Http\Controllers\ClientProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [App\Http\Controllers\ClientProfileController::class, 'destroy'])->name('profile.destroy');

    // Feedback
    Route::get('/feedback', [App\Http\Controllers\ClientFeedbackController::class, 'create'])->name('feedback.create');
    Route::post('/feedback', [App\Http\Controllers\ClientFeedbackController::class, 'store'])->name('feedback.store');
    Route::get('/feedback/history', [App\Http\Controllers\ClientFeedbackController::class, 'index'])->name('feedback.index');

    // Test Results
    Route::get('/test-results', [App\Http\Controllers\ClientTestResultController::class, 'index'])->name('test-results.index');

    // Prescriptions (written by doctors during clinic visits)
    Route::get('/prescriptions', [App\Http\Controllers\ClientPrescriptionController::class, 'index'])->name('prescriptions.index');
    Route::get('/prescriptions/{prescription}/print', [App\Http\Controllers\ClientPrescriptionController::class, 'print'])->name('prescriptions.print');

    // Orders
    Route::get('/orders', [App\Http\Controllers\ClientOrderController::class, 'index'])->name('orders.index');
    Route::post('/orders/{order}/review', [App\Http\Controllers\ClientOrderController::class, 'storeReview'])->name('orders.review');

    // Laboratories
    Route::get('/laboratories', [App\Http\Controllers\ClientLaboratoryController::class, 'index'])->name('laboratories.index');
    Route::get('/laboratories/{laboratory}/offers', [App\Http\Controllers\ClientLaboratoryController::class, 'offers'])->middleware('service:test_lab')->name('laboratories.offers');

    // Service Providers Search (Laboratories & Pharmacies)
    Route::get('/service-providers', [App\Http\Controllers\ClientServiceProviderController::class, 'index'])->name('service-providers.index');

    // Quotes
    Route::get('/quotes', [App\Http\Controllers\ClientQuoteController::class, 'index'])->name('quotes.index');
    Route::post('/quotes', [App\Http\Controllers\ClientQuoteController::class, 'store'])->name('quotes.store');

    // Doctor / Clinic reservation (حجز المواعيد)
    Route::get('/doctor-reservation', [App\Http\Controllers\ClientDoctorReservationController::class, 'index'])->middleware('service:doctor')->name('doctor-reservation.index');
    Route::get('/doctor-reservation/book/{clinic}', [App\Http\Controllers\ClientDoctorReservationController::class, 'book'])->middleware('service:doctor')->name('doctor-reservation.book');
    Route::post('/doctor-reservation', [App\Http\Controllers\ClientDoctorReservationController::class, 'store'])->middleware('service:doctor')->name('doctor-reservation.store');
    Route::get('/doctor-reservation/available-slots', [App\Http\Controllers\ClientDoctorReservationController::class, 'availableSlots'])->name('doctor-reservation.available-slots');

    // Chat with doctors the patient has visited recently.
    Route::get('/chat', [App\Http\Controllers\ClientChatController::class, 'index'])->name('chat.index');
    Route::get('/chat/threads', [App\Http\Controllers\ClientChatController::class, 'threads'])->name('chat.threads');
    Route::post('/chat/start/{doctor}', [App\Http\Controllers\ClientChatController::class, 'start'])->name('chat.start');
    Route::get('/chat/{conversation}/messages', [App\Http\Controllers\ClientChatController::class, 'messages'])->name('chat.messages');
    Route::post('/chat/{conversation}/messages', [App\Http\Controllers\ClientChatController::class, 'send'])->name('chat.send');
});

// Doctor Dashboard (auth + must have doctor profile)
Route::middleware(['auth', 'doctor'])->prefix('doctor')->name('doctor.')->group(function () {
    Route::get('/dashboard', [App\Http\Controllers\Doctor\DoctorDashboardController::class, 'index'])->name('dashboard');
    Route::get('/profile', [App\Http\Controllers\Doctor\DoctorProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [App\Http\Controllers\Doctor\DoctorProfileController::class, 'update'])->name('profile.update');
    Route::get('/clinics', [App\Http\Controllers\Doctor\DoctorClinicController::class, 'index'])->name('clinics.index');
    Route::get('/clinics/create', [App\Http\Controllers\Doctor\DoctorClinicController::class, 'create'])->name('clinics.create');
    Route::post('/clinics', [App\Http\Controllers\Doctor\DoctorClinicController::class, 'store'])->name('clinics.store');
    Route::get('/clinics/{clinic}', [App\Http\Controllers\Doctor\DoctorClinicController::class, 'show'])->name('clinics.show');
    Route::get('/clinics/{clinic}/edit', [App\Http\Controllers\Doctor\DoctorClinicController::class, 'edit'])->name('clinics.edit');
    Route::put('/clinics/{clinic}', [App\Http\Controllers\Doctor\DoctorClinicController::class, 'update'])->name('clinics.update');
    // Quick-add location lookups used by the clinic create/edit form.
    Route::post('/clinics/quick-city', [App\Http\Controllers\Doctor\DoctorClinicController::class, 'storeCity'])->name('clinics.quick-city');
    Route::post('/clinics/quick-area', [App\Http\Controllers\Doctor\DoctorClinicController::class, 'storeArea'])->name('clinics.quick-area');
    Route::get('/appointments', [App\Http\Controllers\Doctor\DoctorAppointmentController::class, 'index'])->name('appointments.index');
    Route::put('/appointments/{appointment}/status', [App\Http\Controllers\Doctor\DoctorAppointmentController::class, 'updateStatus'])->name('appointments.update-status');
    Route::get('/calendar', [App\Http\Controllers\Doctor\DoctorCalendarController::class, 'index'])->name('calendar.index');
    Route::post('/calendar/toggle-off', [App\Http\Controllers\Doctor\DoctorCalendarController::class, 'toggleOff'])->name('calendar.toggle-off');
    // Assistant accounts the doctor creates for their clinics (capped per clinic).
    Route::get('/staff', [App\Http\Controllers\Doctor\DoctorStaffController::class, 'index'])->name('staff.index');
    Route::post('/staff', [App\Http\Controllers\Doctor\DoctorStaffController::class, 'store'])->name('staff.store');
    Route::put('/staff/{assistant}', [App\Http\Controllers\Doctor\DoctorStaffController::class, 'update'])->name('staff.update');
    Route::patch('/staff/{assistant}/toggle-active', [App\Http\Controllers\Doctor\DoctorStaffController::class, 'toggleActive'])->name('staff.toggle-active');
    Route::delete('/staff/{assistant}', [App\Http\Controllers\Doctor\DoctorStaffController::class, 'destroy'])->name('staff.destroy');

    // Chat with patients. The doctor owns the switch; the window is counted
    // from each patient's last visit (see Doctor::chatOpenFor).
    Route::get('/chat', [App\Http\Controllers\Doctor\DoctorChatController::class, 'index'])->name('chat.index');
    Route::put('/chat/settings', [App\Http\Controllers\Doctor\DoctorChatController::class, 'updateSettings'])->name('chat.settings');
    Route::get('/chat/threads', [App\Http\Controllers\Doctor\DoctorChatController::class, 'threads'])->name('chat.threads');
    Route::get('/chat/{conversation}/messages', [App\Http\Controllers\Doctor\DoctorChatController::class, 'messages'])->name('chat.messages');
    Route::post('/chat/{conversation}/messages', [App\Http\Controllers\Doctor\DoctorChatController::class, 'send'])->name('chat.send');
});

// Offer routes — pharmacy / lab staff (and admins) only. They were open to guests.
Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/admin/offers/create/{request}', [OfferController::class, 'create'])->name('offers.create');
    Route::post('/offers', [OfferController::class, 'store'])->name('offers.store');
    Route::get('/offers/{offer}', [OfferController::class, 'show'])->name('offers.show');
});

// AJAX: a request's prescription images and medicines. These are health data: the
// patient, admins, and providers the request concerns only.
$visibleRequest = function ($id) {
    $request = ClientRequest::with('lines.medicine')->findOrFail($id);
    $user = Auth::user();
    abort_unless($user instanceof Client
        ? (int) $request->client_id === (int) $user->id
        : $request->visibleToStaff($user), 403);

    return $request;
};

Route::get('/api/client-requests/{id}/images', fn ($id) => response()->json(['images' => $visibleRequest($id)->images ?? []]))
    ->middleware('auth:web,client,sanctum');

Route::get('/api/client-requests/{id}/lines', function ($id) use ($visibleRequest) {
    $request = $visibleRequest($id);

    $lines = $request->lines->map(function ($line) {
        return [
            'medicine_id' => $line->medicine_id,
            'medicine_name' => $line->medicine->name ?? 'N/A',
            'quantity' => $line->quantity,
            'unit' => $line->unit,
        ];
    })->toArray();

    return response()->json(['lines' => $lines]);
})->middleware('auth:web,client,sanctum');

// Laboratory Dashboard (for laboratory owners)
// Laboratory Dashboard Routes
Route::middleware(['auth', 'active'])->prefix('laboratory')->name('laboratories.')->group(function () {
    Route::get('/dashboard', [App\Http\Controllers\LaboratoryDashboardController::class, 'index'])->name('dashboard');

    Route::post('/offers/{offer}/mark-paid', [App\Http\Controllers\LaboratoryOfferController::class, 'markAsPaid'])->name('offers.mark-paid');

    // Requests
    Route::get('/requests', [App\Http\Controllers\LaboratoryRequestController::class, 'index'])->name('requests.index');

    // Offers
    Route::get('/offers', [App\Http\Controllers\LaboratoryOfferController::class, 'index'])->name('offers.index');
    Route::get('/offers/accepted', [App\Http\Controllers\LaboratoryOfferController::class, 'accepted'])->name('offers.accepted');
    Route::put('/offers/{offer}/cancel', [App\Http\Controllers\LaboratoryOfferController::class, 'cancel'])->name('offers.cancel');
    Route::put('/offers/{offer}/vendor-status', [App\Http\Controllers\LaboratoryOfferController::class, 'updateVendorStatus'])->name('offers.update-vendor-status');
    Route::post('/offers/{offer}/attachments', [App\Http\Controllers\LaboratoryOfferController::class, 'uploadAttachment'])->name('offers.upload-attachment');
    Route::delete('/offers/{offer}/attachments/{attachment}', [App\Http\Controllers\LaboratoryOfferController::class, 'deleteAttachment'])->name('offers.delete-attachment');

    // Quotes
    Route::get('/quotes', [App\Http\Controllers\LaboratoryQuoteController::class, 'index'])->name('quotes.index');
    Route::put('/quotes/{quote}', [App\Http\Controllers\LaboratoryQuoteController::class, 'update'])->name('quotes.update');

    // Profile
    Route::get('/profile/edit', [App\Http\Controllers\LaboratoryProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile/{laboratory}', [App\Http\Controllers\LaboratoryProfileController::class, 'update'])->name('profile.update');

    // Users
    Route::get('/users/data', [App\Http\Controllers\LaboratoryUserController::class, 'data'])->name('users.data');
    Route::resource('users', App\Http\Controllers\LaboratoryUserController::class);

    // Test Prices
    Route::get('/test-prices', [App\Http\Controllers\LaboratoryTestPriceController::class, 'index'])->name('test-prices.index');
    Route::post('/test-prices/store-or-update', [App\Http\Controllers\LaboratoryTestPriceController::class, 'storeOrUpdate'])->name('test-prices.store-or-update');

    // Support Tickets
    Route::get('/support-tickets', [App\Http\Controllers\LaboratorySupportTicketController::class, 'create'])->name('support-tickets.create');
    Route::post('/support-tickets', [App\Http\Controllers\LaboratorySupportTicketController::class, 'store'])->name('support-tickets.store');
    Route::get('/support-tickets/history', [App\Http\Controllers\LaboratorySupportTicketController::class, 'index'])->name('support-tickets.index');
});

// Clinic staff dashboard (clinic manager account)
Route::middleware(['auth', 'clinic_staff'])->prefix('clinic')->name('clinic.')->group(function () {
    Route::get('/dashboard', [App\Http\Controllers\Clinic\ClinicDashboardController::class, 'index'])->name('dashboard');
});

// Pharmacy Dashboard Routes
Route::middleware(['auth', 'active'])->prefix('pharmacy')->name('pharmacies.')->group(function () {
	Route::get('/dashboard', [App\Http\Controllers\PharmacyDashboardController::class, 'index'])->name('dashboard');
	// Requests
	Route::get('/requests', [App\Http\Controllers\PharmacyRequestController::class, 'index'])->name('requests.index');
	// Offers
	Route::get('/offers', [App\Http\Controllers\PharmacyOfferController::class, 'index'])->name('offers.index');
	Route::get('/offers/accepted', [App\Http\Controllers\PharmacyOfferController::class, 'accepted'])->name('offers.accepted');
	Route::put('/offers/{offer}/withdraw', [App\Http\Controllers\PharmacyOfferController::class, 'withdraw'])->name('offers.withdraw');
	// Orders
	Route::get('/orders', [App\Http\Controllers\PharmacyOrderController::class, 'index'])->name('orders.index');
	Route::put('/orders/{order}/status', [App\Http\Controllers\PharmacyOrderController::class, 'updateStatus'])->name('orders.update-status');
	Route::put('/orders/{order}/mark-paid', [App\Http\Controllers\PharmacyOrderController::class, 'markPaid'])->name('orders.mark-paid');
	Route::put('/orders/{order}/cancel', [App\Http\Controllers\PharmacyOrderController::class, 'cancel'])->name('orders.cancel');
	Route::put('/orders/{order}/settle-cash', [App\Http\Controllers\PharmacyOrderController::class, 'settleCash'])->name('orders.settle-cash');
	Route::put('/orders/{order}/ready', [App\Http\Controllers\PharmacyOrderController::class, 'ready'])->name('orders.ready');
	Route::put('/orders/{order}/take-back', [App\Http\Controllers\PharmacyOrderController::class, 'takeBack'])->name('orders.take-back');
	Route::put('/orders/{order}/mark-unpaid', [App\Http\Controllers\PharmacyOrderController::class, 'markUnpaid'])->name('orders.mark-unpaid');
	Route::get('/orders/{order}/invoice', [App\Http\Controllers\PharmacyOrderController::class, 'invoice'])->name('orders.invoice');
	Route::put('/pause', [App\Http\Controllers\PharmacyDashboardController::class, 'togglePause'])->name('pause');
	Route::get('/reports', [App\Http\Controllers\PharmacyReportController::class, 'index'])->name('reports.index');
	Route::resource('staff', App\Http\Controllers\PharmacyStaffController::class)->only(['index', 'store', 'update', 'destroy']);
	Route::put('/orders/{order}/release-delivery', [App\Http\Controllers\PharmacyOrderController::class, 'releaseDelivery'])->name('orders.release-delivery');
	// Pharmacy Profile
	Route::get('/profile/edit', [App\Http\Controllers\PharmacyProfileController::class, 'edit'])->name('profile.edit');
	Route::put('/profile/{pharmacy}', [App\Http\Controllers\PharmacyProfileController::class, 'update'])->name('profile.update');
});

// Delivery people: take pharmacy orders, collect, deliver, bring the cash back.
Route::middleware(['auth', 'active'])->prefix('delivery')->name('delivery.')->group(function () {
    Route::get('/orders', [App\Http\Controllers\DeliveryController::class, 'index'])->name('orders.index');
    Route::put('/orders/{order}/take', [App\Http\Controllers\DeliveryController::class, 'take'])->name('orders.take');
    Route::put('/orders/{order}/release', [App\Http\Controllers\DeliveryController::class, 'release'])->name('orders.release');
    Route::put('/orders/{order}/status', [App\Http\Controllers\DeliveryController::class, 'updateStatus'])->name('orders.update-status');
    Route::put('/orders/{order}/problem', [App\Http\Controllers\DeliveryController::class, 'problem'])->name('orders.problem');
});

// Test offers: the one admin page labs also use, each for its own offers.
Route::middleware(['auth', 'active', 'admin:laboratory'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/medical-test-offers/data', [App\Http\Controllers\Admin\MedicalTestOfferController::class, 'data'])->name('medical-test-offers.data');
    Route::resource('medical-test-offers', App\Http\Controllers\Admin\MedicalTestOfferController::class);
});

// Admin routes (Blade-based admin panel)
Route::middleware([
    'auth',
    'active',
    \App\Http\Middleware\RedirectLaboratoryOwner::class,
    \App\Http\Middleware\RedirectPharmacyOwner::class,
    \App\Http\Middleware\RedirectClinicStaff::class,
    'admin',
])->prefix('admin')->name('admin.')->group(function () {
    // Redirect /admin to /admin/dashboard
    Route::get('/', function () {
        return redirect()->route('admin.dashboard');
    });

    // Dashboard
    Route::get('/dashboard', [App\Http\Controllers\Admin\DashboardController::class, 'index'])->name('dashboard');

    // Areas
    Route::resource('areas', App\Http\Controllers\Admin\AreaController::class);

    // Cities
    Route::resource('cities', App\Http\Controllers\Admin\CityController::class);

    // Governorates
    Route::resource('governorates', App\Http\Controllers\Admin\GovernorateController::class);

    // Providers network: search the external directory and import doctors/clinics
    Route::get('/providers-network', [App\Http\Controllers\Admin\ProvidersNetworkController::class, 'index'])->name('providers-network.index');
    Route::post('/providers-network/import', [App\Http\Controllers\Admin\ProvidersNetworkController::class, 'import'])->name('providers-network.import');

    // Medical Tests
    Route::get('/medical-tests/data', [App\Http\Controllers\Admin\MedicalTestController::class, 'data'])->name('medical-tests.data');
    Route::resource('medical-tests', App\Http\Controllers\Admin\MedicalTestController::class);

    // Medicines
    Route::get('/medicines/data', [App\Http\Controllers\Admin\MedicineController::class, 'data'])->name('medicines.data');
    Route::resource('medicines', App\Http\Controllers\Admin\MedicineController::class);

    // Users
    Route::resource('users', App\Http\Controllers\Admin\UserController::class);

    // Pharmacies
    Route::resource('pharmacies', App\Http\Controllers\Admin\PharmacyController::class);

    // A login for a pharmacy or lab that was added without one
    Route::get('/{type}/{id}/account/create', [App\Http\Controllers\Admin\ProviderAccountController::class, 'create'])
        ->whereIn('type', ['pharmacies', 'laboratories'])->whereNumber('id')->name('providers.account.create');
    Route::post('/{type}/{id}/account', [App\Http\Controllers\Admin\ProviderAccountController::class, 'store'])
        ->whereIn('type', ['pharmacies', 'laboratories'])->whereNumber('id')->name('providers.account.store');

    // Laboratories
    Route::get('/laboratories', [App\Http\Controllers\Admin\LaboratoryController::class, 'index'])->name('laboratories.index');
    Route::get('/laboratories/create', [App\Http\Controllers\Admin\LaboratoryController::class, 'create'])->name('laboratories.create');
    Route::post('/laboratories', [App\Http\Controllers\Admin\LaboratoryController::class, 'store'])->name('laboratories.store');
    Route::get('/laboratories/{laboratory}/edit', [App\Http\Controllers\Admin\LaboratoryController::class, 'edit'])->name('laboratories.edit');
    Route::put('/laboratories/{laboratory}', [App\Http\Controllers\Admin\LaboratoryController::class, 'update'])->name('laboratories.update');
    Route::patch('/laboratories/{laboratory}/toggle-active', [App\Http\Controllers\Admin\LaboratoryController::class, 'toggleActive'])->name('laboratories.toggle-active');
    Route::delete('/laboratories/{laboratory}', [App\Http\Controllers\Admin\LaboratoryController::class, 'destroy'])->name('laboratories.destroy');

    // Nurses
    Route::resource('nurses', App\Http\Controllers\Admin\NurseController::class);

    // Clients
    Route::resource('clients', App\Http\Controllers\Admin\ClientController::class);

    // Subscription requests from the public pricing page — the setup queue.
    Route::get('/subscription-requests', [App\Http\Controllers\Admin\SubscriptionRequestController::class, 'index'])->name('subscription-requests.index');
    Route::get('/subscription-requests/{subscriptionRequest}', [App\Http\Controllers\Admin\SubscriptionRequestController::class, 'show'])->name('subscription-requests.show');
    Route::patch('/subscription-requests/{subscriptionRequest}/status', [App\Http\Controllers\Admin\SubscriptionRequestController::class, 'updateStatus'])->name('subscription-requests.status');
    Route::delete('/subscription-requests/{subscriptionRequest}', [App\Http\Controllers\Admin\SubscriptionRequestController::class, 'destroy'])->name('subscription-requests.destroy');

    // Demo exit surveys: what visitors said about the trial on their way out.
    Route::get('/demo-surveys', [App\Http\Controllers\Admin\DemoSurveyController::class, 'index'])->name('demo-surveys.index');
    Route::delete('/demo-surveys/{demoSurvey}', [App\Http\Controllers\Admin\DemoSurveyController::class, 'destroy'])->name('demo-surveys.destroy');
    // The whole run — journey, answers and funnel record — rather than just
    // the comment attached to it.
    Route::delete('/demo-runs/{demoSession}', [App\Http\Controllers\Admin\DemoSurveyController::class, 'destroySession'])->name('demo-runs.destroy');

    // The "Try it free" invitation on the public site: whether to show it and
    // which demo deployment it points at.
    // What patients see of the pharmacy in offers
    Route::get('/offer-settings', [App\Http\Controllers\Admin\OfferSettingsController::class, 'edit'])->name('offer-settings.edit');
    Route::put('/offer-settings', [App\Http\Controllers\Admin\OfferSettingsController::class, 'update'])->name('offer-settings.update');
    Route::get('/service-settings', [App\Http\Controllers\Admin\ServiceSettingsController::class, 'edit'])->name('service-settings.edit');
    Route::put('/service-settings', [App\Http\Controllers\Admin\ServiceSettingsController::class, 'update'])->name('service-settings.update');

    Route::get('/demo-invite', [App\Http\Controllers\Admin\DemoInviteController::class, 'edit'])->name('demo-invite.edit');
    Route::put('/demo-invite', [App\Http\Controllers\Admin\DemoInviteController::class, 'update'])->name('demo-invite.update');

    // Feedback
    Route::get('/feedback', [App\Http\Controllers\Admin\FeedbackController::class, 'index'])->name('feedback.index');
    Route::get('/feedback/{feedback}', [App\Http\Controllers\Admin\FeedbackController::class, 'show'])->name('feedback.show');
    Route::put('/feedback/{feedback}', [App\Http\Controllers\Admin\FeedbackController::class, 'update'])->name('feedback.update');
    Route::delete('/feedback/{feedback}', [App\Http\Controllers\Admin\FeedbackController::class, 'destroy'])->name('feedback.destroy');

    // Support Tickets
    Route::get('/support-tickets', [App\Http\Controllers\Admin\SupportTicketController::class, 'index'])->name('support-tickets.index');
    Route::get('/support-tickets/{supportTicket}', [App\Http\Controllers\Admin\SupportTicketController::class, 'show'])->name('support-tickets.show');
    Route::put('/support-tickets/{supportTicket}', [App\Http\Controllers\Admin\SupportTicketController::class, 'update'])->name('support-tickets.update');
    Route::delete('/support-tickets/{supportTicket}', [App\Http\Controllers\Admin\SupportTicketController::class, 'destroy'])->name('support-tickets.destroy');

    // Client Requests
    Route::resource('client-requests', App\Http\Controllers\Admin\ClientRequestController::class);

    // Orders
    Route::resource('orders', App\Http\Controllers\Admin\OrderController::class);

    // Offers
    Route::resource('offers', App\Http\Controllers\Admin\OfferController::class);

    // Bonus Points
    Route::get('/bonus-points', [App\Http\Controllers\Admin\BonusPointController::class, 'index'])->name('bonus-points.index');

    // Charitable Organizations
    Route::resource('charitable-organizations', App\Http\Controllers\Admin\CharitableOrganizationController::class);

    // Specializations (for doctors)
    Route::resource('specializations', App\Http\Controllers\Admin\SpecializationController::class);

    // One-step clinic setup: doctor + clinic + assistant + demo data
    Route::get('/clinic-onboarding', [App\Http\Controllers\Admin\ClinicOnboardingController::class, 'create'])->name('clinic-onboarding.create');
    Route::post('/clinic-onboarding', [App\Http\Controllers\Admin\ClinicOnboardingController::class, 'store'])->name('clinic-onboarding.store');

    // Doctors, Clinics, Appointments
    Route::patch('/doctors/{doctor}/toggle-active', [App\Http\Controllers\Admin\DoctorController::class, 'toggleActive'])->name('doctors.toggle-active');
    // Grant a login to a doctor that was added without one.
    Route::get('/doctors/{doctor}/account/create', [App\Http\Controllers\Admin\DoctorController::class, 'createAccount'])->name('doctors.account.create');
    Route::post('/doctors/{doctor}/account', [App\Http\Controllers\Admin\DoctorController::class, 'storeAccount'])->name('doctors.account.store');
    // Printable login cards for the doctor and each of their assistants.
    Route::get('/doctors/{doctor}/credentials', [App\Http\Controllers\Admin\DoctorCredentialsController::class, 'show'])->name('doctors.credentials');
    Route::post('/doctors/{doctor}/credentials/{user}/password', [App\Http\Controllers\Admin\DoctorCredentialsController::class, 'resetPassword'])->name('doctors.credentials.password');
    Route::resource('doctors', App\Http\Controllers\Admin\DoctorController::class);

    Route::resource('clinics', App\Http\Controllers\Admin\ClinicController::class);

    // Medical centers (a center groups several clinics; clinics may have no doctor).
    Route::resource('medical-centers', App\Http\Controllers\Admin\MedicalCenterController::class)
        ->except(['show']);

    Route::get('/appointments/available-slots', [App\Http\Controllers\Admin\AppointmentController::class, 'availableSlots'])->name('appointments.available-slots');
    Route::resource('appointments', App\Http\Controllers\Admin\AppointmentController::class);
});
// Add this after your admin routes or create a separate nurse group

/*
|--------------------------------------------------------------------------
| Clinic Management System ("design" system, embedded)
|--------------------------------------------------------------------------
| A doctor's in-clinic workspace: kiosk check-in, waiting-room display, queue
| management, examination (diagnosis / prescription / medical requests). Shares
| rosheta's database. URL prefix "practice", route names "practice.*".
*/
Route::prefix('practice')->name('practice.')->group(function () {
    // ---- Public: self-service kiosk (per clinic) ----
    Route::prefix('kiosk/{clinic}')->name('kiosk.')->group(function () {
        Route::get('/', [App\Http\Controllers\Clinic\KioskController::class, 'welcome'])->name('welcome');
        Route::post('/lookup', [App\Http\Controllers\Clinic\KioskController::class, 'lookup'])->name('lookup');
        Route::get('/register', [App\Http\Controllers\Clinic\KioskController::class, 'register'])->name('register');
        Route::post('/register', [App\Http\Controllers\Clinic\KioskController::class, 'store'])->name('store');
        Route::post('/book', [App\Http\Controllers\Clinic\KioskController::class, 'book'])->name('book');
        Route::get('/ticket/{appointment}', [App\Http\Controllers\Clinic\KioskController::class, 'ticket'])->name('ticket');
        // A patient collecting their own prescription on the clinic printer, once.
        Route::get('/prescription', [App\Http\Controllers\Clinic\KioskController::class, 'prescription'])->name('prescription');
        Route::post('/prescription', [App\Http\Controllers\Clinic\KioskController::class, 'printPrescription'])->name('prescription.print');
    });

    // ---- Public: waiting-room display (per clinic) ----
    Route::prefix('display/{clinic}')->name('display.')->group(function () {
        Route::get('/', [App\Http\Controllers\Clinic\DisplayController::class, 'screen'])->name('screen');
        Route::get('/current', [App\Http\Controllers\Clinic\DisplayController::class, 'current'])->name('current');
        Route::post('/next', [App\Http\Controllers\Clinic\DisplayController::class, 'next'])->name('next');
    });

    // ---- Shared clinic staff (doctor or assistant) ----
    Route::middleware(['auth', 'clinic.role:doctor,assistant'])->group(function () {
        // Staff "assistant screen": counter + today's queue + check-in + call next.
        // Behind auth because it lists patient names (the public display doesn't).
        Route::get('/screen', [App\Http\Controllers\Clinic\AssistantScreenController::class, 'index'])->name('screen');
        Route::get('/screen/queue', [App\Http\Controllers\Clinic\AssistantScreenController::class, 'queue'])->name('screen.queue');
        // Per-user workspace navigation preference (buttons vs side menu).
        Route::post('/nav-style', [App\Http\Controllers\Clinic\NavPreferenceController::class, 'update'])->name('nav-style');
        Route::get('/patients/{patient}', [App\Http\Controllers\Clinic\PatientController::class, 'show'])->name('patients.show');
        Route::put('/patients/{patient}', [App\Http\Controllers\Clinic\PatientController::class, 'update'])->name('patients.update');
        Route::post('/appointments/{appointment}/status', [App\Http\Controllers\Clinic\AppointmentController::class, 'updateStatus'])->name('appointments.status');
        // Front-desk money: record payments and correct the visit type.
        Route::post('/appointments/{appointment}/collections', [App\Http\Controllers\Clinic\CollectionController::class, 'store'])->name('collections.store');
        Route::delete('/collections/{collection}', [App\Http\Controllers\Clinic\CollectionController::class, 'destroy'])->name('collections.destroy');
        Route::post('/appointments/{appointment}/type', [App\Http\Controllers\Clinic\CollectionController::class, 'updateType'])->name('appointments.type');
        Route::post('/appointments/{appointment}/price', [App\Http\Controllers\Clinic\CollectionController::class, 'updatePrice'])->name('appointments.price');
        // Medical insurance split for a visit (assign / update / remove).
        Route::post('/appointments/{appointment}/insurance', [App\Http\Controllers\Clinic\AppointmentInsuranceController::class, 'store'])->name('appointments.insurance.store');
        Route::delete('/appointments/{appointment}/insurance', [App\Http\Controllers\Clinic\AppointmentInsuranceController::class, 'destroy'])->name('appointments.insurance.destroy');
        // Chargeable extras added during the examination.
        Route::post('/appointments/{appointment}/items', [App\Http\Controllers\Clinic\AppointmentItemController::class, 'store'])->name('appointment-items.store');
        Route::delete('/appointment-items/{item}', [App\Http\Controllers\Clinic\AppointmentItemController::class, 'destroy'])->name('appointment-items.destroy');
        Route::get('/appointments/{appointment}/ticket', [App\Http\Controllers\Clinic\AppointmentController::class, 'ticket'])->name('appointments.ticket');
        Route::post('/appointments/{appointment}/attachments', [App\Http\Controllers\Clinic\AttachmentController::class, 'store'])->name('attachments.store');
        Route::delete('/attachments/{attachment}', [App\Http\Controllers\Clinic\AttachmentController::class, 'destroy'])->name('attachments.destroy');
        Route::get('/prescriptions/{prescription}/print', [App\Http\Controllers\Clinic\PrescriptionController::class, 'print'])->name('prescriptions.print');
        Route::get('/prescriptions/{prescription}/pdf', [App\Http\Controllers\Clinic\PrescriptionController::class, 'pdf'])->name('prescriptions.pdf');
        Route::post('/prescriptions/{prescription}/print-thermal', [App\Http\Controllers\Clinic\PrescriptionController::class, 'printThermal'])->name('prescriptions.print-thermal');
        Route::post('/notifications/broadcast', [App\Http\Controllers\Clinic\ClinicNotificationController::class, 'broadcast'])->name('notifications.broadcast');
        Route::post('/notifications/queue-position', [App\Http\Controllers\Clinic\ClinicNotificationController::class, 'queuePosition'])->name('notifications.queue');
    });

    // ---- Doctor's Assistant area ----
    Route::middleware(['auth', 'clinic.role:assistant'])->prefix('assistant')->name('assistant.')->group(function () {
        Route::get('/dashboard', [App\Http\Controllers\Clinic\AssistantDashboardController::class, 'index'])->name('dashboard');
        Route::get('/printer-status', [App\Http\Controllers\Clinic\AssistantDashboardController::class, 'printerStatus'])->name('printer.status');
        Route::post('/appointments', [App\Http\Controllers\Clinic\AppointmentController::class, 'store'])->name('appointments.store');
        Route::post('/appointments/{appointment}/print-ticket', [App\Http\Controllers\Clinic\AssistantDashboardController::class, 'printTicket'])->name('appointments.print-ticket');
        Route::post('/pending/confirm', [App\Http\Controllers\Clinic\AssistantDashboardController::class, 'confirmPending'])->name('pending.confirm');
        Route::post('/pending/cancel', [App\Http\Controllers\Clinic\AssistantDashboardController::class, 'cancelPending'])->name('pending.cancel');
    });

    // ---- Doctor area ----
    Route::middleware(['auth', 'clinic.role:doctor'])->prefix('doctor')->name('doctor.')->group(function () {
        Route::get('/dashboard', [App\Http\Controllers\Clinic\DoctorDashboardController::class, 'index'])->name('dashboard');
        Route::get('/clinic', [App\Http\Controllers\Clinic\ClinicController::class, 'edit'])->name('clinic.edit');
        Route::put('/clinic', [App\Http\Controllers\Clinic\ClinicController::class, 'update'])->name('clinic.update');
        Route::post('/clinic/switch', [App\Http\Controllers\Clinic\ClinicController::class, 'switchClinic'])->name('clinic.switch');
        Route::get('/appointments/{appointment}/examine', [App\Http\Controllers\Clinic\DoctorDashboardController::class, 'examine'])->name('examine');
        Route::put('/appointments/{appointment}/allergies', [App\Http\Controllers\Clinic\PatientController::class, 'updateAllergies'])->name('allergies.update');
        Route::put('/appointments/{appointment}/chronic-diseases', [App\Http\Controllers\Clinic\PatientController::class, 'updateChronicDiseases'])->name('chronic.update');
        Route::post('/appointments/{appointment}/diagnosis', [App\Http\Controllers\Clinic\DiagnosisController::class, 'store'])->name('diagnosis.store');
        // Notes pinned to a body part (teeth / skeleton / eyes) during an exam.
        Route::post('/appointments/{appointment}/chart-notes', [App\Http\Controllers\Clinic\ClinicalChartNoteController::class, 'store'])->name('chart-notes.store');
        Route::delete('/appointments/{appointment}/chart-notes/{note}', [App\Http\Controllers\Clinic\ClinicalChartNoteController::class, 'destroy'])->name('chart-notes.destroy');
        Route::put('/diagnoses/{diagnosis}', [App\Http\Controllers\Clinic\DiagnosisController::class, 'update'])->name('diagnoses.update');
        Route::post('/appointments/{appointment}/prescriptions', [App\Http\Controllers\Clinic\PrescriptionController::class, 'store'])->name('prescriptions.store');
        // Type-ahead over the medicines catalogue for the prescription form.
        Route::get('/medicines/search', App\Http\Controllers\Clinic\MedicineSearchController::class)->name('medicines.search');
        Route::post('/appointments/{appointment}/requests', [App\Http\Controllers\Clinic\MedicalRequestController::class, 'store'])->name('requests.store');
        Route::delete('/requests/{medicalRequest}', [App\Http\Controllers\Clinic\MedicalRequestController::class, 'destroy'])->name('requests.destroy');

        // Lab / radiology test results attached to the patient.
        Route::post('/appointments/{appointment}/tests', [App\Http\Controllers\Clinic\PatientTestController::class, 'store'])->name('tests.store');
        Route::delete('/tests/{patientTest}', [App\Http\Controllers\Clinic\PatientTestController::class, 'destroy'])->name('tests.destroy');

        // Custom examination-field values captured for a visit.
        Route::post('/appointments/{appointment}/examination-values', [App\Http\Controllers\Clinic\ExaminationValueController::class, 'store'])->name('examination-values.store');

        // Paediatric / newborn growth + vaccination record (paediatric clinics only).
        Route::post('/appointments/{appointment}/pediatric/measurement', [App\Http\Controllers\Clinic\PediatricRecordController::class, 'storeMeasurement'])->name('pediatric.measurement.store');
        Route::post('/appointments/{appointment}/pediatric/vaccinations', [App\Http\Controllers\Clinic\PediatricRecordController::class, 'storeVaccination'])->name('pediatric.vaccinations.store');
        Route::delete('/appointments/{appointment}/pediatric/vaccinations/{vaccination}', [App\Http\Controllers\Clinic\PediatricRecordController::class, 'destroyVaccination'])->name('pediatric.vaccinations.destroy');

        // Pregnancy follow-up: dating (recomputes today's gestational age) +
        // per-visit fetal/maternal data (women's clinics only).
        Route::post('/appointments/{appointment}/pregnancy/record', [App\Http\Controllers\Clinic\PregnancyRecordController::class, 'storeRecord'])->name('pregnancy.record.store');
        Route::post('/appointments/{appointment}/pregnancy/visit', [App\Http\Controllers\Clinic\PregnancyRecordController::class, 'storeVisit'])->name('pregnancy.visit.store');
        // Ultrasound findings log + reminders to the patient through the app.
        Route::post('/appointments/{appointment}/pregnancy/ultrasounds', [App\Http\Controllers\Clinic\PregnancyRecordController::class, 'storeUltrasound'])->name('pregnancy.ultrasounds.store');
        Route::delete('/appointments/{appointment}/pregnancy/ultrasounds/{ultrasound}', [App\Http\Controllers\Clinic\PregnancyRecordController::class, 'destroyUltrasound'])->name('pregnancy.ultrasounds.destroy');
        Route::post('/appointments/{appointment}/pregnancy/reminders', [App\Http\Controllers\Clinic\PregnancyRecordController::class, 'storeReminder'])->name('pregnancy.reminders.store');
        Route::delete('/appointments/{appointment}/pregnancy/reminders/{reminder}', [App\Http\Controllers\Clinic\PregnancyRecordController::class, 'cancelReminder'])->name('pregnancy.reminders.cancel');

        // Setup: clinical templates & custom examination fields.
        Route::get('/setup', [App\Http\Controllers\Clinic\SetupController::class, 'index'])->name('setup.index');
        Route::get('/setup/medical-plans', [App\Http\Controllers\Clinic\MedicalPlanController::class, 'index'])->name('setup.medical-plans');
        Route::post('/setup/medical-plans', [App\Http\Controllers\Clinic\MedicalPlanController::class, 'store'])->name('setup.medical-plans.store');
        Route::get('/setup/medical-plans/{medicalPlan}/edit', [App\Http\Controllers\Clinic\MedicalPlanController::class, 'edit'])->name('setup.medical-plans.edit');
        Route::put('/setup/medical-plans/{medicalPlan}', [App\Http\Controllers\Clinic\MedicalPlanController::class, 'update'])->name('setup.medical-plans.update');
        Route::delete('/setup/medical-plans/{medicalPlan}', [App\Http\Controllers\Clinic\MedicalPlanController::class, 'destroy'])->name('setup.medical-plans.destroy');
        Route::get('/setup/examination-fields', [App\Http\Controllers\Clinic\ExaminationFieldController::class, 'index'])->name('setup.examination-fields');
        Route::post('/setup/examination-fields', [App\Http\Controllers\Clinic\ExaminationFieldController::class, 'store'])->name('setup.examination-fields.store');
        Route::put('/setup/examination-fields/{examinationField}', [App\Http\Controllers\Clinic\ExaminationFieldController::class, 'update'])->name('setup.examination-fields.update');
        Route::delete('/setup/examination-fields/{examinationField}', [App\Http\Controllers\Clinic\ExaminationFieldController::class, 'destroy'])->name('setup.examination-fields.destroy');

        // Setup: expense categories (part of the expenses module).
        Route::get('/setup/expense-categories', [App\Http\Controllers\Clinic\ExpenseCategoryController::class, 'index'])->name('setup.expense-categories');
        Route::post('/setup/expense-settings', [App\Http\Controllers\Clinic\ExpenseCategoryController::class, 'updateSettings'])->name('setup.expense-settings');
        Route::post('/setup/expense-categories', [App\Http\Controllers\Clinic\ExpenseCategoryController::class, 'store'])->name('setup.expense-categories.store');
        Route::put('/setup/expense-categories/{category}', [App\Http\Controllers\Clinic\ExpenseCategoryController::class, 'update'])->name('setup.expense-categories.update');
        Route::delete('/setup/expense-categories/{category}', [App\Http\Controllers\Clinic\ExpenseCategoryController::class, 'destroy'])->name('setup.expense-categories.destroy');

        // Expenses: clinic spending with categories, receipts & part-payments.
        Route::get('/expenses', [App\Http\Controllers\Clinic\ExpenseController::class, 'index'])->name('expenses.index');
        Route::get('/expenses/create', [App\Http\Controllers\Clinic\ExpenseController::class, 'create'])->name('expenses.create');
        Route::get('/expenses/export', [App\Http\Controllers\Clinic\ExpenseController::class, 'export'])->name('expenses.export');
        Route::post('/expenses', [App\Http\Controllers\Clinic\ExpenseController::class, 'store'])->name('expenses.store');
        Route::get('/expenses/{expense}', [App\Http\Controllers\Clinic\ExpenseController::class, 'show'])->name('expenses.show');
        Route::get('/expenses/{expense}/edit', [App\Http\Controllers\Clinic\ExpenseController::class, 'edit'])->name('expenses.edit');
        Route::put('/expenses/{expense}', [App\Http\Controllers\Clinic\ExpenseController::class, 'update'])->name('expenses.update');
        Route::delete('/expenses/{expense}', [App\Http\Controllers\Clinic\ExpenseController::class, 'destroy'])->name('expenses.destroy');
        Route::post('/expenses/{expense}/payments', [App\Http\Controllers\Clinic\ExpensePaymentController::class, 'store'])->name('expenses.payments.store');
        Route::delete('/expense-payments/{payment}', [App\Http\Controllers\Clinic\ExpensePaymentController::class, 'destroy'])->name('expenses.payments.destroy');

        // Vendors / suppliers: directory, statements & exports.
        Route::get('/vendors', [App\Http\Controllers\Clinic\VendorController::class, 'index'])->name('vendors.index');
        Route::post('/vendors', [App\Http\Controllers\Clinic\VendorController::class, 'store'])->name('vendors.store');
        Route::get('/vendors/{vendor}/edit', [App\Http\Controllers\Clinic\VendorController::class, 'edit'])->name('vendors.edit');
        Route::put('/vendors/{vendor}', [App\Http\Controllers\Clinic\VendorController::class, 'update'])->name('vendors.update');
        Route::delete('/vendors/{vendor}', [App\Http\Controllers\Clinic\VendorController::class, 'destroy'])->name('vendors.destroy');
        Route::get('/vendors/{vendor}/statement', [App\Http\Controllers\Clinic\VendorController::class, 'statement'])->name('vendors.statement');
        Route::get('/vendors/{vendor}/statement/export', [App\Http\Controllers\Clinic\VendorController::class, 'exportStatement'])->name('vendors.statement.export');

        // Recurring expenses (rent, salaries…) and the manual generate action.
        Route::get('/recurring-expenses', [App\Http\Controllers\Clinic\RecurringExpenseController::class, 'index'])->name('recurring.index');
        Route::post('/recurring-expenses', [App\Http\Controllers\Clinic\RecurringExpenseController::class, 'store'])->name('recurring.store');
        Route::post('/recurring-expenses/generate', [App\Http\Controllers\Clinic\RecurringExpenseController::class, 'generate'])->name('recurring.generate');
        Route::get('/recurring-expenses/{recurring}/edit', [App\Http\Controllers\Clinic\RecurringExpenseController::class, 'edit'])->name('recurring.edit');
        Route::put('/recurring-expenses/{recurring}', [App\Http\Controllers\Clinic\RecurringExpenseController::class, 'update'])->name('recurring.update');
        Route::delete('/recurring-expenses/{recurring}', [App\Http\Controllers\Clinic\RecurringExpenseController::class, 'destroy'])->name('recurring.destroy');

        // Monthly budgets vs. actual.
        Route::get('/budgets', [App\Http\Controllers\Clinic\ExpenseBudgetController::class, 'index'])->name('budgets.index');
        Route::post('/budgets', [App\Http\Controllers\Clinic\ExpenseBudgetController::class, 'store'])->name('budgets.store');

        // Finance overview: income vs. expenses (profit & loss).
        Route::get('/finance', [App\Http\Controllers\Clinic\FinanceReportController::class, 'overview'])->name('finance.overview');
        Route::get('/finance/export', [App\Http\Controllers\Clinic\FinanceReportController::class, 'export'])->name('finance.export');

        // Manager: money & insurance reporting (doctor only).
        Route::get('/manager', [App\Http\Controllers\Clinic\ManagerController::class, 'index'])->name('manager.index');
        Route::get('/manager/collections', [App\Http\Controllers\Clinic\ManagerController::class, 'collections'])->name('manager.collections');
        Route::get('/manager/patients', [App\Http\Controllers\Clinic\ManagerController::class, 'patients'])->name('manager.patients');
        Route::get('/manager/insurance-collections', [App\Http\Controllers\Clinic\ManagerController::class, 'insuranceCollections'])->name('manager.insurance-collections');
        Route::post('/manager/insurance-collections', [App\Http\Controllers\Clinic\ManagerController::class, 'storeInsuranceCollection'])->name('manager.insurance-collections.store');
        Route::get('/manager/insurance-report', [App\Http\Controllers\Clinic\ManagerController::class, 'insuranceReport'])->name('manager.insurance-report');
    });

    // ---- Dental Lab module (dental clinics only; doctor or assistant) ----
    Route::middleware(['auth', 'clinic.role:doctor,assistant', 'clinic.dental'])
        ->prefix('dental-lab')->name('dental-lab.')->group(function () {
            // Module landing → the orders list.
            Route::get('/', fn () => redirect()->route('practice.dental-lab.orders.index'))->name('index');

            Route::resource('labs', App\Http\Controllers\Clinic\DentalLabController::class)->except(['show']);
            // Per-lab account statement: that lab's orders, payments and balance.
            Route::get('/labs/{lab}/statement', [App\Http\Controllers\Clinic\DentalLabController::class, 'statement'])->name('labs.statement');
            // Orders / payments exports (PDF + Excel/CSV) over a date range.
            Route::get('/exports/orders', [App\Http\Controllers\Clinic\DentalLabController::class, 'exportOrders'])->name('exports.orders');
            Route::get('/exports/payments', [App\Http\Controllers\Clinic\DentalLabController::class, 'exportPayments'])->name('exports.payments');

            // A patient's teeth marks (condition/treatment) for the order chart.
            Route::get('/patient-marks/{client}', [App\Http\Controllers\Clinic\DentalLabOrderController::class, 'patientMarks'])->name('patient-marks');

            Route::resource('orders', App\Http\Controllers\Clinic\DentalLabOrderController::class);
            // Set the order to any workflow status (not just the next one).
            Route::post('/orders/{order}/status', [App\Http\Controllers\Clinic\DentalLabOrderController::class, 'setStatus'])->name('orders.status');
            // Mark a received material line used (out of stock) or return it.
            Route::post('/orders/{order}/items/{item}/toggle-used', [App\Http\Controllers\Clinic\DentalLabOrderController::class, 'toggleItemUsed'])->name('orders.items.toggle-used');
            Route::post('/orders/{order}/payments', [App\Http\Controllers\Clinic\DentalLabPaymentController::class, 'store'])->name('orders.payments.store');
            Route::delete('/payments/{payment}', [App\Http\Controllers\Clinic\DentalLabPaymentController::class, 'destroy'])->name('payments.destroy');
            // Patient → clinic payments for an order (clinic receivable).
            Route::post('/orders/{order}/patient-payments', [App\Http\Controllers\Clinic\DentalPatientPaymentController::class, 'store'])->name('orders.patient-payments.store');
            Route::delete('/patient-payments/{patientPayment}', [App\Http\Controllers\Clinic\DentalPatientPaymentController::class, 'destroy'])->name('patient-payments.destroy');

            // Clinic's own custom catalog items (on top of the shared catalog).
            Route::get('/items', [App\Http\Controllers\Clinic\DentalItemController::class, 'index'])->name('items.index');
            Route::post('/items', [App\Http\Controllers\Clinic\DentalItemController::class, 'store'])->name('items.store');
            Route::put('/items/{item}', [App\Http\Controllers\Clinic\DentalItemController::class, 'update'])->name('items.update');
            Route::delete('/items/{item}', [App\Http\Controllers\Clinic\DentalItemController::class, 'destroy'])->name('items.destroy');

            // Materials stock.
            Route::get('/stock', [App\Http\Controllers\Clinic\DentalStockController::class, 'index'])->name('stock.index');
            Route::get('/stock/export', [App\Http\Controllers\Clinic\DentalStockController::class, 'export'])->name('stock.export');
            Route::post('/stock', [App\Http\Controllers\Clinic\DentalStockController::class, 'store'])->name('stock.store');
            Route::put('/stock/{stockItem}', [App\Http\Controllers\Clinic\DentalStockController::class, 'update'])->name('stock.update');
            Route::post('/stock/{stockItem}/adjust', [App\Http\Controllers\Clinic\DentalStockController::class, 'adjust'])->name('stock.adjust');
        });
});



/*
|--------------------------------------------------------------------------
| Demo sandbox
|--------------------------------------------------------------------------
| A visitor can open a fully populated clinic with no signup, try the doctor
| and assistant workspaces, and have every trace hard-deleted when they end.
|
| Everything lives under the "demo" prefix on purpose: StartDemoSession keys
| off the request path (and afterwards a signed cookie), so it can point the
| request at the demo database BEFORE the session starts.
| See docs/demo-sandbox/RUNBOOK.md.
*/
Route::prefix('demo')->name('demo.')->group(function () {
    Route::post('/start', [App\Http\Controllers\DemoController::class, 'start'])->name('start');
    Route::get('/preparing', [App\Http\Controllers\DemoController::class, 'preparing'])->name('preparing');
    Route::post('/build', [App\Http\Controllers\DemoController::class, 'build'])->name('build');
    Route::post('/switch-role', [App\Http\Controllers\DemoController::class, 'switchRole'])->name('switch-role');
    Route::post('/reset', [App\Http\Controllers\DemoController::class, 'reset'])->name('reset');
    Route::post('/end', [App\Http\Controllers\DemoController::class, 'end'])->name('end');
    Route::get('/ended', [App\Http\Controllers\DemoController::class, 'ended'])->name('ended');
    Route::get('/status', [App\Http\Controllers\DemoController::class, 'status'])->name('status');

    // The three exit questions on the "demo ended" page. Throttled because it
    // is the one public write in the sandbox that outlives the sandbox.
    Route::post('/survey', [App\Http\Controllers\DemoSurveyController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('survey');

    // "What the printer would have produced." A demo tenant has no staff phone
    // and no Bluetooth printer, so the thermal prints are shown on screen
    // instead of pushed to hardware. Under /demo on purpose: these read the
    // demo database, and they 404 outside a running demo.
    Route::middleware(['auth', 'clinic.role:doctor,assistant'])->prefix('print')->name('print.')->group(function () {
        Route::get('/ticket/{appointment}', [App\Http\Controllers\DemoPrintPreviewController::class, 'ticket'])->name('ticket');
        Route::get('/prescription/{prescription}', [App\Http\Controllers\DemoPrintPreviewController::class, 'prescription'])->name('prescription');
        Route::get('/sheet/{prescription}', [App\Http\Controllers\DemoPrintPreviewController::class, 'sheet'])->name('sheet');
    });
});
