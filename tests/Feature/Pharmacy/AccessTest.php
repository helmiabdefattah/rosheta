<?php

namespace Tests\Feature\Pharmacy;

use App\Models\ClientRequest;
use App\Models\Laboratory;
use App\Models\Nurse;
use App\Models\Offer;
use App\Models\Pharmacy;
use App\Models\User;
use App\Notifications\NewClientRequestNotification;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\BuildsPharmacyWorld;
use Tests\TestCase;

/** Who may see and change what: admin pages, prescriptions, prices, profiles. */
class AccessTest extends TestCase
{
    use BuildsPharmacyWorld, DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
    }

    public function test_only_admins_reach_the_admin_panel(): void
    {
        $this->actingAs($this->makeAdmin())->get(route('admin.users.index'))->assertOk();

        $stranger = User::create(['name' => 'X', 'email' => 'x@stranger.test', 'password' => 'secret-password']);
        $stranger->forceFill(['is_active' => true])->save();
        $this->actingAs($stranger->fresh())->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($this->makeCourier())->get(route('admin.users.index'))->assertForbidden();

        // The flag alone is not enough once the account belongs to a provider.
        [, $staff] = $this->makePharmacy();
        $staff->forceFill(['is_admin' => true])->save();
        $this->assertFalse($staff->fresh()->is_admin);
    }

    public function test_admin_creates_delivery_people_and_they_are_not_admins(): void
    {
        $admin = $this->makeAdmin();
        $form = ['name' => 'Rider', 'email' => 'rider@delivery.test', 'password' => 'secret-password', 'password_confirmation' => 'secret-password', 'is_delivery' => 1];

        $this->actingAs($admin)->post(route('admin.users.store'), $form)->assertSessionHasErrors('phone_number');
        $this->actingAs($admin)->post(route('admin.users.store'), $form + ['phone_number' => '01112223334'])->assertSessionHasNoErrors();

        $rider = User::where('email', 'rider@delivery.test')->firstOrFail();
        $this->assertTrue($rider->is_delivery);
        $this->assertFalse($rider->is_admin);
        $this->actingAs($admin)->get(route('admin.users.index'))->assertOk()->assertSee('Rider');
        $this->actingAs($admin)->get(route('admin.users.edit', $rider))->assertOk();

        auth()->logout();
        $this->post(route('login'), ['login' => $rider->email, 'email' => $rider->email, 'password' => 'secret-password'])
            ->assertRedirect(route('delivery.orders.index'));
    }

    public function test_a_deactivated_pharmacy_is_signed_out_and_cannot_use_the_app(): void
    {
        [$pharmacy, $staff] = $this->makePharmacy();
        $pharmacy->update(['is_active' => false]);

        $this->actingAs($staff->fresh())->get(route('pharmacies.orders.index'))->assertRedirect(route('login'));
        $this->postJson('/api/login', ['login' => $staff->email, 'password' => 'secret-password'])->assertStatus(422);
    }

    public function test_prescriptions_are_visible_only_to_the_patient_and_the_providers_concerned(): void
    {
        [$pharmacy, $staff] = $this->makePharmacy('Chosen');
        [, $otherStaff] = $this->makePharmacy('Other');
        [$client, $address] = $this->makePatient();
        [$otherClient] = $this->makePatient();
        $request = $this->makeRequest($client, $address, $this->makeMedicine(), [
            'model_type' => Pharmacy::class, 'model_id' => $pharmacy->id, 'images' => ['rx.jpg'],
        ]);

        foreach (['lines', 'images'] as $what) {
            $url = "/api/client-requests/{$request->id}/{$what}";
            $this->app['auth']->forgetGuards();
            $this->getJson($url)->assertUnauthorized();
            $this->actingAs($staff)->getJson($url)->assertOk();
            $this->actingAs($otherStaff)->getJson($url)->assertForbidden();
            $this->app['auth']->forgetGuards();
            $this->actingAs($client, 'client')->getJson($url)->assertOk();
            $this->actingAs($otherClient, 'client')->getJson($url)->assertForbidden();
        }

        $this->app['auth']->forgetGuards();
        $this->actingAs($otherStaff, 'web')->get(route('offers.create', $request->id))->assertForbidden();
    }

    public function test_a_pharmacy_never_sees_competitors_offers_and_sets_no_total(): void
    {
        [, $staffA] = $this->makePharmacy('Rival Pharmacy');
        [, $staffB] = $this->makePharmacy('Mine');
        [$client, $address] = $this->makePatient();
        $medicine = $this->makeMedicine();
        $request = $this->makeRequest($client, $address, $medicine);
        $rival = $this->makeOffer($staffA, $request, $medicine, 77);

        $this->actingAs($staffB)->get(route('offers.create', $request->id))->assertOk()->assertDontSee('Rival Pharmacy');
        $this->actingAs($staffB)->get(route('offers.show', $rival))->assertForbidden();

        $this->actingAs($staffB)->post(route('offers.store'), [
            'client_request_id' => $request->id, 'total_price' => 1, 'visit_price' => 15,
            'offer_lines' => [['medicine_id' => $medicine->id, 'quantity' => 3, 'unit' => 'box', 'price' => 20]],
        ])->assertSessionHasNoErrors();
        $this->assertEquals(75, Offer::where('pharmacy_id', $staffB->pharmacy_id)->value('total_price'));
    }

    public function test_nobody_edits_another_nurses_account(): void
    {
        $owner = User::create(['name' => 'Nurse', 'email' => 'n@nurse.test', 'password' => 'secret-password']);
        $nurse = new Nurse;
        $nurse->forceFill(['user_id' => $owner->id])->save();
        [, $staff] = $this->makePharmacy();

        $this->put("/nurses/{$nurse->id}", ['password' => 'hacked-password'])->assertRedirect(route('login'));
        $this->actingAs($staff)->put("/nurses/{$nurse->id}", ['password' => 'hacked-password'])->assertForbidden();
        $this->actingAs($staff)->delete("/nurses/{$nurse->id}")->assertStatus(405);
    }

    public function test_a_pharmacy_cannot_hand_itself_over_or_switch_itself_on(): void
    {
        [$pharmacy, $staff] = $this->makePharmacy();
        [, $other] = $this->makePharmacy('Other');

        $this->actingAs($staff)->get(route('pharmacies.profile.edit'))->assertOk()->assertDontSee($other->email);
        $this->actingAs($staff)->put(route('pharmacies.profile.update', $pharmacy), [
            'name' => 'Renamed', 'user_id' => $other->id, 'is_active' => 0,
        ])->assertSessionHasNoErrors();

        $pharmacy->refresh();
        $this->assertSame(['Renamed', $staff->id, true], [$pharmacy->name, (int) $pharmacy->user_id, $pharmacy->is_active]);
    }

    public function test_app_request_with_json_lines_keeps_photos_apart_and_reaches_the_chosen_pharmacy_only(): void
    {
        Storage::fake('public');
        [$chosen, $staff] = $this->makePharmacy('Chosen');
        [, $other] = $this->makePharmacy('Other');
        [$client, $address] = $this->makePatient();
        $medicine = $this->makeMedicine();
        Sanctum::actingAs($client);
        $body = fn (string $lines) => [
            'client_address_id' => $address->id, 'pregnant' => 0, 'diabetic' => 0, 'heart_patient' => 0, 'high_blood_pressure' => 0,
            'pharmacy_id' => $chosen->id, 'lines' => $lines, 'images' => [UploadedFile::fake()->image('image.jpg')],
        ];

        $this->postJson('/api/client-requests', $body('not json'))->assertStatus(422);
        $this->postJson('/api/client-requests', $body(json_encode([['medicine_id' => 0, 'quantity' => 1, 'unit' => 'box']])))->assertStatus(422);

        $lines = json_encode([['medicine_id' => $medicine->id, 'quantity' => 1, 'unit' => 'box']]);
        $this->postJson('/api/client-requests', $body($lines))->assertCreated();
        $this->postJson('/api/client-requests', $body($lines))->assertCreated();

        $images = ClientRequest::where('client_id', $client->id)->get()->flatMap->images;
        $this->assertCount(2, $images->unique());
        Storage::disk('public')->assertExists('requests/'.basename($images[0]));
        Notification::assertSentTo($staff, NewClientRequestNotification::class);
        Notification::assertNotSentTo($other, NewClientRequestNotification::class);
    }

    public function test_a_direct_lab_offer_uses_the_labs_price(): void
    {
        [$client] = $this->makePatient();
        $labUser = User::create(['name' => 'Lab', 'email' => 'lab@lab.test', 'password' => 'secret-password']);
        $lab = Laboratory::create(['name' => 'Lab', 'user_id' => $labUser->id, 'is_active' => true]);
        $test = \App\Models\MedicalTest::create(['test_name_en' => 'CBC', 'test_name_ar' => 'صورة دم', 'type' => 'test']);
        $line = ['item_type' => 'test', 'medical_test_id' => $test->id, 'price' => 1];
        Sanctum::actingAs($client);

        // Not published by this lab yet.
        $this->postJson('/api/offers/direct', ['type' => 'test', 'laboratory_id' => $lab->id, 'lines' => [$line]])->assertStatus(422);

        \App\Models\MedicalTestOffer::create(['laboratory_id' => $lab->id, 'medical_test_id' => $test->id, 'price' => 200, 'offer_price' => 150, 'discount' => 25]);
        $this->postJson('/api/offers/direct', ['type' => 'test', 'laboratory_id' => $lab->id, 'lines' => [$line]])
            ->assertOk()->assertJsonPath('status', true);
        $this->assertEquals(150, Offer::where('laboratory_id', $lab->id)->value('total_price'));
    }

    public function test_a_phone_belongs_to_whoever_signed_in_last(): void
    {
        [, $staff] = $this->makePharmacy();
        [$client] = $this->makePatient();
        $staff->update(['fcm_token_mobile' => 'same-phone']);
        $client->update(['fcm_token_mobile' => 'same-phone']);

        $this->assertNull($staff->fresh()->fcm_token_mobile);
        $this->assertSame('same-phone', $client->fresh()->fcm_token_mobile);
    }
}
