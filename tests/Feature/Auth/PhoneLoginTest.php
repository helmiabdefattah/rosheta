<?php

namespace Tests\Feature\Auth;

use App\Models\Client;
use App\Models\PasswordResetCode;
use App\Models\PhoneLoginCode;
use App\Support\PhoneNumber;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\BuildsPharmacyWorld;
use Tests\TestCase;

/**
 * Sign in / sign up with just a phone number and a one-time code, on the
 * website and from the app — plus the password-reset hole it replaces.
 */
class PhoneLoginTest extends TestCase
{
    use BuildsPharmacyWorld, DatabaseTransactions;

    public function test_phone_numbers_normalise_to_one_form(): void
    {
        foreach (['01012345678', '+20 101 234 5678', '0020-101-234-5678', '201012345678', '1012345678', '010 1234 5678'] as $typed) {
            $this->assertSame('01012345678', PhoneNumber::normalize($typed), $typed);
        }
        foreach (['0101234567', '01312345678', '+1 555 123 4567', 'abc', ''] as $bad) {
            $this->assertNull(PhoneNumber::normalize($bad), $bad);
        }
    }

    public function test_a_new_number_creates_an_account_and_signs_in_on_the_website(): void
    {
        $this->get(route('login.phone'))->assertOk();

        $send = $this->post(route('login.phone.send'), ['phone' => '+20 112 345 6789'])->assertRedirect(route('login.phone'));
        $code = $send->getSession()->get('dev_code');
        $this->assertMatchesRegularExpression('/^\d{6}$/', $code);
        $this->get(route('login.phone'))->assertSee('01123456789')->assertSee('name="name"', false);

        $this->post(route('login.phone.verify'), ['code' => '000000' === $code ? '111111' : '000000'])->assertSessionHasErrors('code');
        $this->assertGuest('client');

        $this->post(route('login.phone.verify'), ['code' => $code, 'name' => 'Mona'])->assertRedirect(route('client.dashboard'));

        $client = Client::where('phone_number', '01123456789')->firstOrFail();
        $this->assertSame('Mona', $client->name);
        $this->assertAuthenticatedAs($client, 'client');
    }

    public function test_an_existing_patient_is_matched_however_her_number_was_stored(): void
    {
        [$existing] = $this->makePatient('+20 100 123 4567');
        $before = Client::count();

        $code = $this->post(route('login.phone.send'), ['phone' => '01001234567'])->getSession()->get('dev_code');
        $this->get(route('login.phone'))->assertDontSee('name="name"', false);
        $this->post(route('login.phone.verify'), ['code' => $code])->assertRedirect(route('client.dashboard'));

        $this->assertAuthenticatedAs($existing, 'client');
        $this->assertSame($before, Client::count(), 'no duplicate account');
    }

    public function test_codes_are_throttled_single_use_and_burnt_after_too_many_guesses(): void
    {
        $code = $this->post(route('login.phone.send'), ['phone' => '01223334444'])->getSession()->get('dev_code');

        // Asking again straight away is refused.
        $this->post(route('login.phone.send'), ['phone' => '01223334444'])->assertSessionHasErrors('phone');

        // Five wrong guesses burn the code — even the right one then fails.
        $wrong = $code === '999999' ? '888888' : '999999';
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login.phone.verify'), ['code' => $wrong]);
        }
        $this->post(route('login.phone.verify'), ['code' => $code])->assertSessionHasErrors('code');
        $this->assertGuest('client');

        // A correct code works exactly once.
        PhoneLoginCode::query()->update(['created_at' => now()->subMinutes(5)]);
        $fresh = $this->post(route('login.phone.send'), ['phone' => '01223334444'])->getSession()->get('dev_code');
        $this->post(route('login.phone.verify'), ['code' => $fresh])->assertRedirect(route('client.dashboard'));
        $this->assertFalse(app(\App\Services\PhoneOtp::class)->verify('01223334444', $fresh));
    }

    public function test_expired_codes_do_not_work(): void
    {
        $code = $this->post(route('login.phone.send'), ['phone' => '01555666777'])->getSession()->get('dev_code');
        PhoneLoginCode::query()->update(['expires_at' => now()->subMinute()]);

        $this->post(route('login.phone.verify'), ['code' => $code])->assertSessionHasErrors('code');
        $this->assertGuest('client');
    }

    public function test_the_code_is_never_shown_in_production(): void
    {
        // Checked on the service, where it is enforced: a production request
        // here would first meet production-only middleware.
        $this->app['env'] = 'production';
        config(['otp.expose_code' => true]);

        $result = app(\App\Services\PhoneOtp::class)->send('01009998877');

        $this->assertTrue($result['sent']);
        $this->assertArrayNotHasKey('dev_code', $result);
        $this->assertSame(1, PhoneLoginCode::where('phone', '01009998877')->count());
    }

    public function test_phone_sign_in_from_the_app(): void
    {
        $send = $this->postJson('/api/auth/phone/send-code', ['phone' => '010 2020 3030'])
            ->assertOk()->assertJsonPath('phone', '01020203030')->assertJsonPath('is_new_account', true);

        $this->postJson('/api/auth/phone/verify', ['phone' => '01020203030', 'code' => '123456' === $send->json('dev_code') ? '654321' : '123456'])
            ->assertStatus(422);

        $verify = $this->postJson('/api/auth/phone/verify', [
            'phone' => '01020203030', 'code' => $send->json('dev_code'), 'name' => 'Sara',
            'fcm_token' => 'device-token-1', 'platform' => 'android',
        ])->assertOk()->assertJsonPath('account_created', true)->assertJsonPath('client.name', 'Sara');

        $client = Client::where('phone_number', '01020203030')->firstOrFail();
        $this->assertSame('device-token-1', $client->fcm_token_mobile);

        // The token works on the patient API.
        $this->withHeader('Authorization', 'Bearer '.$verify->json('access_token'))
            ->getJson('/api/client-requests')->assertOk();

        $this->postJson('/api/auth/phone/send-code', ['phone' => '123'])->assertStatus(422);
    }

    public function test_password_reset_requires_the_right_unexpired_code(): void
    {
        Mail::fake();
        $client = Client::create(['name' => 'R', 'phone_number' => '01177788899', 'email' => 'r@example.test', 'password' => 'old-password']);

        $this->postJson('/api/password/send-code', ['phone_number' => '01177788899'])->assertOk();
        $code = PasswordResetCode::where('phone', '01177788899')->value('code');

        // Without a code / with a wrong code: refused (this used to succeed).
        $this->postJson('/api/password/reset', ['phone_number' => '01177788899', 'password' => 'hijacked', 'password_confirmation' => 'hijacked'])->assertStatus(422);
        $this->postJson('/api/password/reset', ['phone_number' => '01177788899', 'code' => $code === '000000' ? '111111' : '000000', 'password' => 'hijacked', 'password_confirmation' => 'hijacked'])->assertStatus(422);
        $this->assertTrue(Hash::check('old-password', $client->fresh()->password));

        $this->postJson('/api/password/reset', ['phone_number' => '01177788899', 'code' => (string) $code, 'password' => 'new-password', 'password_confirmation' => 'new-password'])->assertOk();
        $this->assertTrue(Hash::check('new-password', $client->fresh()->password));
    }
}
