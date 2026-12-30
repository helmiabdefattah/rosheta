<?php

namespace Tests\Feature\Pharmacy;

use App\Models\ClientRequest;
use App\Models\Offer;
use App\Models\Order;
use App\Notifications\NewClientRequestNotification;
use App\Notifications\OfferAcceptedNotification;
use App\Notifications\OfferCreatedNotification;
use App\Notifications\OfferNotChosenNotification;
use App\Notifications\OrderPaidNotification;
use App\Notifications\OrderStatusUpdatedNotification;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\BuildsPharmacyWorld;
use Tests\TestCase;

/**
 * The whole patient ↔ pharmacy loop on the website: a patient sends a
 * prescription, pharmacies see it and make offers, the patient accepts one, the
 * pharmacy prepares, delivers and gets paid — and the guards along the way.
 */
class PharmacyOrderCycleTest extends TestCase
{
    use BuildsPharmacyWorld, DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        Storage::fake('public');
    }

    /** The patient sends a medicine request with a prescription photo and items. */
    private function sendRequest($client, $address, $medicine): ClientRequest
    {
        $this->actingAs($client, 'client')
            ->post(route('client.test-requests.store', 'medicine'), [
                'client_address_id' => $address->id,
                'note' => 'Please deliver after 5pm',
                'images' => [UploadedFile::fake()->image('rosheta.jpg', 600, 800)],
                'medicines' => [['medicine_id' => $medicine->id, 'quantity' => 2, 'unit' => 'box']],
            ])
            ->assertRedirect(route('client.dashboard'))
            ->assertSessionHasNoErrors();

        return ClientRequest::where('client_id', $client->id)->latest('id')->firstOrFail();
    }

    /** A pharmacy sends an offer through its panel. */
    private function sendOffer($pharmacyUser, ClientRequest $request, $medicine, float $unitPrice)
    {
        return $this->actingAs($pharmacyUser)
            ->post(route('offers.store'), [
                'client_request_id' => $request->id,
                'total_price' => $unitPrice * 2,
                'visit_price' => 0,
                'offer_lines' => [['medicine_id' => $medicine->id, 'quantity' => 2, 'unit' => 'box', 'price' => $unitPrice]],
            ]);
    }

    public function test_full_cycle_from_prescription_to_paid_delivered_order(): void
    {
        [$pharmacyA, $staffA] = $this->makePharmacy('Pharmacy A');
        [$pharmacyB, $staffB] = $this->makePharmacy('Pharmacy B');
        [$client, $address] = $this->makePatient();
        $medicine = $this->makeMedicine();

        // 1. Patient sends the rosheta.
        $request = $this->sendRequest($client, $address, $medicine);
        $this->assertSame('pending', $request->status);
        $this->assertSame('medicine', $request->type);
        $this->assertCount(1, $request->images);
        $this->assertSame('box', $request->lines()->first()->unit);
        Notification::assertSentTo($staffA, NewClientRequestNotification::class);
        Notification::assertSentTo($staffB, NewClientRequestNotification::class);

        // 2. Pharmacies see it and open the offer form.
        $this->actingAs($staffA)->get(route('pharmacies.requests.index'))->assertOk()->assertSee('#'.$request->id, false);
        $this->actingAs($staffA)->get(route('offers.create', $request->id))->assertOk();

        // 3. Both pharmacies make offers.
        $this->sendOffer($staffA, $request, $medicine, 45)->assertRedirect(route('pharmacies.dashboard'));
        $this->sendOffer($staffB, $request, $medicine, 48)->assertRedirect(route('pharmacies.dashboard'));
        $offerA = Offer::where('client_request_id', $request->id)->where('pharmacy_id', $pharmacyA->id)->firstOrFail();
        $offerB = Offer::where('client_request_id', $request->id)->where('pharmacy_id', $pharmacyB->id)->firstOrFail();
        $this->assertSame('pending', $offerA->status);
        $this->assertCount(1, $offerA->lines);
        Notification::assertSentToTimes($client, OfferCreatedNotification::class, 2);

        // 4. The patient sees both offers and accepts Pharmacy A.
        $this->actingAs($client, 'client')->get(route('client.offers.index'))->assertOk()
            ->assertSee('Pharmacy A')->assertSee('Pharmacy B');
        $this->actingAs($client, 'client')->put(route('client.offers.accept', $offerA))
            ->assertRedirect(route('client.orders.index'))->assertSessionHasNoErrors();

        $order = Order::where('offer_id', $offerA->id)->firstOrFail();
        $this->assertSame('accepted', $offerA->fresh()->status);
        $this->assertSame('rejected', $offerB->fresh()->status);
        $this->assertSame('confirmed', $request->fresh()->status);
        $this->assertSame('preparing', $order->status);
        $this->assertEquals(90, (float) $order->total_price);
        $this->assertSame($pharmacyA->id, $order->pharmacy_id);
        $this->assertSame($staffA->id, $order->user_id, 'orders.user_id is the pharmacy staff user');
        $this->assertCount(1, $order->lines, 'the order carries the offer lines');
        $this->assertSame(2, (int) $order->lines->first()->quantity);
        Notification::assertSentTo($staffA, OfferAcceptedNotification::class);
        Notification::assertNotSentTo($staffB, OfferAcceptedNotification::class);
        // The losing pharmacy is told its offer was closed — without the winner's details.
        Notification::assertSentTo($staffB, OfferNotChosenNotification::class,
            fn ($n) => $n->offer->id === $offerB->id && $n->reason === OfferNotChosenNotification::REASON_OTHER_CHOSEN);
        Notification::assertNotSentTo($staffA, OfferNotChosenNotification::class);
        $data = (new OfferNotChosenNotification($offerB->fresh()))->toArray($staffB);
        $this->assertStringNotContainsString('Pharmacy A', json_encode($data, JSON_UNESCAPED_UNICODE));
        $this->assertStringContainsString('#'.$request->id, $data['message_en']);

        // The request leaves the open list.
        $this->actingAs($staffB)->get(route('pharmacies.requests.index'))->assertOk()->assertDontSee('#'.$request->id.'<', false);

        // 5. Pharmacy A works the order: delivering → delivered → paid.
        $this->actingAs($staffA)->get(route('pharmacies.orders.index'))->assertOk();
        $this->actingAs($staffA)->put(route('pharmacies.orders.update-status', $order), ['status' => 'delivering'])->assertRedirect();
        $this->actingAs($staffA)->put(route('pharmacies.orders.update-status', $order), ['status' => 'delivered'])->assertRedirect();
        $this->assertSame('delivered', $order->fresh()->status);
        Notification::assertSentToTimes($client, OrderStatusUpdatedNotification::class, 2);

        $this->actingAs($staffA)->put(route('pharmacies.orders.mark-paid', $order))->assertRedirect();
        $this->assertTrue((bool) $order->fresh()->payed);
        Notification::assertSentTo($client, OrderPaidNotification::class);

        // 6. The patient sees the order in her list.
        $this->actingAs($client, 'client')->get(route('client.orders.index'))->assertOk()->assertSee('Pharmacy A');
    }

    public function test_patient_can_reject_an_offer(): void
    {
        [, $staff] = $this->makePharmacy();
        [$client, $address] = $this->makePatient();
        $medicine = $this->makeMedicine();
        $request = $this->sendRequest($client, $address, $medicine);
        $this->sendOffer($staff, $request, $medicine, 40);
        $offer = Offer::where('client_request_id', $request->id)->firstOrFail();

        $this->actingAs($client, 'client')->put(route('client.offers.reject', $offer))->assertRedirect();

        $this->assertSame('rejected', $offer->fresh()->status);
        Notification::assertSentTo($staff, OfferNotChosenNotification::class,
            fn ($n) => $n->reason === OfferNotChosenNotification::REASON_DECLINED);
        $this->assertSame('pending', $request->fresh()->status, 'the request stays open for other offers');
        $this->assertSame(0, Order::where('client_request_id', $request->id)->count());
    }

    public function test_only_one_offer_can_win_and_only_once(): void
    {
        [, $staffA] = $this->makePharmacy('A');
        [, $staffB] = $this->makePharmacy('B');
        [$client, $address] = $this->makePatient();
        $medicine = $this->makeMedicine();
        $request = $this->sendRequest($client, $address, $medicine);
        $this->sendOffer($staffA, $request, $medicine, 40);
        $this->sendOffer($staffB, $request, $medicine, 41);
        [$offerA, $offerB] = Offer::where('client_request_id', $request->id)->orderBy('id')->get()->all();

        $this->actingAs($client, 'client')->put(route('client.offers.accept', $offerA))->assertSessionHasNoErrors();
        $this->actingAs($client, 'client')->put(route('client.offers.accept', $offerA))->assertSessionHasErrors('error');
        $this->actingAs($client, 'client')->put(route('client.offers.accept', $offerB))->assertSessionHasErrors('error');

        $this->assertSame(1, Order::where('client_request_id', $request->id)->count());
    }

    public function test_a_patient_cannot_accept_someone_elses_offer(): void
    {
        [, $staff] = $this->makePharmacy();
        [$owner, $address] = $this->makePatient();
        [$stranger] = $this->makePatient();
        $medicine = $this->makeMedicine();
        $request = $this->sendRequest($owner, $address, $medicine);
        $this->sendOffer($staff, $request, $medicine, 40);
        $offer = Offer::where('client_request_id', $request->id)->firstOrFail();

        $this->actingAs($stranger, 'client')->put(route('client.offers.accept', $offer))->assertForbidden();
        $this->assertSame('pending', $offer->fresh()->status);
    }

    public function test_a_patient_cannot_use_someone_elses_address(): void
    {
        [$client] = $this->makePatient();
        [, $otherAddress] = $this->makePatient();
        $medicine = $this->makeMedicine();

        $this->actingAs($client, 'client')
            ->post(route('client.test-requests.store', 'medicine'), [
                'client_address_id' => $otherAddress->id,
                'medicines' => [['medicine_id' => $medicine->id, 'quantity' => 1]],
            ])
            ->assertSessionHasErrors('client_address_id');
    }

    public function test_pharmacy_offers_as_itself_once_and_only_on_open_requests(): void
    {
        [$mine, $staff] = $this->makePharmacy('Mine');
        [$other] = $this->makePharmacy('Other');
        [$client, $address] = $this->makePatient();
        $medicine = $this->makeMedicine();
        $request = $this->sendRequest($client, $address, $medicine);

        // A forged pharmacy_id is ignored: the offer is from the staff's own pharmacy.
        $this->actingAs($staff)->post(route('offers.store'), [
            'client_request_id' => $request->id,
            'pharmacy_id' => $other->id,
            'total_price' => 80,
            'visit_price' => 0,
            'offer_lines' => [['medicine_id' => $medicine->id, 'quantity' => 2, 'price' => 40]],
        ])->assertRedirect();
        $this->assertSame($mine->id, Offer::where('client_request_id', $request->id)->firstOrFail()->pharmacy_id);

        // A second offer from the same pharmacy is refused.
        $this->sendOffer($staff, $request, $medicine, 39)->assertSessionHasErrors('error');
        $this->assertSame(1, Offer::where('client_request_id', $request->id)->count());

        // Once confirmed, nobody can offer any more.
        [, $late] = $this->makePharmacy('Late');
        $request->update(['status' => 'confirmed']);
        $this->sendOffer($late, $request, $medicine, 30)->assertSessionHasErrors('error');
    }

    public function test_incomplete_offer_gets_validation_errors_not_a_crash(): void
    {
        [, $staff] = $this->makePharmacy();
        [$client, $address] = $this->makePatient();
        $request = $this->sendRequest($client, $address, $this->makeMedicine());

        $this->actingAs($staff)->post(route('offers.store'), [
            'client_request_id' => $request->id,
            'total_price' => 10,
            'offer_lines' => [['price' => 10]], // no medicine
        ])->assertSessionHasErrors('offer_lines.0.medicine_id');
    }

    public function test_delivery_fee_must_be_stated_and_offers_are_listed_cheapest_first(): void
    {
        [, $dear] = $this->makePharmacy('Dear');
        [, $cheap] = $this->makePharmacy('Cheap');
        [$client, $address] = $this->makePatient();
        $medicine = $this->makeMedicine();
        $request = $this->sendRequest($client, $address, $medicine);

        $this->actingAs($dear)->post(route('offers.store'), [
            'client_request_id' => $request->id,
            'offer_lines' => [['medicine_id' => $medicine->id, 'quantity' => 2, 'price' => 40]],
        ])->assertSessionHasErrors('visit_price');
        $this->assertSame(0, Offer::where('client_request_id', $request->id)->count());

        $this->sendOffer($cheap, $request, $medicine, 30)->assertSessionHasNoErrors();
        $this->sendOffer($dear, $request, $medicine, 120)->assertSessionHasNoErrors();
        $this->actingAs($client, 'client')->get(route('client.offers.index'))->assertOk()->assertSeeInOrder(['Cheap', 'Dear']);
        $this->actingAs($client, 'client')->get(route('client.dashboard'))->assertOk()->assertViewHas('waitingOffers', 2)
            ->assertViewHas('facts', fn ($facts) => $facts['pharmacies'] === \App\Models\Pharmacy::where('is_active', true)->count() && $facts['clients'] === \App\Models\Client::count())
            ->assertDontSee('1000+');
    }

    public function test_guests_cannot_reach_offer_or_prescription_routes(): void
    {
        [$client, $address] = $this->makePatient();
        $request = $this->sendRequest($client, $address, $this->makeMedicine());
        auth()->guard('client')->logout();

        $this->get(route('offers.create', $request->id))->assertRedirect(route('login'));
        $this->post(route('offers.store'), ['client_request_id' => $request->id])->assertRedirect(route('login'));
        $this->get('/api/client-requests/'.$request->id.'/images')->assertRedirect(route('login'));
    }

    public function test_a_pharmacy_cannot_touch_another_pharmacys_order(): void
    {
        [, $staffA] = $this->makePharmacy('A');
        [, $staffB] = $this->makePharmacy('B');
        [$client, $address] = $this->makePatient();
        $medicine = $this->makeMedicine();
        $request = $this->sendRequest($client, $address, $medicine);
        $this->sendOffer($staffA, $request, $medicine, 40);
        $offer = Offer::where('client_request_id', $request->id)->firstOrFail();
        $this->actingAs($client, 'client')->put(route('client.offers.accept', $offer));
        $order = Order::where('offer_id', $offer->id)->firstOrFail();

        $this->actingAs($staffB)->put(route('pharmacies.orders.update-status', $order), ['status' => 'delivered']);
        $this->actingAs($staffB)->put(route('pharmacies.orders.mark-paid', $order));

        $this->assertSame('preparing', $order->fresh()->status);
        $this->assertFalse((bool) $order->fresh()->payed);
    }

    public function test_the_pages_of_the_cycle_render_for_both_sides(): void
    {
        [, $staff] = $this->makePharmacy('Render Pharmacy');
        [$client, $address] = $this->makePatient();
        $medicine = $this->makeMedicine('Rendertest 500mg 20 tabs');
        $request = $this->sendRequest($client, $address, $medicine);

        // Patient pages (the request form searches medicines live, no 1,500-row preload).
        foreach (['client.medicine-requests.create', 'client.requests.index', 'client.offers.index', 'client.orders.index'] as $route) {
            $this->actingAs($client, 'client')->get(route($route))->assertOk();
        }
        $this->actingAs($client, 'client')->get(route('client.medicine-requests.create'))->assertSee(json_encode(route('medicines.search')), false);

        // Pharmacy pages; the offer form opens pre-filled with the requested medicine.
        foreach (['pharmacies.dashboard', 'pharmacies.requests.index', 'pharmacies.offers.index', 'pharmacies.offers.accepted', 'pharmacies.orders.index'] as $route) {
            $this->actingAs($staff)->get(route($route))->assertOk();
        }
        $this->actingAs($staff)->get(route('offers.create', $request->id))->assertOk()
            ->assertSee('Rendertest 500mg 20 tabs', false)
            ->assertSee(route('pharmacies.orders.index'), false); // the pharmacy layout's menu, not the admin one
    }

    public function test_the_offer_form_is_fully_arabic_for_an_arabic_pharmacy(): void
    {
        [, $staff] = $this->makePharmacy();
        [$client, $address] = $this->makePatient();
        $request = $this->makeRequest($client, $address, $this->makeMedicine());

        $this->actingAs($staff)->withSession(['locale' => 'ar'])->get(route('offers.create', $request->id))->assertOk()
            ->assertSee('<th>صيغة الدواء</th>', false)
            ->assertSee('<td>علبة</td>', false)
            ->assertDontSee('<th>Medicine</th>', false)
            ->assertDontSee('Add to Offer');
    }

    public function test_medicine_search_finds_any_medicine_by_name_arabic_or_ingredient(): void
    {
        \App\Models\Medicine::create(['name' => 'Zzlastinalphabet 10mg 30 tabs', 'arabic' => 'زززلاست', 'active_ingredient' => 'testoxetine', 'price' => 99]);

        foreach (['zzlastin', 'زززلاست', 'testoxetine'] as $term) {
            $this->getJson('/api/medicines/search?search='.urlencode($term))->assertOk()
                ->assertJsonFragment(['text' => 'Zzlastinalphabet 10mg 30 tabs']);
        }
    }

    public function test_a_pharmacy_delivery_fee_is_kept_on_the_offer(): void
    {
        [, $staff] = $this->makePharmacy();
        [$client, $address] = $this->makePatient();
        $medicine = $this->makeMedicine();
        $request = $this->sendRequest($client, $address, $medicine);

        $this->actingAs($staff)->post(route('offers.store'), [
            'client_request_id' => $request->id,
            'visit_price' => 15,
            'total_price' => 95,
            'offer_lines' => [['medicine_id' => $medicine->id, 'quantity' => 2, 'price' => 40]],
        ])->assertSessionHasNoErrors();

        $this->assertEquals(15, (float) Offer::where('client_request_id', $request->id)->value('visit_price'));
    }
}
