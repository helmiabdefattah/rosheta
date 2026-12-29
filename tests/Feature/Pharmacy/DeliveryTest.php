<?php

namespace Tests\Feature\Pharmacy;

use App\Models\Order;
use App\Notifications\DeliveryUpdateNotification;
use App\Notifications\OrderStatusUpdatedNotification;
use App\Services\OfferAcceptance;
use App\Services\OrderWorkflow;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\BuildsPharmacyWorld;
use Tests\TestCase;

/** Delivery people: take an order, collect it, deliver it, bring the cash back. */
class DeliveryTest extends TestCase
{
    use BuildsPharmacyWorld, DatabaseTransactions;

    private $staff;
    private $client;
    private $courier;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        [, $this->staff] = $this->makePharmacy('Nile Pharmacy');
        [$this->client, $this->address] = $this->makePatient('01099887766');
        $this->courier = $this->makeCourier();
    }

    private $address;

    private function acceptedOrder(): Order
    {
        $medicine = $this->makeMedicine();
        $request = $this->makeRequest($this->client, $this->address, $medicine);

        return app(OfferAcceptance::class)->accept($this->makeOffer($this->staff, $request, $medicine), $this->client)->fresh();
    }

    private function sent($to, string $event): void
    {
        Notification::assertSentTo($to, DeliveryUpdateNotification::class, function ($n) use ($event, $to) {
            // Every message must build, and never carry the patient's phone or street.
            $text = json_encode([$n->toArray($to), $n->toFcm($to)], JSON_UNESCAPED_UNICODE);
            $this->assertStringNotContainsString('01099887766', $text);
            $this->assertStringNotContainsString('12 Test St', $text);

            return $n->event === $event;
        });
    }

    public function test_the_whole_round_from_notification_to_cash_back_at_the_pharmacy(): void
    {
        $order = $this->acceptedOrder();
        $this->sent($this->courier, 'available');
        $page = fn ($tab) => $this->actingAs($this->courier)->get(route('delivery.orders.index', ['tab' => $tab]))->assertOk();
        $status = fn ($value) => $this->actingAs($this->courier)->put(route('delivery.orders.update-status', $order), ['status' => $value]);

        // Before taking it: no patient phone, name or street.
        $page('available')->assertSee('#'.$order->id, false)->assertSee('Nile Pharmacy')
            ->assertDontSee('01099887766')->assertDontSee('12 Test St')->assertDontSee($this->client->name);

        $this->actingAs($this->courier)->put(route('delivery.orders.take', $order))->assertSessionHas('success');
        $this->sent($this->staff, 'assigned');
        $page('mine')->assertSee('01099887766')->assertSee('12 Test St')->assertSee($this->client->name);
        $this->actingAs($this->staff)->get(route('pharmacies.orders.index'))->assertOk()->assertSee($this->courier->phone_number);

        $status('delivering')->assertSessionHas('success');
        Notification::assertSentTo($this->client, OrderStatusUpdatedNotification::class);
        Sanctum::actingAs($this->client);
        $this->getJson("/api/orders/{$order->id}/track")->assertJsonPath('delivery_person.phone', $this->courier->phone_number);

        $this->app['auth']->forgetGuards();
        $this->actingAs($this->courier, 'web');
        $status('delivered')->assertRedirect(route('delivery.orders.index', ['tab' => 'cash']));
        $order->refresh();
        $this->assertTrue($order->payed);
        $this->assertTrue($order->cashIsOutstanding());
        $this->sent($this->staff, 'delivered');
        $page('cash')->assertSee('100.00');
        $page('history')->assertDontSee('01099887766'); // no longer needed

        // Holding cash: this account cannot disappear.
        $this->actingAs($this->makeAdmin())->delete(route('admin.users.destroy', $this->courier))->assertSessionHas('error');

        $this->actingAs($this->staff)->put(route('pharmacies.orders.settle-cash', $order))->assertSessionHas('success');
        $this->assertFalse($order->fresh()->cashIsOutstanding());
        $this->sent($this->courier, 'settled');
        $this->actingAs($this->staff)->put(route('pharmacies.orders.settle-cash', $order))->assertSessionHas('error');
    }

    public function test_only_one_delivery_person_gets_an_order(): void
    {
        $order = $this->acceptedOrder();
        $late = $this->makeCourier('Late');
        $this->actingAs($this->courier)->put(route('delivery.orders.take', $order));

        $this->actingAs($late)->put(route('delivery.orders.take', $order))->assertSessionHas('error');
        $this->assertSame($this->courier->id, $order->fresh()->delivery_user_id);
        $this->actingAs($late)->put(route('delivery.orders.update-status', $order), ['status' => 'delivering'])->assertForbidden();
        $this->actingAs($late)->put(route('delivery.orders.release', $order))->assertForbidden();
        $this->actingAs($this->staff)->get(route('delivery.orders.index'))->assertForbidden();
        $this->actingAs($this->staff)->put(route('delivery.orders.take', $order))->assertForbidden();
    }

    public function test_an_order_can_be_left_before_pickup_but_not_after(): void
    {
        $order = $this->acceptedOrder();
        $workflow = app(OrderWorkflow::class);
        $workflow->assignDelivery($order, $this->courier);

        $this->actingAs($this->courier)->put(route('delivery.orders.release', $order))->assertSessionHas('success');
        $this->assertNull($order->fresh()->delivery_user_id);
        $this->sent($this->staff, 'released');

        $workflow->assignDelivery($order->fresh(), $this->courier);
        $this->actingAs($this->staff)->put(route('pharmacies.orders.release-delivery', $order))->assertSessionHas('success');
        $workflow->assignDelivery($order->fresh(), $this->courier);
        $workflow->advance($order->fresh(), 'delivering', $this->courier);
        $this->actingAs($this->courier)->put(route('delivery.orders.release', $order))->assertSessionHas('error');
    }

    public function test_the_pharmacy_can_set_the_status_and_the_cash_is_still_owed(): void
    {
        $order = $this->acceptedOrder();
        app(OrderWorkflow::class)->assignDelivery($order, $this->courier);
        foreach (['delivering', 'delivered'] as $status) {
            $this->actingAs($this->staff)->put(route('pharmacies.orders.update-status', $order), ['status' => $status])->assertSessionHas('success');
        }
        $this->assertTrue($order->fresh()->cashIsOutstanding());
    }

    public function test_no_cash_is_owed_for_paid_orders_or_the_pharmacys_own_delivery(): void
    {
        $paid = $this->acceptedOrder();
        app(OrderWorkflow::class)->markPaid($paid);
        app(OrderWorkflow::class)->assignDelivery($paid, $this->courier);
        app(OrderWorkflow::class)->advance($paid, 'delivered', $this->courier);
        $this->assertFalse($paid->fresh()->cashIsOutstanding());

        $own = $this->acceptedOrder();
        app(OrderWorkflow::class)->advance($own, 'delivered');
        $this->assertNull($own->fresh()->cash_collected_at);
        $this->assertFalse($own->fresh()->payed);
    }

    public function test_the_delivery_person_hears_when_the_order_is_cancelled(): void
    {
        $order = $this->acceptedOrder();
        app(OrderWorkflow::class)->assignDelivery($order, $this->courier);
        app(OrderWorkflow::class)->cancel($order, 'pharmacy', 'Out of stock');
        $this->sent($this->courier, 'cancelled');
    }

    public function test_the_app_opens_the_delivery_page_and_notifications(): void
    {
        $login = $this->postJson('/api/login', ['login' => $this->courier->phone_number, 'password' => 'secret-password'])
            ->assertOk()->assertJsonPath('user.is_delivery', true);
        $bridge = $this->withToken($login['access_token'])->postJson('/api/webview-bridge')->assertOk();

        $this->app['auth']->forgetGuards();
        $this->get($bridge['url'])->assertRedirect(route('delivery.orders.index'));
        $this->get(route('notifications.index'))->assertOk();
        $this->get(route('user.profile.edit'))->assertOk();
    }
}
