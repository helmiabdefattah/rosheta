<?php

namespace Tests\Feature\Pharmacy;

use App\Models\BonusPoint;
use App\Models\Client;
use App\Models\ClientAddress;
use App\Models\ClientRequest;
use App\Models\Offer;
use App\Models\Order;
use App\Models\Pharmacy;
use App\Models\Review;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\DeliveryProblemNotification;
use App\Notifications\DeliveryUpdateNotification;
use App\Notifications\NewClientRequestNotification;
use App\Notifications\OffersWaitingNotification;
use App\Notifications\OrderCancelledNotification;
use App\Services\NewRequestNotifier;
use App\Services\OfferAcceptance;
use App\Services\OfferAcceptanceException;
use App\Services\OrderWorkflow;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\BuildsPharmacyWorld;
use Tests\TestCase;

/** What happens around the straight path: failed deliveries, refunds, reminders, deleted accounts, pharmacy tools. */
class FollowUpTest extends TestCase
{
    use BuildsPharmacyWorld, DatabaseTransactions;

    private $pharmacy;
    private $staff;
    private $client;
    private $address;
    private $medicine;
    private $courier;
    private OrderWorkflow $workflow;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        [$this->pharmacy, $this->staff] = $this->makePharmacy('Nile Pharmacy');
        [$this->client, $this->address] = $this->makePatient('01099887766');
        $this->medicine = $this->makeMedicine();
        $this->courier = $this->makeCourier();
        $this->workflow = app(OrderWorkflow::class);
    }

    private function order(?string $status = null): Order
    {
        $request = $this->makeRequest($this->client, $this->address, $this->medicine);
        $order = app(OfferAcceptance::class)->accept($this->makeOffer($this->staff, $request, $this->medicine), $this->client)->fresh();
        if ($status) {
            $this->workflow->assignDelivery($order, $this->courier);
            $this->workflow->advance($order, 'delivering', $this->courier);
        }
        if ($status === 'delivered') {
            $this->workflow->advance($order, 'delivered', $this->courier);
        }

        return $order;
    }

    private function told($to, string $event): void
    {
        Notification::assertSentTo($to, DeliveryUpdateNotification::class, function ($n) use ($to, $event) {
            json_encode([$n->toArray($to), $n->toFcm($to)], JSON_THROW_ON_ERROR);

            return $n->event === $event;
        });
    }

    public function test_ready_order_tells_the_delivery_person_once(): void
    {
        $order = $this->order();
        $this->workflow->assignDelivery($order, $this->courier);
        $ready = fn () => $this->actingAs($this->staff)->put(route('pharmacies.orders.ready', $order));
        $ready()->assertSessionHas('success');
        $ready()->assertSessionHas('error');
        $this->told($this->courier, 'ready');
    }

    public function test_a_failed_delivery_goes_back_and_out_again(): void
    {
        $order = $this->order('delivering');
        $this->actingAs($this->makeCourier('Other'))->put(route('delivery.orders.problem', $order), ['problem' => 'x'])->assertForbidden();
        $this->actingAs($this->staff)->put(route('pharmacies.orders.take-back', $order))->assertSessionHas('error');

        $this->actingAs($this->courier)->put(route('delivery.orders.problem', $order), ['problem' => 'No answer'])->assertSessionHas('success');
        $this->told($this->staff, 'problem');
        Notification::assertSentTo($this->client, DeliveryProblemNotification::class);
        $this->actingAs($this->courier)->get(route('delivery.orders.index'))->assertOk()->assertSee('No answer');
        $this->actingAs($this->client, 'client')->get(route('client.orders.index'))->assertOk()->assertSee('No answer');
        $this->app['auth']->forgetGuards();
        $this->actingAs($this->staff, 'web')->get(route('pharmacies.orders.index'))->assertOk()->assertSee('No answer');

        $this->actingAs($this->staff)->put(route('pharmacies.orders.take-back', $order))->assertSessionHas('success');
        $order->refresh();
        $this->assertSame(['preparing', null, null], [$order->status, $order->delivery_user_id, $order->delivery_problem]);
        $this->assertTrue($this->workflow->assignDelivery($order, $this->courier));
    }

    public function test_an_order_the_patient_refused_does_not_reopen_the_request(): void
    {
        [, $other] = $this->makePharmacy('Other');
        $order = $this->order('delivering');
        $this->workflow->reportProblem($order, $this->courier, 'Refused');
        Notification::fake();

        $this->assertTrue($this->workflow->cancel($order, 'pharmacy', 'Refused at the door'));
        $this->assertSame('cancelled', $order->request->fresh()->status);
        Notification::assertNotSentTo($other, NewClientRequestNotification::class);
        Notification::assertSentTo($this->client, OrderCancelledNotification::class,
            fn ($n) => ! str_contains(json_encode($n->toArray($this->client), JSON_UNESCAPED_UNICODE), 'open again'));
    }

    public function test_paid_by_mistake_can_be_undone_and_the_delivery_person_knows_what_to_collect(): void
    {
        $order = $this->order('delivering');
        $this->actingAs($this->staff)->put(route('pharmacies.orders.mark-paid', $order))->assertSessionHas('success');
        $this->told($this->courier, 'payment');
        $points = fn () => BonusPoint::where('source_type', 'order')->where('source_id', $order->id)->count();
        $this->assertSame(1, $points());

        $this->actingAs($this->staff)->put(route('pharmacies.orders.mark-unpaid', $order))->assertSessionHas('success');
        $this->assertFalse($order->fresh()->payed);
        $this->assertSame(0, $points());

        // Once the delivery person holds the cash, only handing it over closes it.
        $this->workflow->advance($order->fresh(), 'delivered', $this->courier);
        $this->actingAs($this->staff)->put(route('pharmacies.orders.mark-unpaid', $order))->assertSessionHas('error');
    }

    public function test_only_the_pharmacy_cancels_a_paid_order_and_then_refunds_it(): void
    {
        $order = $this->order();
        $this->workflow->markPaid($order);
        $this->assertFalse($this->workflow->cancel($order, 'client'));
        $this->assertTrue($this->workflow->cancel($order, 'pharmacy', 'Out of stock'));
        $this->actingAs($this->staff)->get(route('pharmacies.orders.index'))->assertSee(route('pharmacies.orders.mark-unpaid', $order));
        $this->assertTrue($this->workflow->markUnpaid($order));
        $this->assertFalse($order->fresh()->canBeUnpaid());
    }

    public function test_reminders_go_out_once(): void
    {
        $untaken = $this->order();
        $owed = $this->order('delivered');
        [$waiting, $address] = $this->makePatient();
        $request = $this->makeRequest($waiting, $address, $this->medicine);
        $offer = $this->makeOffer($this->staff, $request, $this->medicine);
        Order::whereKey($untaken->id)->toBase()->update(['updated_at' => now()->subHour()]);
        Order::whereKey($owed->id)->toBase()->update(['cash_collected_at' => now()->subHours(30)]);
        Offer::whereKey($offer->id)->toBase()->update(['created_at' => now()->subHours(5)]);
        ClientRequest::whereKey($request->id)->toBase()->update(['updated_at' => $old = now()->subDays(2)->startOfSecond()]);

        Notification::fake();
        $this->artisan('orders:remind')->assertSuccessful();
        $this->told($this->courier, 'available');
        $this->told($this->courier, 'cash_due');
        $this->told($this->staff, 'untaken');
        Notification::assertSentTo($waiting, OffersWaitingNotification::class);
        $this->assertEquals($old, $request->fresh()->updated_at); // expiry is not postponed

        Notification::fake();
        $this->artisan('orders:remind')->assertSuccessful();
        Notification::assertNothingSent();
    }

    public function test_delivery_people_see_only_their_city(): void
    {
        [$cityA, $cityB] = DB::table('areas')->select('city_id')->distinct()->limit(2)->pluck('city_id')->all();
        $this->pharmacy->update(['area_id' => DB::table('areas')->where('city_id', $cityA)->value('id')]);
        $this->courier->update(['city_id' => $cityA]);
        $far = $this->makeCourier('Far');
        $far->update(['city_id' => $cityB]);
        $order = $this->order();

        $this->told($this->courier, 'available');
        Notification::assertNotSentTo($far, DeliveryUpdateNotification::class);
        $this->actingAs($far)->get(route('delivery.orders.index'))->assertOk()->assertDontSee(route('delivery.orders.take', $order));
        $this->actingAs($far)->put(route('delivery.orders.take', $order))->assertSessionHas('error');
        $this->actingAs($this->courier)->put(route('delivery.orders.take', $order))->assertSessionHas('success');
    }

    public function test_switching_a_delivery_person_off_frees_uncollected_orders(): void
    {
        $order = $this->order();
        $this->workflow->assignDelivery($order, $this->courier);
        $this->actingAs($this->makeAdmin())->put(route('admin.users.update', $this->courier), [
            'name' => $this->courier->name, 'email' => $this->courier->email, 'phone_number' => $this->courier->phone_number,
        ])->assertSessionHasNoErrors();
        $this->assertFalse($this->courier->fresh()->is_active);
        $this->assertNull($order->fresh()->delivery_user_id);
    }

    public function test_addresses_belong_to_their_patient_and_stay_while_needed(): void
    {
        [$stranger] = $this->makePatient();
        $order = $this->order();
        $url = '/api/client-addresses/'.$this->address->id;

        Sanctum::actingAs($stranger);
        $this->putJson($url, ['address' => 'Hacked'])->assertNotFound();
        $this->deleteJson($url)->assertNotFound();

        Sanctum::actingAs($this->client);
        $this->putJson($url, ['address' => '15 New St'])->assertOk();
        $this->deleteJson($url)->assertStatus(422);
        $this->actingAs($this->client, 'client')->delete(route('client.addresses.destroy', $this->address))->assertSessionHas('error');

        $this->workflow->advance($order, 'delivered');
        $this->deleteJson($url)->assertOk();
        $this->assertNull(ClientAddress::find($this->address->id));
        $this->assertNull($order->request->fresh()->client_address_id);
        $this->app['auth']->forgetGuards();
        $this->actingAs($this->staff, 'web')->get(route('pharmacies.orders.index'))->assertOk();
    }

    public function test_deleting_an_account_removes_the_person_but_keeps_the_sale(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('requests/rx.jpg', 'x');
        $order = $this->order();
        $order->request->update(['images' => ['rx.jpg'], 'note' => 'private']);
        $delete = fn () => $this->actingAs($this->client->fresh(), 'client')->delete(route('client.profile.destroy'), ['password' => 'secret-password']);

        $delete()->assertSessionHasErrors('error'); // still on its way
        $this->workflow->advance($order, 'delivered');
        $delete()->assertRedirect(route('welcome'));

        $client = Client::find($this->client->id);
        $this->assertStringNotContainsString('01099887766', json_encode($client->getAttributes()));
        $this->assertNull($order->request->fresh()->note);
        $this->assertSame('—', $this->address->fresh()->address);
        Storage::disk('public')->assertMissing('requests/rx.jpg');
        $this->assertModelExists($order);

        [$new] = $this->makePatient();
        $this->assertTrue($new->erase());
        $this->assertModelMissing($new);
    }

    public function test_admin_deletes_are_refused_kindly_and_the_order_page_opens(): void
    {
        $admin = $this->makeAdmin();
        $order = $this->order('delivered');
        $this->actingAs($admin)->get(route('admin.orders.show', $order))->assertOk()->assertSee('Nile Pharmacy');
        $this->actingAs($admin)->get(route('admin.orders.index', ['cash' => 1]))->assertOk()->assertSee($this->courier->name);
        foreach ([['orders', $order], ['offers', $order->offer], ['client-requests', $order->request], ['pharmacies', $this->pharmacy]] as [$name, $model]) {
            $this->actingAs($admin)->delete(route("admin.$name.destroy", $model))->assertSessionHas('error');
            $this->assertModelExists($model);
        }
        $open = $this->makeRequest($this->client, $this->address, $this->medicine);
        $this->makeOffer($this->staff, $open, $this->medicine);
        $this->actingAs($admin)->delete(route('admin.client-requests.destroy', $open))->assertSessionHas('success');
        $this->assertModelMissing($open);
    }

    public function test_a_closed_pharmacys_offer_cannot_be_accepted(): void
    {
        $offer = $this->makeOffer($this->staff, $this->makeRequest($this->client, $this->address, $this->medicine), $this->medicine);
        $this->pharmacy->update(['is_active' => false]);
        $this->expectException(OfferAcceptanceException::class);
        app(OfferAcceptance::class)->accept($offer, $this->client);
    }

    public function test_a_paused_pharmacy_hears_only_about_its_own_requests(): void
    {
        [, $other] = $this->makePharmacy('Other');
        $this->actingAs($this->staff)->put(route('pharmacies.pause'))->assertRedirect(route('pharmacies.dashboard'));
        $this->actingAs($this->staff)->get(route('pharmacies.dashboard'))->assertOk();
        NewRequestNotifier::pharmacies($this->makeRequest($this->client, $this->address, $this->medicine));
        Notification::assertNotSentTo($this->staff, NewClientRequestNotification::class);
        Notification::assertSentTo($other, NewClientRequestNotification::class);

        NewRequestNotifier::pharmacies($this->makeRequest($this->client, $this->address, $this->medicine,
            ['model_type' => Pharmacy::class, 'model_id' => $this->pharmacy->id]));
        Notification::assertSentTo($this->staff, NewClientRequestNotification::class);
    }

    public function test_the_patients_phone_and_street_can_be_hidden_until_acceptance(): void
    {
        $request = $this->makeRequest($this->client, $this->address, $this->medicine, ['note' => 'Urgent, call 0109 988 7766']);
        $pages = [route('pharmacies.requests.index'), route('pharmacies.dashboard'), route('offers.create', $request->id)];

        // Hidden unless an admin turns it off.
        foreach ($pages as $page) {
            $this->actingAs($this->staff)->get($page)->assertOk()->assertDontSee('01099887766')->assertDontSee('12 Test St')->assertDontSee('0109 988 7766');
        }
        $this->actingAs($this->staff)->get($pages[0])->assertSee('Urgent, call ***');
        $this->actingAs($this->staff)->get($pages[0].'?search=01099887766')->assertViewHas('requests', fn ($found) => $found->total() === 0);

        $admin = $this->makeAdmin();
        $this->actingAs($admin)->put(route('admin.offer-settings.update'), []);
        $this->actingAs($this->staff)->get($pages[0])->assertSee('01099887766')->assertSee('12 Test St');
        $this->actingAs($admin)->put(route('admin.offer-settings.update'), ['hide_patient' => 1]);
        $this->actingAs($this->staff)->get($pages[0])->assertDontSee('01099887766');

        app(OfferAcceptance::class)->accept($this->makeOffer($this->staff, $request, $this->medicine), $this->client);
        $this->actingAs($this->staff)->get(route('pharmacies.orders.index'))->assertSee('01099887766')->assertSee('12 Test St');
        Setting::flushCache();
    }

    public function test_the_patients_phone_and_street_can_be_shown_to_the_delivery_person_only(): void
    {
        $request = $this->makeRequest($this->client, $this->address, $this->medicine, ['note' => 'Ring 0109 988 7766']);
        app(OfferAcceptance::class)->accept($this->makeOffer($this->staff, $request, $this->medicine), $this->client);
        $order = Order::latest('id')->first();
        $pages = [route('pharmacies.orders.index'), route('pharmacies.orders.invoice', $order)];
        foreach ($pages as $page) {
            $this->actingAs($this->staff)->get($page)->assertSee('01099887766')->assertSee('12 Test St');
        }

        $admin = $this->makeAdmin();
        $this->actingAs($admin)->get(route('admin.offer-settings.edit'))->assertOk()->assertViewHas('hidePatient', true)->assertViewHas('deliveryOnly', false)->assertSee('name="delivery_only"', false);
        $this->actingAs($admin)->put(route('admin.offer-settings.update'), ['delivery_only' => 1]);
        foreach ($pages as $page) {
            $this->actingAs($this->staff)->get($page)->assertOk()->assertSee($this->client->name)
                ->assertDontSee('01099887766')->assertDontSee('12 Test St')->assertDontSee('0109 988 7766');
        }
        $this->actingAs($this->staff)->get($pages[0].'?search=01099887766')->assertViewHas('orders', fn ($found) => $found->total() === 0);

        $this->assertTrue($this->workflow->assignDelivery($order, $this->courier));
        $this->actingAs($this->courier)->get(route('delivery.orders.index', ['tab' => 'mine']))->assertSee('01099887766')->assertSee('12 Test St');
        Setting::flushCache();
    }

    public function test_labs_see_the_patients_phone_and_street_only_after_winning(): void
    {
        [$winner, $loser, $idle] = array_map(function ($name) {
            $user = User::create(['name' => $name, 'email' => $name.'@lab.test', 'password' => 'secret-password']);
            $lab = \App\Models\Laboratory::create(['name' => $name, 'user_id' => $user->id, 'is_active' => true, 'type' => 'test']);
            $user->forceFill(['laboratory_id' => $lab->id, 'is_active' => true])->save();

            return $user->fresh();
        }, ['winner', 'loser', 'idle']);
        $test = \App\Models\MedicalTest::create(['test_name_en' => 'CBC', 'test_name_ar' => 'صورة دم', 'type' => 'test']);
        $request = ClientRequest::create(['client_id' => $this->client->id, 'client_address_id' => $this->address->id, 'type' => 'test', 'status' => 'pending',
            'pregnant' => false, 'diabetic' => false, 'heart_patient' => false, 'high_blood_pressure' => false, 'images' => []]);
        $request->lines()->create(['item_type' => 'test', 'medical_test_id' => $test->id, 'quantity' => 1, 'unit' => 'test']);
        $sees = function (User $user, string $page, bool $visible) {
            $response = $this->actingAs($user)->get($page)->assertOk()->assertSee($this->client->name);
            $visible ? $response->assertSee('01099887766') : $response->assertDontSee('01099887766')->assertDontSee('12 Test St');

            return $response;
        };
        $list = route('laboratories.requests.index');
        $offers = route('laboratories.offers.index');
        $search = fn (User $user, string $page, string $key, int $found) => $this->actingAs($user)->get($page.'?search=01099887766')
            ->assertViewHas($key, fn ($rows) => $rows->total() === $found);

        foreach ([$list, route('laboratories.dashboard'), route('offers.create', $request->id)] as $page) {
            $sees($winner, $page, false);
        }
        $search($winner, $list, 'requests', 0);

        [$won] = array_map(fn ($user) => Offer::create(['client_request_id' => $request->id, 'laboratory_id' => $user->laboratory_id, 'user_id' => $user->id,
            'status' => 'pending', 'total_price' => 100, 'request_type' => 'test', 'visit_price' => 0]), [$winner, $loser]);
        $sees($winner, $offers, false);
        $search($winner, $offers, 'offers', 0);

        app(OfferAcceptance::class)->accept($won, $this->client);
        $sees($winner, $offers, true);
        $search($winner, $offers, 'offers', 1);
        $sees($loser, $offers, false);
        $search($loser, $offers, 'offers', 0);
        $sees($idle, $list, false); // still listed for labs that never offered

        // Labs visit homes themselves, so "delivery person only" does not take the address from the winner.
        $this->actingAs($this->makeAdmin())->put(route('admin.offer-settings.update'), ['delivery_only' => 1]);
        $sees($winner, route('laboratories.offers.accepted'), true)->assertSee('12 Test St');
        $sees($loser, $offers, false);

        $this->actingAs($this->makeAdmin())->put(route('admin.offer-settings.update'), []);
        $sees($idle, $list, true);

        $quote = \App\Models\Quote::create(['model_type' => \App\Models\Laboratory::class, 'model_id' => $winner->laboratory_id, 'client_id' => $this->client->id, 'quote' => 'Price?']);
        $this->actingAs($winner)->putJson(route('laboratories.quotes.update', $quote), ['reply' => '100'])->assertOk()->assertDontSee('01099887766');
        Setting::flushCache();
    }

    public function test_offer_message_time_and_rating_reach_the_patient_without_a_hidden_phone(): void
    {
        $request = $this->makeRequest($this->client, $this->address, $this->medicine);
        $form = ['client_request_id' => $request->id, 'note' => 'Generic brand, call 0100 123 4567', 'delivery_minutes' => 60, 'visit_price' => 0,
            'offer_lines' => [['medicine_id' => $this->medicine->id, 'quantity' => 1, 'unit' => 'box', 'price' => 20]]];
        $this->actingAs($this->staff)->post(route('offers.store'), ['delivery_minutes' => 7] + $form)->assertSessionHasErrors('delivery_minutes');
        $this->actingAs($this->staff)->post(route('offers.store'), $form)->assertSessionHasNoErrors();
        Review::create(['reviewable_type' => Pharmacy::class, 'reviewable_id' => $this->pharmacy->id, 'client_id' => $this->client->id,
            'offer_id' => Offer::max('id'), 'rating' => 4]);

        $page = fn () => $this->actingAs($this->client, 'client')->get(route('client.offers.index'))->assertOk()->assertSee('Generic brand')->assertSee('4.0');
        $page()->assertSee('0100 123 4567');
        Setting::put(Offer::HIDE_PHARMACY_SETTING, '1');
        $page()->assertDontSee('0100 123 4567');
        Sanctum::actingAs($this->client);
        $this->getJson('/api/offers/list?request_id='.$request->id)->assertOk()
            ->assertJsonPath('offers.0.delivery_minutes', 60)->assertDontSee('0100 123 4567');
        Setting::flushCache();
    }

    public function test_the_owner_manages_staff_and_staff_do_not(): void
    {
        $as = fn ($user) => $this->actingAs($user->fresh());
        $form = ['name' => 'Helper', 'email' => 'helper@pharmacy.test', 'password' => 'secret-password'];
        $as($this->staff)->post(route('pharmacies.staff.store'), $form)->assertSessionHasNoErrors();
        $helper = User::where('email', 'helper@pharmacy.test')->firstOrFail();
        $this->assertSame([(int) $this->pharmacy->id, true, false], [(int) $helper->pharmacy_id, $helper->is_active, $helper->is_admin]);

        // Saving the pharmacy does not switch a turned-off account back on.
        $helper->update(['is_active' => false]);
        $as($this->staff)->put(route('pharmacies.pause'));
        $this->assertFalse($helper->fresh()->is_active);
        $helper->update(['is_active' => true]);
        $as($helper)->get(route('pharmacies.orders.index'))->assertOk();
        $as($helper)->get(route('pharmacies.staff.index'))->assertForbidden();
        [, $rival] = $this->makePharmacy('Rival');
        $as($rival)->delete(route('pharmacies.staff.destroy', $helper))->assertForbidden();
        $as($rival)->put(route('pharmacies.staff.update', $helper), $form)->assertForbidden();
        $as($this->staff)->get(route('pharmacies.staff.index'))->assertOk()->assertSee('Helper');
        $as($this->staff)->delete(route('pharmacies.staff.destroy', $this->staff))->assertForbidden();

        // With offers on record the account is closed, not deleted, and stays closed.
        $this->makeOffer($helper, $this->makeRequest($this->client, $this->address, $this->medicine), $this->medicine);
        $as($this->staff)->delete(route('pharmacies.staff.destroy', $helper))->assertSessionHas('success');
        $helper->refresh();
        $this->assertSame([null, false, false], [$helper->pharmacy_id, $helper->is_active, $helper->is_admin]);
        $as($this->staff)->post(route('pharmacies.staff.store'), $form)->assertSessionHasNoErrors();
    }

    public function test_reports_invoice_and_export(): void
    {
        $this->client->update(['name' => '=HYPERLINK("x")']);
        $order = $this->order('delivered');
        [, $rival] = $this->makePharmacy('Rival');

        $this->actingAs($this->staff)->get(route('pharmacies.reports.index'))->assertOk()->assertSee('100.00')->assertSee('Panadol');
        $csv = $this->actingAs($this->staff)->get(route('pharmacies.reports.index', ['export' => 1]))->assertOk()->streamedContent();
        $this->assertStringContainsString((string) $order->id, $csv);
        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringNotContainsString((string) $order->id.',', $this->actingAs($rival)->get(route('pharmacies.reports.index', ['export' => 1]))->streamedContent());

        $this->actingAs($this->staff)->get(route('pharmacies.orders.invoice', $order))->assertOk()->assertSee('Nile Pharmacy')->assertSee('12 Test St');
        $this->actingAs($rival)->get(route('pharmacies.orders.invoice', $order))->assertForbidden();
    }

    public function test_reset_codes_cannot_be_guessed(): void
    {
        DB::table('password_reset_codes')->insert(['phone' => '01099887766', 'code' => '123456', 'expires_at' => now()->addMinutes(10)]);
        foreach (range(1, 5) as $i) {
            $this->postJson('/api/password/check-code', ['phone_number' => '01099887766', 'code' => '00000'.$i])->assertStatus(422);
        }
        $this->postJson('/api/password/check-code', ['phone_number' => '01099887766', 'code' => '123456'])->assertStatus(422);
    }
}
