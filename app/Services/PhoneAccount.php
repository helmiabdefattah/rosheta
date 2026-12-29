<?php

namespace App\Services;

use App\Models\Client;
use App\Support\PhoneNumber;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * The patient account behind a phone number, for phone sign-in.
 *
 * An existing patient is matched on the digits of her stored number however it
 * was typed (so clinic walk-ins can claim the account their clinic made); if
 * several share it, the oldest account wins. Otherwise a new account is made
 * with just the phone — the name defaults to the number and can be edited
 * later; the password is random and unused (she signs in with codes).
 */
class PhoneAccount
{
    public function find(string $normalizedPhone): ?Client
    {
        return Client::whereIn(
            DB::raw("REGEXP_REPLACE(phone_number, '[^0-9]', '')"),
            PhoneNumber::digitVariants($normalizedPhone)
        )->orderBy('id')->first();
    }

    /**
     * @return array{0: Client, 1: bool} the client, and whether it was just created
     */
    public function findOrCreate(string $normalizedPhone, ?string $name = null): array
    {
        if ($client = $this->find($normalizedPhone)) {
            return [$client, false];
        }

        $client = Client::create([
            'name' => filled($name) ? trim($name) : $normalizedPhone,
            'phone_number' => $normalizedPhone,
            'password' => Str::random(40),
        ]);

        return [$client, true];
    }
}
