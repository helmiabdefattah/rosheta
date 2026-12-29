<?php

namespace App\Services;

use App\Models\Client;
use App\Models\ClientAddress;
use App\Models\ClientRequest;
use App\Models\ClientRequestLine;
use App\Models\Laboratory;
use App\Models\MedicalTestOffer;
use App\Models\Offer;
use App\Models\OfferLine;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * A patient taking up an offer a lab has published (medical_test_offers) — shared
 * by the website and the app. Prices always come from the published offer, never
 * from the browser. Pharmacies publish no such offers, so this is for tests only.
 */
class DirectLabOffer
{
    public function create(Request $http, Client $client): Offer
    {
        $data = $http->validate([
            'type' => 'required|in:test',
            'note' => 'nullable|string|max:1000',
            'laboratory_id' => ['required', Rule::exists('laboratories', 'id')->where('is_active', true)],
            'client_address_id' => ['nullable', Rule::exists('client_addresses', 'id')->where('client_id', $client->id)],
            'lines' => 'required|array|min:1',
            'lines.*.medical_test_id' => 'required|integer|distinct',
            'lines.*.quantity' => 'nullable|integer|min:1|max:20',
        ]);

        $published = MedicalTestOffer::where('laboratory_id', $data['laboratory_id'])
            ->whereIn('medical_test_id', array_column($data['lines'], 'medical_test_id'))
            ->get()->keyBy('medical_test_id');

        $lines = collect($data['lines'])->map(function ($line) use ($published) {
            $offer = $published->get($line['medical_test_id']);
            if (! $offer) {
                throw ValidationException::withMessages(['lines' => app()->getLocale() === 'ar'
                    ? 'هذا العرض لم يعد متاحًا لدى المعمل.'
                    : 'The lab no longer has this offer.']);
            }

            return [
                'item_type' => 'test',
                'medical_test_id' => $offer->medical_test_id,
                'quantity' => $line['quantity'] ?? 1,
                'unit' => 'test',
                'price' => $offer->offer_price ?? round($offer->price * (1 - $offer->discount / 100), 2),
            ];
        });

        // offers.user_id is a staff user: the lab's, not the patient.
        $laboratory = Laboratory::find($data['laboratory_id']);
        $userId = $laboratory->user_id ?? User::where('laboratory_id', $laboratory->id)->value('id');
        if (! $userId) {
            throw ValidationException::withMessages(['laboratory_id' => app()->getLocale() === 'ar'
                ? 'هذا المعمل لا يستقبل طلبات حاليًا.'
                : 'This lab is not taking orders at the moment.']);
        }

        return DB::transaction(function () use ($data, $client, $lines, $laboratory, $userId) {
            $request = ClientRequest::create([
                'client_id' => $client->id,
                'client_address_id' => $data['client_address_id'] ?? null,
                'note' => $data['note'] ?? null,
                'status' => 'confirmed',
                'type' => 'test',
            ]);
            $offer = Offer::create([
                'client_request_id' => $request->id,
                'laboratory_id' => $laboratory->id,
                'user_id' => $userId,
                'status' => 'accepted',
                'vendor_status' => 'preparing',
                'total_price' => $lines->sum(fn ($l) => $l['quantity'] * $l['price']),
                'request_type' => 'test',
            ]);
            foreach ($lines as $line) {
                ClientRequestLine::create(['client_request_id' => $request->id] + collect($line)->except('price')->all());
                OfferLine::create(['offer_id' => $offer->id] + $line);
            }

            return $offer->load(['request.lines', 'medicineLines.medicine', 'testLines.medicalTest', 'pharmacy', 'laboratory']);
        });
    }
}
