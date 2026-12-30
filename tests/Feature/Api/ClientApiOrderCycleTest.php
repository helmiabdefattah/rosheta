<?php

namespace Tests\Feature\Api;

use App\Models\ClientRequest;
use App\Models\Offer;
use App\Models\Order;
use App\Notifications\OfferAcceptedNotification;
use App\Notifications\OfferNotChosenNotification;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\BuildsPharmacyWorld;
use Tests\TestCase;

/**
 * The same loop from the patient's mobile app (Sanctum API): send a request,
 * list offers, accept or reject, track the order — and that a patient can only
 * ever see her own data, whatever ids the app sends.
 */
class ClientApiOrderCycleTest extends TestCase
{
    use BuildsPharmacyWorld, DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
    }

    private function apiRequest($client, $address, $medicine): ClientRequest
    {
        Sanctum::actingAs($client, ['*'], 'sanctum');

        $this->postJson('/api/client-requests', [
            'client_address_id' => $address->id,
            'pregnant' => 0, 'diabetic' => 0, 'heart_patient' => 0, 'high_blood_pressure' => 0,
            'note' => 'from the app',
            'status' => 'approved', // a client must not be able to set this
            'lines' => json_encode([['medicine_id' => $medicine->id, 'quantity' => 1, 'unit' => 'box']]),
        ])->assertSuccessful();

        return ClientRequest::where('client_id', $client->id)->latest('id')->firstOrFail();
    }

    private function pharmacyOffers($staff, ClientRequest $request, $medicine, float $price): Offer
    {
        $this->actingAs($staff)->post(route('offers.store'), [
            'client_request_id' => $request->id,
            'total_price' => $price,
            'visit_price' => 0,
            'offer_lines' => [['medicine_id' => $medicine->id, 'quantity' => 1, 'price' => $price]],
        ])->assertSessionHasNoErrors();

        return Offer::where('client_request_id', $request->id)->where('user_id', $staff->id)->firstOrFail();
    }

    public function test_full_cycle_through_the_app(): void
    {
        [$pharmacy, $staff] = $this->makePharmacy('App Pharmacy');
        [, $staff2] = $this->makePharmacy('Second Pharmacy');
        [$client, $address] = $this->makePatient();
        $medicine = $this->makeMedicine();

        $request = $this->apiRequest($client, $address, $medicine);
        $this->assertSame('pending', $request->status, 'status from the app is ignored');

        $offer = $this->pharmacyOffers($staff, $request, $medicine, 70);
        $other = $this->pharmacyOffers($staff2, $request, $medicine, 75);

        Sanctum::actingAs($client, ['*'], 'sanctum');
        $this->getJson('/api/client-requests')->assertOk()->assertJsonFragment(['id' => $request->id]);
        $list = $this->getJson('/api/offers/list?request_id='.$request->id)->assertOk();
        $this->assertStringContainsString('App Pharmacy', $list->getContent());

        // Accept → an order with lines, owned by the pharmacy user, trackable by the patient.
        $res = $this->postJson('/api/offers/action', ['offer_id' => $offer->id, 'action' => 'accepted', 'payment_method' => 'cash'])
            ->assertOk()->assertJsonPath('order.offer_id', $offer->id);
        $order = Order::findOrFail($res->json('order.id'));
        $this->assertSame($staff->id, $order->user_id);
        $this->assertSame($pharmacy->id, $order->pharmacy_id);
        $this->assertCount(1, $order->lines);
        $this->assertSame('rejected', $other->fresh()->status);
        Notification::assertSentTo($staff, OfferAcceptedNotification::class);

        $this->getJson('/api/orders/'.$order->id.'/track')->assertOk()
            ->assertJsonPath('status', 'preparing')->assertJsonPath('pharmacy.name', 'App Pharmacy')->assertJsonCount(1, 'items');
        $this->getJson('/api/client-orders')->assertOk()->assertJsonFragment(['id' => $order->id]);

        // A second accept on the same request is refused.
        $this->postJson('/api/offers/action', ['offer_id' => $other->id, 'action' => 'accepted'])->assertStatus(422);
        $this->assertSame(1, Order::where('client_request_id', $request->id)->count());
    }

    public function test_patient_can_reject_an_offer_from_the_app(): void
    {
        [, $staff] = $this->makePharmacy();
        [$client, $address] = $this->makePatient();
        $medicine = $this->makeMedicine();
        $request = $this->apiRequest($client, $address, $medicine);
        $offer = $this->pharmacyOffers($staff, $request, $medicine, 50);

        Sanctum::actingAs($client, ['*'], 'sanctum');
        $this->postJson('/api/offers/action', ['offer_id' => $offer->id, 'action' => 'rejected'])->assertOk();

        $this->assertSame('rejected', $offer->fresh()->status);
        Notification::assertSentTo($staff, OfferNotChosenNotification::class,
            fn ($n) => $n->reason === OfferNotChosenNotification::REASON_DECLINED);
        $this->assertSame('pending', $request->fresh()->status);
    }

    public function test_a_patient_never_sees_or_touches_another_patients_data(): void
    {
        [, $staff] = $this->makePharmacy();
        [$owner, $address] = $this->makePatient();
        [$stranger] = $this->makePatient();
        $medicine = $this->makeMedicine();
        $request = $this->apiRequest($owner, $address, $medicine);
        $offer = $this->pharmacyOffers($staff, $request, $medicine, 50);

        Sanctum::actingAs($stranger, ['*'], 'sanctum');

        // Sending the owner's client_id no longer reveals her data.
        $this->getJson('/api/client-requests?client_id='.$owner->id)->assertOk()->assertJsonMissing(['id' => $request->id]);
        $this->getJson('/api/offers/list?request_id='.$request->id.'&client_id='.$owner->id)->assertJsonMissing(['id' => $offer->id]);

        // Accepting her offer is refused, and the request is left untouched.
        $this->postJson('/api/offers/action', ['offer_id' => $offer->id, 'action' => 'accepted'])->assertForbidden();
        $this->postJson('/api/offers/action', ['offer_id' => $offer->id, 'action' => 'rejected'])->assertForbidden();
        $this->assertSame('pending', $request->fresh()->status);
        $this->assertSame('pending', $offer->fresh()->status);

        // Her order cannot be tracked by someone else.
        Sanctum::actingAs($owner, ['*'], 'sanctum');
        $orderId = $this->postJson('/api/offers/action', ['offer_id' => $offer->id, 'action' => 'accepted'])->json('order.id');
        Sanctum::actingAs($stranger, ['*'], 'sanctum');
        $this->getJson('/api/orders/'.$orderId.'/track')->assertNotFound();
        $this->getJson('/api/client-orders?client_id='.$owner->id)->assertOk()->assertJsonMissing(['id' => $orderId]);
    }
}
