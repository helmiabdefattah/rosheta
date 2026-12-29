<?php

namespace Tests\Feature;

use App\Models\ClientRequest;
use App\Models\Setting;
use App\Support\ServiceAvailability;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\BuildsPharmacyWorld;
use Tests\TestCase;

/** Administrators open, announce or hide each kind of provider. */
class ServiceAvailabilityTest extends TestCase
{
    use BuildsPharmacyWorld, DatabaseTransactions;

    /** Where a patient starts with each service, and its sign-up page. */
    private const PAGES = [
        'doctor' => ['client.doctor-reservation.index', [], 'doctor'],
        'test_lab' => ['client.test-requests.create', ['type' => 'test'], 'laboratory'],
        'radiology_lab' => ['client.test-requests.create', ['type' => 'radiology'], 'radiology'],
        'pharmacy' => ['client.medicine-requests.create', [], 'pharmacy'],
        'nursing' => ['client.nurse-requests.create', [], 'nurse'],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        Setting::flushCache();
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        Setting::flushCache();
    }

    private function set(string $service, string $status): void
    {
        Setting::put(ServiceAvailability::settingKey($service), $status);
    }

    public function test_everything_is_active_until_an_administrator_changes_it(): void
    {
        [$client] = $this->makePatient();
        foreach (self::PAGES as [$route, $params, $signUp]) {
            $this->actingAs($client, 'client')->get(route($route, $params))->assertOk();
        }
        $this->get(route('client.dashboard'))->assertOk()->assertDontSee('aria-disabled="true"', false);
        $this->getJson('/api/services')->assertOk()->assertJsonPath('data.pharmacy.status', 'active');
    }

    public function test_each_service_can_be_announced_or_hidden(): void
    {
        [$client] = $this->makePatient();
        foreach (self::PAGES as $service => [$route, $params, $signUp]) {
            $url = route($route, $params);

            $this->set($service, 'coming_soon');
            $this->actingAs($client, 'client')->get($url)->assertRedirect(route('client.dashboard'))->assertSessionHas('error');
            $this->get(route('client.dashboard'))->assertOk()->assertDontSee('href="'.$url.'"', false)->assertSee('aria-disabled="true"', false);
            $this->get(route('client.service-providers.index'))->assertOk()->assertDontSee('value="'.$service.'"', false);

            $this->set($service, 'hidden');
            $this->get($url)->assertRedirect(route('client.dashboard'));
            $this->get(route('client.dashboard'))->assertOk()->assertDontSee('href="'.$url.'"', false)->assertDontSee('aria-disabled="true"', false);

            $this->set($service, 'active');
            $this->get($url)->assertOk();
        }
    }

    public function test_sign_up_stays_open_for_coming_soon_and_closes_for_hidden(): void
    {
        foreach (self::PAGES as $service => [, , $signUp]) {
            $url = route('service-provider.register.create', $signUp);
            $this->set($service, 'coming_soon');
            $this->get($url)->assertOk();
            $this->set($service, 'hidden');
            $this->get($url)->assertNotFound();
            $this->post(route('service-provider.register.store', $signUp))->assertNotFound();
            $this->get(route('service-provider.register'))->assertOk()->assertDontSee('href="'.$url.'"', false);
            $this->get(route('login'))->assertOk()->assertDontSee('href="'.$url.'"', false);
        }
    }

    public function test_a_closed_pharmacy_service_takes_no_new_requests_but_finishes_open_ones(): void
    {
        [, $staff] = $this->makePharmacy();
        [$client, $address] = $this->makePatient();
        $medicine = $this->makeMedicine();
        $request = $this->makeRequest($client, $address, $medicine);
        $offer = $this->makeOffer($staff, $request, $medicine);
        $this->set('pharmacy', 'hidden');
        $before = ClientRequest::count();

        $this->actingAs($client, 'client')->post(route('client.test-requests.store', 'medicine'), [
            'client_address_id' => $address->id, 'medicines' => [['medicine_id' => $medicine->id, 'quantity' => 1]],
        ])->assertRedirect(route('client.dashboard'));
        $this->assertSame($before, ClientRequest::count());

        $this->put(route('client.offers.accept', $offer));
        $this->assertSame('accepted', $offer->fresh()->status);
        $this->get(route('client.orders.index'))->assertOk();

        Sanctum::actingAs($client);
        $this->postJson('/api/client-requests', [])->assertForbidden()->assertJsonPath('service_status', 'hidden');
        $this->set('radiology_lab', 'coming_soon');
        $this->postJson('/api/medical-test-requests', ['type' => 'radiology'])->assertForbidden()->assertJsonPath('service_status', 'coming_soon');
        $this->postJson('/api/medical-test-requests', ['type' => 'test'])->assertUnprocessable();
        $this->getJson('/api/services')->assertJsonPath('data.pharmacy.status', 'hidden');
    }

    public function test_only_administrators_change_it(): void
    {
        [, $staff] = $this->makePharmacy();
        $all = array_fill_keys(array_keys(ServiceAvailability::SERVICES), 'active');
        $change = ['services' => ['nursing' => 'hidden'] + $all];

        $this->actingAs($staff, 'web')->put(route('admin.service-settings.update'), $change);
        Setting::flushCache();
        $this->assertTrue(ServiceAvailability::isActive('nursing'));

        $admin = $this->makeAdmin();
        $this->actingAs($admin, 'web')->get(route('admin.service-settings.edit'))->assertOk();
        $this->actingAs($admin, 'web')->put(route('admin.service-settings.update'), $change)->assertSessionHas('success');
        $this->assertTrue(ServiceAvailability::isHidden('nursing'));
        $this->actingAs($admin, 'web')->put(route('admin.service-settings.update'), ['services' => ['nursing' => 'nonsense'] + $all])->assertSessionHasErrors('services.nursing');
    }
}
