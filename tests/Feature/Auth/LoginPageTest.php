<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Concerns\BuildsPharmacyWorld;
use Tests\TestCase;

/**
 * The one sign-in page for every audience: patients, pharmacies, labs,
 * doctors/clinics and nurses all find their way in, and the shared form still
 * sends each account to its own dashboard.
 */
class LoginPageTest extends TestCase
{
    use BuildsPharmacyWorld, DatabaseTransactions;

    public function test_the_page_offers_every_role_and_their_sign_up(): void
    {
        $page = $this->get(route('login'))->assertOk();

        foreach (['patient', 'pharmacy', 'lab', 'doctor', 'nurse'] as $role) {
            $page->assertSee('data-role-tab="'.$role.'"', false);
        }
        $page->assertSee(route('login.phone'), false)
            ->assertSee(route('register'), false)
            ->assertSee(route('service-provider.register.create', 'pharmacy'), false)
            ->assertSee(route('service-provider.register.create', 'laboratory'), false)
            ->assertSee(route('service-provider.register.create', 'radiology'), false)
            ->assertSee(route('service-provider.register.create', 'doctor'), false)
            ->assertSee(route('service-provider.register.create', 'nurse'), false);
    }

    public function test_a_role_can_be_preselected_by_link(): void
    {
        $this->get(route('login', ['as' => 'pharmacy']))->assertOk()
            ->assertSee('data-role-tab="pharmacy" aria-selected="true"', false)
            ->assertSee('data-role-tab="patient" aria-selected="false"', false);
    }

    public function test_patients_and_pharmacies_sign_in_through_the_same_form(): void
    {
        [$client] = $this->makePatient('01033344455');
        $this->post(route('login'), ['role' => 'patient', 'email' => '01033344455', 'password' => 'secret-password'])
            ->assertRedirect(route('client.dashboard'));
        $this->assertAuthenticatedAs($client, 'client');

        auth('client')->logout();

        [, $staff] = $this->makePharmacy('Login Pharmacy');
        $this->post(route('login'), ['role' => 'pharmacy', 'email' => $staff->email, 'password' => 'secret-password'])
            ->assertRedirect(route('pharmacies.dashboard'));
        $this->assertAuthenticatedAs($staff);
    }
}
