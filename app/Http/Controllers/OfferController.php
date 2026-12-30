<?php

namespace App\Http\Controllers;

use App\Models\ClientRequest;
use App\Models\Laboratory;
use App\Models\MedicalTest;
use App\Models\Medicine;
use App\Models\Offer;
use App\Models\OfferLine;
use App\Models\Pharmacy;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class OfferController extends Controller
{
    public function create(Request $request, $id)
    {
        $clientRequest = ClientRequest::with(['client', 'address', 'client.insuranceCompany', 'insuranceCompany'])->findOrFail($id);

        // Closed meanwhile, or already offered on: say so now, not after filling the form.
        if ($closed = $this->closedReason($clientRequest, auth()->user()->pharmacy_id, auth()->user()->laboratory_id)) {
            return redirect()->route(match (true) {
                (bool) auth()->user()->pharmacy_id => 'pharmacies.requests.index',
                (bool) auth()->user()->laboratory_id => 'laboratories.requests.index',
                default => 'admin.client-requests.index',
            })->with('error', $closed);
        }
        abort_unless($clientRequest->visibleToStaff(auth()->user()), 403);

        $clientRequest->load(['lines.medicine', 'lines.medicalTest']);
        if (auth()->user()->pharmacy_id) {
            $clientRequest->maskForPharmacy();
        } elseif (auth()->user()->laboratory_id) {
            $clientRequest->maskForLaboratory();
        }

        // Prepare tests array
        $tests = MedicalTest::get()->mapWithKeys(function ($test) {
            return [$test->id => [
                'test_name_en' => $test->test_name_en,
                'test_name_ar' => $test->test_name_ar,
                'test_description' => $test->test_description,
                'conditions' => $test->conditions
            ]];
        })->toArray();

        // Medicines are searched live in the form (the whole catalogue — 25k+ rows —
        // used to be embedded in the page and in every line's dropdown).
        $medicines = [];

        $pharmacies = [];
        $laboratories = [];

        if ($clientRequest->type === 'test' || $clientRequest->type === 'radiology') {
            // User-specific or all laboratories
            if (auth()->user()->laboratory_id) {
                $laboratories = Laboratory::where('id', auth()->user()->laboratory_id)
                    ->pluck('name', 'id');
            } else {
                $laboratories = Laboratory::pluck('name', 'id');
            }
        } elseif ($clientRequest->type === 'medicine') {
            if (auth()->user()->pharmacy_id) {
                $pharmacies = Pharmacy::where('id', auth()->user()->pharmacy_id)
                    ->pluck('name', 'id');
            } else {
                $pharmacies = Pharmacy::pluck('name', 'id');
            }
        }

        $users = [];
        $clientRequests = [];

        // Get laboratory if user is a laboratory owner
        $laboratory = null;
        $testPrices = [];
        if (auth()->user()->laboratory_id) {
            $laboratory = Laboratory::find(auth()->user()->laboratory_id);

            // Get test prices for this laboratory
            $testPrices = \App\Models\LaboratoryTestPrice::where('laboratory_id', $laboratory->id)
                ->pluck('price', 'medical_test_id')
                ->toArray();
        }

        // The offer starts with everything the patient asked for, priced at the
        // official price (pharmacy) or the lab's own price list — the provider
        // only adjusts. (The view expected this list but it was never passed, so
        // offers started empty and "Add all" did nothing.)
        $isLabRequest = in_array($clientRequest->type, ['test', 'radiology'], true);
        $linesData = $clientRequest->lines->map(function ($line) use ($isLabRequest, $testPrices) {
            if ($isLabRequest) {
                return $line->medical_test_id ? [
                    'medical_test_id' => $line->medical_test_id,
                    'test_name_en' => $line->medicalTest->test_name_en ?? '',
                    'test_name_ar' => $line->medicalTest->test_name_ar ?? '',
                    'price' => $testPrices[$line->medical_test_id] ?? '',
                    'dosage_form' => 'test',
                ] : null;
            }

            return $line->medicine_id ? [
                'medicine_id' => $line->medicine_id,
                'medicine_name' => $line->medicine->name ?? '',
                'dosage_form' => $line->medicine->dosage_form ?? '',
                'quantity' => $line->quantity ?: 1,
                'unit' => $line->unit ?: 'box',
                'old_price' => $line->medicine->price ?? '',
                'price' => $line->medicine->price ?? '',
            ] : null;
        })->filter()->values()->all();

        // Get existing offers for this request. Admins only: a provider must not
        // see who else offered, or for how much.
        $existingOffers = ! auth()->user()->is_admin ? collect() : Offer::where('client_request_id', $clientRequest->id)
            ->with([
                'pharmacy:id,name',
                'laboratory:id,name',
                'user:id,name',
                'lines.medicine:id,name',
                'lines.medicalTest:id,test_name_en,test_name_ar',
            ])
            ->orderBy('created_at', 'desc')
            ->get();

        return view('admin.offers.create', compact(
            'medicines',
            'tests',
            'pharmacies',
            'laboratories',
            'users',
            'clientRequest',
            'clientRequests',
            'laboratory',
            'existingOffers',
            'testPrices',
            'linesData'
        ));
    }
    /**
     * A pharmacy / lab (or an admin on its behalf) sends an offer on a pending
     * request. Staff of a pharmacy or lab always offer as their own — the
     * pharmacy_id / laboratory_id in the form is only used for admins.
     */
    public function store(Request $request)
    {
        $user = Auth::user();
        $ar = app()->getLocale() === 'ar';

        $validated = $request->validate([
            'client_request_id' => 'required|exists:client_requests,id',
            'visit_price' => 'nullable|numeric|min:0|max:100000',
            'insurance_supported' => 'nullable|boolean',
            'note' => 'nullable|string|max:500',
            'delivery_minutes' => ['nullable', Rule::in(array_keys(Offer::deliveryTimes()))],
            'offer_lines' => 'required|array|min:1',
            'offer_lines.*.price' => 'required|numeric|min:0|max:1000000',
        ]);

        $clientRequest = ClientRequest::findOrFail($validated['client_request_id']);
        $isLab = in_array($clientRequest->type, ['test', 'radiology'], true);

        if ($isLab) {
            $request->validate([
                'laboratory_id' => $user->laboratory_id ? 'nullable' : 'required|exists:laboratories,id',
                'offer_lines.*.medical_test_id' => $clientRequest->type === 'test' ? 'required|exists:medical_tests,id' : 'nullable',
            ]);
        } else {
            $request->validate([
                'pharmacy_id' => $user->pharmacy_id ? 'nullable' : 'required|exists:pharmacies,id',
                'offer_lines.*.medicine_id' => 'required|exists:medicines,id',
                'offer_lines.*.quantity' => 'nullable|integer|min:1|max:1000',
                'offer_lines.*.unit' => 'nullable|string|max:20',
                'offer_lines.*.dose' => 'nullable|string|max:100',
                'offer_lines.*.frequency' => 'nullable|string|max:100',
                'offer_lines.*.duration' => 'nullable|string|max:100',
                'offer_lines.*.start_after_days' => 'nullable|integer|min:0|max:365',
                'offer_lines.*.advice' => 'nullable|string|max:500',
                'offer_lines.*.conflicts' => 'nullable|string|max:500',
                // 0 is free delivery: it must be the pharmacy's choice, not a forgotten field.
                'visit_price' => 'required',
            ], ['visit_price.required' => $ar ? 'اكتب سعر التوصيل (0 إذا كان مجانيًا).' : 'Enter the delivery fee (0 if it is free).']);
        }

        $laboratoryId = $isLab ? ($user->laboratory_id ?: $request->laboratory_id) : null;
        $pharmacyId = $isLab ? null : ($user->pharmacy_id ?: $request->pharmacy_id);

        // Only an open request can be offered on, and only once per provider.
        if ($closed = $this->closedReason($clientRequest, $pharmacyId, $laboratoryId)) {
            return back()->withErrors(['error' => $closed])->withInput();
        }
        abort_unless($clientRequest->visibleToStaff($user), 403);

        // Pharmacies charge a delivery fee; labs choose a home-visit option.
        $visitPrice = $isLab
            ? match ($request->input('home_visit_type')) {
                'free_visit' => 0,
                'price' => $request->input('visit_price', 0),
                default => null,
            }
            : (float) $request->input('visit_price');

        // The patient pays what the lines and the fee add up to, whatever the browser sent.
        $total = (float) $visitPrice + collect($request->offer_lines)->sum(
            fn ($line) => $line['price'] * ($isLab ? 1 : ($line['quantity'] ?? 1)));

        $offer = DB::transaction(function () use ($request, $validated, $isLab, $total, $clientRequest, $visitPrice, $laboratoryId, $pharmacyId) {
            $offer = Offer::create([
                'client_request_id' => $clientRequest->id,
                'request_type' => $clientRequest->type,
                'total_price' => $total,
                'visit_price' => $visitPrice,
                'insurance_supported' => $request->boolean('insurance_supported'),
                'user_id' => auth()->id(),
                'status' => 'pending',
                'laboratory_id' => $laboratoryId,
                'pharmacy_id' => $pharmacyId,
                'note' => $validated['note'] ?? null,
                'delivery_minutes' => $isLab ? null : ($validated['delivery_minutes'] ?? null),
            ]);

            foreach ($request->offer_lines as $line) {
                if ($clientRequest->type === 'radiology') {
                    // Radiology items are stored in medical_test_id too.
                    OfferLine::create([
                        'offer_id' => $offer->id,
                        'item_type' => 'radiology',
                        'price' => $line['price'],
                        'medical_test_id' => $line['radiology_id'] ?? null,
                        'medicine_id' => null,
                        'quantity' => 1,
                        'unit' => 'test',
                    ]);
                } else {
                    $isMedicine = $clientRequest->type === 'medicine';
                    OfferLine::create([
                        'offer_id' => $offer->id,
                        'item_type' => $isMedicine ? 'medicine' : 'test',
                        'price' => $line['price'],
                        'medical_test_id' => $isMedicine ? null : ($line['medical_test_id'] ?? null),
                        'medicine_id' => $isMedicine ? $line['medicine_id'] : null,
                        'quantity' => $isMedicine ? ($line['quantity'] ?? 1) : 1,
                        'unit' => $isMedicine ? ($line['unit'] ?? 'box') : 'test',
                    ] + ($isMedicine ? array_intersect_key($line, array_flip(OfferLine::DIRECTIONS)) : []));
                }
            }

            return $offer;
        });

        // Tell the patient only once the offer and its lines are saved.
        $offer->load(['request.client', 'pharmacy', 'laboratory', 'user']);
        if ($offer->request->client) {
            try {
                $offer->request->client->notify(new \App\Notifications\OfferCreatedNotification($offer));
            } catch (\Throwable $e) {
                \Log::error('Failed to dispatch OfferCreatedNotification', ['offer_id' => $offer->id, 'error' => $e->getMessage()]);
            }
        }

        $successMessage = $ar ? 'تم إنشاء العرض بنجاح' : 'Offer created successfully.';

        if ($user->laboratory_id) {
            return redirect()->route('laboratories.dashboard')->with('success', $successMessage);
        }
        if ($user->pharmacy_id) {
            return redirect()->route('pharmacies.dashboard')->with('success', $successMessage);
        }

        return redirect()->route('admin.client-requests.index')->with('success', $successMessage);
    }

    /** Why this provider cannot offer on the request (any more), or null when they can. */
    private function closedReason(ClientRequest $clientRequest, $pharmacyId, $laboratoryId): ?string
    {
        $ar = app()->getLocale() === 'ar';

        if ($clientRequest->status !== 'pending') {
            return $ar ? 'هذا الطلب لم يعد متاحًا لتقديم عروض.' : 'This request is no longer open for offers.';
        }

        // An admin opening the form has not picked a provider yet.
        $alreadyOffered = ($pharmacyId || $laboratoryId) && Offer::where('client_request_id', $clientRequest->id)
            ->when($pharmacyId, fn ($q) => $q->where('pharmacy_id', $pharmacyId))
            ->when($laboratoryId, fn ($q) => $q->where('laboratory_id', $laboratoryId))
            ->whereIn('status', $laboratoryId ? ['pending', 'accepted'] : ['pending', 'accepted', 'cancelled'])
            ->exists();

        return $alreadyOffered
            ? ($ar ? 'لقد قدّمت عرضًا على هذا الطلب بالفعل.' : 'You have already sent an offer on this request.')
            : null;
    }

    public function show(Offer $offer)
    {
        $user = auth()->user();
        abort_unless($user->is_admin
            || ($user->pharmacy_id && (int) $offer->pharmacy_id === (int) $user->pharmacy_id)
            || ($user->laboratory_id && (int) $offer->laboratory_id === (int) $user->laboratory_id), 403);

        $offer->load([
            'request.client',
            'request.lines.medicine',
            'request.lines.medicalTest', // tests and radiology both live in medical_test_id
            'pharmacy',
            'laboratory',
            'user'
        ]);

        return view('offers.show', compact('offer'));
    }

}
