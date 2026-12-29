<?php

namespace Tests\Concerns;

use App\Models\Client;
use App\Models\ClientAddress;
use App\Models\Medicine;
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

    protected function makeMedicine(string $name = 'Panadol 500mg'): Medicine
    {
        return Medicine::create(['name' => $name, 'price' => 50]);
    }
}
