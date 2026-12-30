<?php

namespace Tests\Feature\Auth;

use App\Models\Client;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/** Five wrong passwords, then wait: on the website and in the app. */
class LoginLimitTest extends TestCase
{
    use DatabaseTransactions;

    private string $phone = '01099988877';

    protected function setUp(): void
    {
        parent::setUp();
        Client::create(['name' => 'Limit Patient', 'phone_number' => $this->phone, 'password' => bcrypt('right-password')]);
    }

    private function web(string $password, ?string $login = null)
    {
        return $this->post('/login', ['email' => $login ?? $this->phone, 'password' => $password]);
    }

    private function app(string $password, ?string $login = null)
    {
        return $this->postJson('/api/login', ['login' => $login ?? $this->phone, 'password' => $password]);
    }

    public function test_the_website_stops_guessing_after_five_wrong_passwords(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->web('wrong')->assertSessionHasErrors(['email' => 'The provided credentials are incorrect.']);
        }

        // Even the right password waits now, or a guesser would learn it.
        $this->web('right-password')->assertSessionHasErrors('email');
        $this->assertGuest('client');

        $this->travel(11)->minutes();
        $this->web('right-password')->assertRedirect(route('client.dashboard'));
        $this->assertAuthenticated('client');
    }

    public function test_the_app_shares_the_limit_and_spacing_does_not_avoid_it(): void
    {
        foreach (['01099988877', '010 999 88877', '010-99988877', ' 01099988877', '0109 9988877'] as $login) {
            $this->app('wrong', $login)->assertStatus(422);
        }

        $this->app('right-password')->assertStatus(422)->assertJsonMissingPath('access_token');
        $this->web('right-password')->assertSessionHasErrors('email');
    }

    public function test_a_right_password_starts_the_count_again(): void
    {
        for ($round = 0; $round < 3; $round++) {
            for ($i = 0; $i < 4; $i++) {
                $this->app('wrong')->assertStatus(422);
            }
            $this->app('right-password')->assertOk()->assertJsonStructure(['access_token']);
        }
    }

    public function test_one_address_cannot_try_many_accounts_but_others_still_sign_in(): void
    {
        for ($i = 0; $i < 30; $i++) {
            $this->app('wrong', "nobody{$i}@example.test")->assertStatus(422);
        }
        $this->app('right-password')->assertStatus(422);

        // Same Cloudflare server, another visitor.
        $this->withHeader('CF-Connecting-IP', '203.0.113.9')->app('right-password')->assertOk();
    }

    public function test_changing_address_does_not_give_endless_guesses_at_one_account(): void
    {
        for ($i = 0; $i < 20; $i++) {
            $this->withHeader('CF-Connecting-IP', "203.0.113.{$i}")->app('wrong')->assertStatus(422);
        }

        $this->withHeader('CF-Connecting-IP', '203.0.113.200')->app('right-password')->assertStatus(422);
    }
}
