<?php

namespace Tests\Feature\Pharmacy;

use App\Models\ClientRequest;
use App\Models\MedicalTest;
use App\Models\Offer;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\BuildsPharmacyWorld;
use Tests\TestCase;

/** The patient sees what they asked for, and can change it until a pharmacy or lab has priced it. */
class EditRequestItemsTest extends TestCase
{
    use BuildsPharmacyWorld, DatabaseTransactions;

    private $client;
    private $medicine;
    private ClientRequest $request;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        Storage::fake('public');
        [$this->client, $address] = $this->makePatient();
        $this->medicine = $this->makeMedicine('Old Medicine');
        $this->request = $this->makeRequest($this->client, $address, $this->medicine, ['images' => ['one.jpg', 'two.jpg']]);
    }

    private function save(array $data)
    {
        return $this->actingAs($this->client, 'client')->put(route('client.requests.pharmacy-lab.update', $this->request),
            $data + ['client_address_id' => $this->request->client_address_id]);
    }

    private function images(): array
    {
        return array_map('basename', $this->request->fresh()->images);
    }

    public function test_the_details_show_medicines_and_photos(): void
    {
        $show = fn () => $this->actingAs($this->client, 'client')->get(route('client.requests.pharmacy-lab.show', $this->request))->assertOk();
        $show()->assertSee('Old Medicine')->assertSee('requests/one.jpg')->assertSee('requests/two.jpg');

        $this->request->lines()->delete();
        $show()->assertSee('requests/one.jpg')->assertSee('photos only');
    }

    public function test_medicines_and_photos_change_before_an_offer(): void
    {
        $new = $this->makeMedicine('New Medicine');
        $this->actingAs($this->client, 'client')->get(route('client.requests.pharmacy-lab.edit', $this->request))
            ->assertOk()->assertSee('Old Medicine')->assertSee('name="remove_images[]"', false);

        $this->save([
            'edit_items' => 1,
            'medicines' => [['medicine_id' => '', 'quantity' => 1], ['medicine_id' => $new->id, 'quantity' => 3, 'unit' => 'strip']],
            'remove_images' => ['one.jpg', '../../.env'],
            'images' => [UploadedFile::fake()->image('new.jpg')],
        ])->assertSessionHasNoErrors()->assertSessionHas('success');

        $line = $this->request->lines()->sole();
        $this->assertSame([$new->id, 3, 'strip', 'medicine'], [$line->medicine_id, (int) $line->quantity, $line->unit, $line->item_type]);
        $images = $this->images();
        $this->assertCount(2, $images);
        $this->assertSame('two.jpg', $images[0]);
        Storage::disk('public')->assertExists('requests/'.$images[1]);
    }

    public function test_a_request_cannot_be_left_empty(): void
    {
        $this->save(['edit_items' => 1, 'remove_images' => ['one.jpg', 'two.jpg']])->assertSessionHasErrors('items');
        $this->assertSame(1, $this->request->lines()->count());
        $this->assertCount(2, $this->images());

        // Photos alone are enough.
        $this->save(['edit_items' => 1])->assertSessionHasNoErrors();
        $this->assertSame(0, $this->request->lines()->count());
    }

    public function test_items_are_fixed_once_a_pharmacy_has_offered(): void
    {
        [, $staff] = $this->makePharmacy();
        $offer = $this->makeOffer($staff, $this->request, $this->medicine);
        $edit = fn () => $this->actingAs($this->client, 'client')->get(route('client.requests.pharmacy-lab.edit', $this->request))->assertOk();
        $edit()->assertDontSee('name="edit_items"', false);

        // The page was open since before the offer: nothing is saved, not even the note.
        $this->save(['edit_items' => 1, 'note' => 'Late', 'medicines' => []])->assertSessionHas('error');
        $this->assertSame(1, $this->request->lines()->count());
        $this->assertNull($this->request->fresh()->note);

        // The note alone can still change, and leaves the medicines and photos as they are.
        $this->save(['note' => 'Call me'])->assertSessionHas('success');
        $this->assertSame(['Call me', 1, 2], [$this->request->fresh()->note, $this->request->lines()->count(), count($this->images())]);

        $offer->update(['status' => 'rejected']);
        $edit()->assertSee('name="edit_items"', false);
    }

    public function test_lab_requests_change_the_same_way_until_a_lab_offers(): void
    {
        foreach (['test', 'radiology'] as $type) {
            [$old, $new] = array_map(fn ($name) => MedicalTest::create(['type' => $type, 'test_name_en' => "$name $type", 'test_name_ar' => $name]), ['Old', 'New']);
            $this->request = ClientRequest::create(['client_id' => $this->client->id, 'type' => $type, 'status' => 'pending', 'images' => ['one.jpg']]);
            $this->request->lines()->create(['item_type' => $type, 'medical_test_id' => $old->id, 'quantity' => 1]);
            $edit = fn () => $this->actingAs($this->client, 'client')->get(route('client.requests.pharmacy-lab.edit', $this->request))->assertOk();
            $edit()->assertSee("Old $type")->assertSee('name="edit_items"', false);

            // No address: it is only needed for a home visit.
            $this->save(['edit_items' => 1, 'client_address_id' => null, 'remove_images' => ['one.jpg'],
                'tests' => [['test_id' => $old->id], ['test_id' => ''], ['test_id' => $new->id]]])
                ->assertSessionHasNoErrors()->assertSessionHas('success');
            $lines = $this->request->lines()->orderBy('id')->get();
            $this->assertSame([$old->id, $new->id], $lines->pluck('medical_test_id')->all());
            $this->assertSame([$type, 1], [$lines[1]->item_type, (int) $lines[1]->quantity]);
            $this->assertSame([], $this->images());
            $this->save(['edit_items' => 1, 'tests' => []])->assertSessionHasErrors('items');

            Offer::create(['client_request_id' => $this->request->id, 'user_id' => $this->makeAdmin()->id, 'status' => 'pending', 'total_price' => 10, 'request_type' => $type]);
            $edit()->assertDontSee('name="edit_items"', false);
            $this->save(['edit_items' => 1, 'tests' => [['test_id' => $old->id]]])->assertSessionHas('error');
            $this->assertSame(2, $this->request->lines()->count());
        }
    }

    public function test_only_the_owner_edits(): void
    {
        [$stranger] = $this->makePatient();
        $this->actingAs($stranger, 'client')->put(route('client.requests.pharmacy-lab.update', $this->request), ['edit_items' => 1])->assertForbidden();
    }
}
