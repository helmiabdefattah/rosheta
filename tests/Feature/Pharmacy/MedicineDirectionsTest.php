<?php

namespace Tests\Feature\Pharmacy;

use App\Models\Offer;
use App\Models\OfferLine;
use App\Models\Order;
use App\Models\Setting;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\BuildsPharmacyWorld;
use Tests\TestCase;

/** The pharmacy says how to take each medicine; the patient reads it on the offer, the order and the invoice. */
class MedicineDirectionsTest extends TestCase
{
    use BuildsPharmacyWorld, DatabaseTransactions;

    private const DIRECTIONS = [
        'dose' => 'One tablet', 'frequency' => 'Every 8 hours', 'duration' => '7 days', 'start_after_days' => 3,
        'advice' => 'After meals <b>', 'conflicts' => 'Not with blood thinners',
    ];

    private $staff;
    private $client;
    private $request;
    private $medicine;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        [, $this->staff] = $this->makePharmacy();
        [$this->client, $address] = $this->makePatient();
        $this->medicine = $this->makeMedicine();
        $this->request = $this->makeRequest($this->client, $address, $this->medicine, ['pregnant' => true]);
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        Setting::flushCache();
    }

    private function send(array $directions)
    {
        return $this->actingAs($this->staff, 'web')->post(route('offers.store'), [
            'client_request_id' => $this->request->id, 'visit_price' => 0,
            'offer_lines' => [['medicine_id' => $this->medicine->id, 'quantity' => 1, 'unit' => 'box', 'price' => 50] + $directions],
        ]);
    }

    public function test_directions_reach_the_patient_on_the_offer_the_order_and_the_invoice(): void
    {
        $this->actingAs($this->staff, 'web')->get(route('offers.create', $this->request->id))->assertOk()
            ->assertSee('DIRECTION_FIELDS', false)->assertSee(app()->getLocale() === 'ar' ? 'حامل' : 'Pregnant');
        $this->send(self::DIRECTIONS)->assertSessionHasNoErrors();
        $offer = Offer::where('client_request_id', $this->request->id)->sole();
        $this->assertSame(self::DIRECTIONS, $offer->lines->sole()->only(OfferLine::DIRECTIONS));

        $texts = ['One tablet', 'Every 8 hours', '7 days', OfferLine::startLabel(3), 'After meals <b>', 'Not with blood thinners'];
        $see = function ($page) use ($texts) {
            $page->assertOk();
            array_map(fn ($text) => $page->assertSee($text), $texts);
        };
        $see($this->actingAs($this->client, 'client')->get(route('client.offers.index')));

        $this->actingAs($this->client, 'client')->put(route('client.offers.accept', $offer));
        $order = Order::where('offer_id', $offer->id)->sole();
        $this->assertSame(self::DIRECTIONS, $order->lines->sole()->only(OfferLine::DIRECTIONS));
        $see($this->actingAs($this->client, 'client')->get(route('client.orders.index')));
        $see($this->actingAs($this->staff, 'web')->get(route('pharmacies.orders.index')));
        $see($this->actingAs($this->staff, 'web')->get(route('pharmacies.orders.invoice', $order)));

        Sanctum::actingAs($this->client, ['*']);
        $this->getJson('/api/client-orders')->assertOk()->assertSee('Not with blood thinners');
    }

    public function test_everything_is_optional_and_starts_now_and_old_offers_say_nothing(): void
    {
        $this->send(['dose' => '', 'frequency' => '', 'duration' => '', 'start_after_days' => '0', 'advice' => '', 'conflicts' => ''])->assertSessionHasNoErrors();
        $line = Offer::where('client_request_id', $this->request->id)->sole()->lines->sole();
        $this->assertSame([null, 0, null], [$line->dose, $line->start_after_days, $line->conflicts]);

        $this->assertFalse((new OfferLine)->hasDirections());
    }

    public function test_bad_values_are_refused(): void
    {
        $this->send(['start_after_days' => -1])->assertSessionHasErrors('offer_lines.0.start_after_days');
        $this->send(['conflicts' => str_repeat('x', 501)])->assertSessionHasErrors('offer_lines.0.conflicts');
        $this->assertSame(0, Offer::where('client_request_id', $this->request->id)->count());
    }

    public function test_a_phone_in_the_advice_is_hidden_with_the_pharmacy(): void
    {
        Setting::put(Offer::HIDE_PHARMACY_SETTING, true);
        $this->send(['advice' => 'Call 01012345678', 'conflicts' => 'None'])->assertSessionHasNoErrors();

        $this->actingAs($this->client, 'client')->get(route('client.offers.index'))->assertOk()
            ->assertDontSee('01012345678')->assertSee('Call ***');
    }
}
