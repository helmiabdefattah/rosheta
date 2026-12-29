<?php

namespace Tests\Feature\Pharmacy;

use App\Models\ClientRequest;
use App\Models\Offer;
use App\Models\Order;
use App\Models\Setting;
use App\Notifications\ClientRequestChangedNotification;
use App\Notifications\NewClientRequestNotification;
use App\Notifications\OfferCreatedNotification;
use App\Notifications\OrderCancelledNotification;
use App\Notifications\RequestExpiredNotification;
use App\Services\OfferAcceptance;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\BuildsPharmacyWorld;
use Tests\TestCase;

/** When the straight path bends: cancel, withdraw, edit, expire, repeat — and hidden pharmacies. */
class OrderChangesTest extends TestCase
{
    use BuildsPharmacyWorld, DatabaseTransactions;

    private $staff;
    private $client;
    private $request;
    private $medicine;
    private Offer $offer;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        [, $this->staff] = $this->makePharmacy('Secret Pharmacy');
        [$this->client, $address] = $this->makePatient();
        $this->medicine = $this->makeMedicine();
        $this->request = $this->makeRequest($this->client, $address, $this->medicine);
        $this->offer = $this->makeOffer($this->staff, $this->request, $this->medicine);
    }

    private function accept(): Order
    {
        return app(OfferAcceptance::class)->accept($this->offer, $this->client)->fresh();
    }

    public function test_the_patient_cancels_only_while_the_order_is_prepared(): void
    {
        $order = $this->accept();
        [$stranger] = $this->makePatient();
        $this->actingAs($stranger, 'client')->put(route('client.orders.cancel', $order))->assertForbidden();

        $this->actingAs($this->client, 'client')->put(route('client.orders.cancel', $order))->assertSessionHas('success');
        $this->assertSame(['cancelled', 'client'], [$order->fresh()->status, $order->fresh()->cancelled_by]);
        $this->assertSame('cancelled', $this->request->fresh()->status);
        Notification::assertSentTo($this->staff, OrderCancelledNotification::class);
        $this->actingAs($this->client, 'client')->get(route('client.orders.index'))->assertOk();

        // And nothing moves a cancelled order.
        $this->actingAs($this->staff)->put(route('pharmacies.orders.update-status', $order), ['status' => 'delivered'])->assertSessionHas('error');
        $this->actingAs($this->staff)->put(route('pharmacies.orders.mark-paid', $order))->assertSessionHas('error');
        $this->assertFalse((bool) $order->fresh()->payed);
    }

    public function test_the_app_cannot_cancel_an_order_on_its_way(): void
    {
        $order = $this->accept();
        $order->update(['status' => 'delivering']);
        Sanctum::actingAs($this->client);
        $this->getJson("/api/orders/{$order->id}/track")->assertOk()->assertJsonPath('can_cancel', false);
        $this->postJson("/api/orders/{$order->id}/cancel")->assertStatus(422);

        $order->update(['status' => 'preparing']);
        $this->postJson("/api/orders/{$order->id}/cancel")->assertOk()->assertJsonPath('status', 'cancelled');
        $this->getJson('/api/client-orders?status=cancelled')->assertOk()->assertJsonPath('count', 1);
    }

    public function test_when_the_pharmacy_cancels_the_request_opens_to_the_others(): void
    {
        [, $other] = $this->makePharmacy('Other');
        $order = $this->accept();

        $this->actingAs($this->staff)->put(route('pharmacies.orders.cancel', $order))->assertSessionHasErrors('reason');
        $this->actingAs($this->staff)->put(route('pharmacies.orders.cancel', $order), ['reason' => 'Out of stock'])->assertSessionHas('success');

        $this->assertSame('pending', $this->request->fresh()->status);
        $this->assertSame('cancelled', $this->offer->fresh()->status);
        Notification::assertSentTo($this->client, OrderCancelledNotification::class);
        Notification::assertSentTo($other, NewClientRequestNotification::class);
        Notification::assertNotSentTo($this->staff, NewClientRequestNotification::class);

        // The pharmacy that cancelled is out; another one can win the same request.
        $this->assertFalse(ClientRequest::openToPharmacy($this->staff->pharmacy_id)->whereKey($this->request->id)->exists());
        $second = $this->makeOffer($other, $this->request, $this->medicine, 60);
        $this->assertSame('preparing', app(OfferAcceptance::class)->accept($second, $this->client)->status);
    }

    public function test_an_order_never_goes_backwards(): void
    {
        $order = $this->accept();
        $go = fn ($status) => $this->actingAs($this->staff)->put(route('pharmacies.orders.update-status', $order), ['status' => $status]);

        $go('delivered')->assertSessionHas('success');
        $go('delivering')->assertSessionHas('error');
        $go('preparing')->assertSessionHasErrors('status');
        $this->assertSame('delivered', $order->fresh()->status);
    }

    public function test_reviews_wait_for_delivery(): void
    {
        $order = $this->accept();
        $review = fn () => $this->actingAs($this->client, 'client')->post(route('client.orders.review', $order), ['rating' => 5]);
        $review()->assertSessionHas('error');
        $order->update(['status' => 'delivered']);
        $review()->assertSessionHas('success');
    }

    public function test_a_pharmacy_withdraws_and_offers_again(): void
    {
        [, $other] = $this->makePharmacy('Other');
        $this->actingAs($other)->put(route('pharmacies.offers.withdraw', $this->offer))->assertForbidden();
        $this->actingAs($this->staff)->put(route('pharmacies.offers.withdraw', $this->offer))->assertSessionHas('success');

        $this->assertSame('withdrawn', $this->offer->fresh()->status);
        $this->actingAs($this->staff)->get(route('pharmacies.requests.index'))->assertSee('#'.$this->request->id, false);
        $this->actingAs($this->staff)->put(route('pharmacies.offers.withdraw', $this->offer))->assertSessionHas('error');
    }

    public function test_pharmacies_hear_when_the_request_changes_or_goes(): void
    {
        $this->actingAs($this->client, 'client')->put(route('client.requests.pharmacy-lab.update', $this->request), [
            'client_address_id' => $this->request->client_address_id, 'note' => 'New note',
        ])->assertSessionHasNoErrors();
        Notification::assertSentTo($this->staff, ClientRequestChangedNotification::class, fn ($n) => ! $n->deleted);

        $this->actingAs($this->client, 'client')->delete(route('client.requests.pharmacy-lab.destroy', $this->request))->assertSessionHas('success');
        Notification::assertSentTo($this->staff, ClientRequestChangedNotification::class, fn ($n) => $n->deleted);
        $this->assertModelMissing($this->request);
    }

    public function test_old_requests_expire_and_can_be_sent_again(): void
    {
        ClientRequest::whereKey($this->request->id)->update(['updated_at' => now()->subDays(15)]);
        [$recent, $address] = $this->makePatient();
        $open = $this->makeRequest($recent, $address, $this->medicine);

        $this->artisan('requests:expire')->assertSuccessful();
        $this->assertSame(['expired', 'expired'], [$this->request->fresh()->status, $this->offer->fresh()->status]);
        $this->assertSame('pending', $open->fresh()->status);
        Notification::assertSentTo($this->client, RequestExpiredNotification::class);

        $this->actingAs($recent, 'client')->post(route('client.requests.pharmacy-lab.repeat', $this->request))->assertForbidden();
        $this->actingAs($this->client, 'client')->get(route('client.requests.pharmacy-lab.show', $this->request))->assertOk();
        $this->actingAs($this->client, 'client')->post(route('client.requests.pharmacy-lab.repeat', $this->request))->assertSessionHas('success');
        $copy = ClientRequest::where('client_id', $this->client->id)->latest('id')->first();
        $this->assertSame(['pending', 1], [$copy->status, $copy->lines()->count()]);
        Notification::assertSentTo($this->staff, NewClientRequestNotification::class);
    }

    public function test_the_admin_can_hide_the_pharmacy_until_the_offer_is_accepted(): void
    {
        $this->offer->pharmacy->update(['phone' => '0223344556']);
        $sees = function (string $assert) {
            $this->app['auth']->forgetGuards();
            $this->actingAs($this->client, 'client');
            foreach ([route('client.offers.index'), route('client.offers.get'), route('client.requests.pharmacy-lab.show', $this->request)] as $i => $url) {
                if ($i === 2 && $assert === 'assertSee') {
                    continue; // that page never names the pharmacy
                }
                $this->get($url)->assertOk()->$assert('Secret Pharmacy')->$assert('0223344556');
            }
            Sanctum::actingAs($this->client);
            $this->getJson('/api/offers/list?request_id='.$this->request->id)->assertOk()->$assert('Secret Pharmacy');
            $this->getJson('/api/client-requests')->assertOk()->$assert('Secret Pharmacy')->$assert('0223344556');
            $notification = new OfferCreatedNotification($this->offer->fresh());
            $text = json_encode([$notification->toArray($this->client), $notification->toFcm($this->client), $notification->toMail($this->client)->introLines]);
            $assert === 'assertSee' ? $this->assertStringContainsString('Secret Pharmacy', $text) : $this->assertStringNotContainsString('Secret Pharmacy', $text);
        };

        $sees('assertSee');

        $this->app['auth']->forgetGuards();
        $this->actingAs($this->staff, 'web')->put(route('admin.offer-settings.update'), ['hide_pharmacy' => 1]);
        Setting::flushCache();
        $this->assertFalse(Setting::getBool(Offer::HIDE_PHARMACY_SETTING), 'only admins change it');
        $admin = $this->makeAdmin();
        $this->actingAs($admin, 'web')->get(route('admin.offer-settings.edit'))->assertOk();
        $this->actingAs($admin, 'web')->put(route('admin.offer-settings.update'), ['hide_pharmacy' => 1])->assertSessionHas('success');
        $sees('assertDontSee');
        $this->assertSame((int) $this->staff->pharmacy_id, (int) $this->offer->fresh()->pharmacy_id);

        // Accepted: the patient needs to know where the order comes from.
        $this->accept();
        $this->app['auth']->forgetGuards();
        $this->actingAs($this->client, 'client')->get(route('client.orders.index'))->assertSee('Secret Pharmacy')->assertSee('0223344556');
        Setting::flushCache();
    }
}
