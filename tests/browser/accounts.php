<?php

/*
 * Three accounts for order-cycle.cjs, on the dev site only. Run with tinker:
 *   E2E_PASS=<random password> php artisan tinker --execute="require '/path/accounts.php';"
 * Afterwards E2E_OFF=1 (instead of E2E_PASS) closes them again.
 */

use App\Models\Client;
use App\Models\Pharmacy;
use App\Models\User;

if (! str_contains(base_path(), 'mostashfaon-dev') && ! str_ends_with(DB::getDatabaseName(), '_testing')) {
    throw new RuntimeException('Dev site only');
}

$on = ! getenv('E2E_OFF');
$pass = $on ? getenv('E2E_PASS') : Str::random(40);
if (! $pass) {
    throw new RuntimeException('Set E2E_PASS');
}

$user = fn ($key, $name, $extra = []) => tap(User::firstOrNew(['email' => "e2e-$key@mostashfaon.test"]),
    fn ($u) => $u->forceFill(['name' => $name, 'password' => $pass, 'is_active' => $on] + $extra)->save());

$owner = $user('pharmacy', 'E2E Pharmacy Owner');
$pharmacy = Pharmacy::updateOrCreate(['user_id' => $owner->id],
    ['name' => 'E2E Test Pharmacy', 'phone' => '01000000002', 'address' => 'Test only', 'is_active' => $on]);
$owner->forceFill(['pharmacy_id' => $pharmacy->id])->save();
$user('courier', 'E2E Courier', ['is_delivery' => true, 'phone_number' => '01000000003']);
Client::updateOrCreate(['email' => 'e2e-patient@mostashfaon.test'],
    ['name' => 'E2E Patient', 'phone_number' => '01000000004', 'password' => $pass]);

$others = User::where('is_delivery', true)->where('is_active', true)->where('email', 'not like', 'e2e-%')->count();
echo ($on ? 'ON' : 'OFF')." PHARMACY_ID={$pharmacy->id} other_delivery_people={$others}".PHP_EOL;
