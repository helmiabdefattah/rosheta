<?php

namespace Tests\Concerns;

use App\Models\Client;
use App\Models\ClientAddress;
use App\Models\ClientRequest;
use App\Models\Medicine;
use App\Models\Offer;
use App\Models\Pharmacy;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * Minimal real records for the patient ↔ pharmacy cycle: pharmacies with a
 * staff login, patients with an address, medicines. Built directly rather than
 * through the factories, which have drifted from the live schema.
 */
trait BuildsPharmacyWorld
{
    /** @return array{0: Pharmacy, 1: User} the pharmacy and its staff login */
    protected function makePharmacy(string $name = 'Test Pharmacy', bool $active = true): array
    {
        $user = User::create([
            'name' => $name.' owner',
            'email' => Str::random(10).'@pharmacy.test',
            'password' => 'secret-password',
        ]);
        $pharmacy = Pharmacy::create(['name' => $name, 'user_id' => $user->id, 'is_active' => $active]);
        $user->forceFill(['pharmacy_id' => $pharmacy->id, 'is_active' => $active])->save();

        return [$pharmacy, $user->fresh()];
    }

    /** @return array{0: Client, 1: ClientAddress} */
    protected function makePatient(?string $phone = null): array
    {
        $client = Client::create([
            'name' => 'Patient '.Str::random(4),
            'phone_number' => $phone ?? '010'.random_int(10000000, 99999999),
            'password' => 'secret-password',
        ]);
        $address = ClientAddress::create(['client_id' => $client->id, 'address' => '12 Test St, Cairo']);

        return [$client, $address];
    }

    protected function makeAdmin(): User
    {
        $user = User::create(['name' => 'Admin', 'email' => Str::random(10).'@admin.test', 'password' => 'secret-password']);
        $user->forceFill(['is_admin' => true, 'is_active' => true])->save();

        return $user->fresh();
    }

    protected function makeCourier(string $name = 'Courier'): User
    {
        $user = User::create([
            'name' => $name, 'email' => Str::random(10).'@delivery.test', 'password' => 'secret-password',
            'phone_number' => '011'.random_int(10000000, 99999999),
        ]);
        $user->forceFill(['is_delivery' => true, 'is_active' => true])->save();

        return $user->fresh();
    }

    protected function makeRequest(Client $client, ?ClientAddress $address, Medicine $medicine, array $more = []): ClientRequest
    {
        $request = ClientRequest::create($more + [
            'client_id' => $client->id, 'client_address_id' => $address?->id, 'type' => 'medicine', 'status' => 'pending',
            'pregnant' => false, 'diabetic' => false, 'heart_patient' => false, 'high_blood_pressure' => false, 'images' => [],
        ]);
        $request->lines()->create(['item_type' => 'medicine', 'medicine_id' => $medicine->id, 'quantity' => 2, 'unit' => 'box']);

        return $request->fresh();
    }

    /** An offer of 2 boxes from this pharmacy staff member. */
    protected function makeOffer(User $staff, ClientRequest $request, Medicine $medicine, float $price = 50): Offer
    {
        $offer = Offer::create([
            'client_request_id' => $request->id, 'pharmacy_id' => $staff->pharmacy_id, 'user_id' => $staff->id,
            'status' => 'pending', 'total_price' => $price * 2, 'request_type' => 'medicine', 'visit_price' => 0,
        ]);
        $offer->lines()->create(['item_type' => 'medicine', 'medicine_id' => $medicine->id, 'quantity' => 2, 'unit' => 'box', 'price' => $price]);

        return $offer->fresh();
    }

    protected function makeMedicine(string $name = 'Panadol 500mg'): Medicine
    {
        return Medicine::create(['name' => $name, 'price' => 50]);
    }
}
