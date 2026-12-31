<?php

namespace Tests\Feature\Pharmacy;

use App\Models\ClientRequest;
use App\Models\Laboratory;
use App\Models\MedicalTest;
use App\Models\Pharmacy;
use App\Models\User;
use App\Notifications\ClientRequestChangedNotification as Changed;
use App\Notifications\NewClientRequestNotification;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Tests\Concerns\BuildsPharmacyWorld;
use Tests\TestCase;

/** Pharmacies and labs hear that the patient edited a request they can still offer on. */
class RequestEditedNoticeTest extends TestCase
{
    use BuildsPharmacyWorld, DatabaseTransactions;

    private $client;
    private $address;
    private $medicine;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        [$this->client, $this->address] = $this->makePatient();
        $this->medicine = $this->makeMedicine();
    }

    private function save(ClientRequest $request, array $data)
    {
        return $this->actingAs($this->client, 'client')->put(route('client.requests.pharmacy-lab.update', $request),
            $data + ['client_address_id' => $request->client_address_id])->assertSessionHas('success');
    }

    private function rows(int $quantity): array
    {
        return ['edit_items' => 1, 'medicines' => [['medicine_id' => $this->medicine->id, 'quantity' => $quantity, 'unit' => 'box']]];
    }

    private function makeLab(string $type): User
    {
        $user = User::create(['name' => 'Lab', 'email' => Str::random(10).'@lab.test', 'password' => 'secret-password']);
        $lab = Laboratory::create(['name' => "Lab $type", 'type' => $type, 'user_id' => $user->id, 'is_active' => true]);
        $user->forceFill(['laboratory_id' => $lab->id, 'is_active' => true])->save();

        return $user->fresh();
    }

    public function test_pharmacies_hear_when_only_the_medicines_change(): void
    {
        [, $staff] = $this->makePharmacy('Open');
        [, $closed] = $this->makePharmacy('Closed', active: false);
        $request = $this->makeRequest($this->client, $this->address, $this->medicine);

        // Saved without a change: nobody is disturbed.
        $this->save($request, $this->rows(2));
        Notification::assertNothingSent();

        $this->save($request, $this->rows(5));
        Notification::assertSentTo($staff, Changed::class, fn ($n) => ! $n->hasOffer && ! $n->deleted
            && $n->toArray($staff)['url'] === route('pharmacies.requests.index'));
        Notification::assertNotSentTo($closed, Changed::class);

        // Another save right after does not ring every phone again.
        $this->save($request, $this->rows(6));
        Notification::assertSentToTimes($staff, Changed::class, 1);
        $this->travel(6)->minutes();
        $this->save($request, $this->rows(7));
        Notification::assertSentToTimes($staff, Changed::class, 2);
    }

    public function test_a_request_sent_to_one_pharmacy_stays_with_it(): void
    {
        [$chosen, $staff] = $this->makePharmacy('Chosen');
        [, $other] = $this->makePharmacy('Other');
        $request = $this->makeRequest($this->client, $this->address, $this->medicine, ['model_type' => Pharmacy::class, 'model_id' => $chosen->id]);

        $this->save($request, ['note' => 'After 5 pm']);
        Notification::assertSentTo($staff, Changed::class);
        Notification::assertNotSentTo($other, Changed::class);
    }

    public function test_a_waiting_offer_gets_its_own_message(): void
    {
        [, $offered] = $this->makePharmacy('Offered');
        [, $other] = $this->makePharmacy('Other');
        $request = $this->makeRequest($this->client, $this->address, $this->medicine);
        $this->makeOffer($offered, $request, $this->medicine);

        $this->save($request, ['note' => 'New note']);
        Notification::assertSentToTimes($offered, Changed::class, 1);
        Notification::assertSentTo($offered, Changed::class, fn ($n) => $n->hasOffer);
        Notification::assertSentTo($other, Changed::class, fn ($n) => ! $n->hasOffer);
    }

    public function test_labs_hear_about_new_and_edited_requests_of_their_kind(): void
    {
        $lab = $this->makeLab('test');
        $scans = $this->makeLab('radiology');
        [, $pharmacy] = $this->makePharmacy();
        $test = MedicalTest::create(['type' => 'test', 'test_name_en' => 'CBC', 'test_name_ar' => 'صورة دم']);

        $this->actingAs($this->client, 'client')->post(route('client.test-requests.store', 'test'), ['tests' => [['test_id' => $test->id]]])->assertSessionHasNoErrors();
        Notification::assertSentTo($lab, NewClientRequestNotification::class);
        Notification::assertNotSentTo($scans, NewClientRequestNotification::class);

        $request = ClientRequest::where('client_id', $this->client->id)->sole();
        $this->save($request, ['edit_items' => 1, 'tests' => [['test_id' => $test->id], ['test_id' => $test->id]]]);
        Notification::assertSentTo($lab, Changed::class, fn ($n) => $n->toArray($lab)['url'] === route('laboratories.requests.index'));
        Notification::assertNotSentTo($scans, Changed::class);
        Notification::assertNotSentTo($pharmacy, Changed::class);
    }
}
