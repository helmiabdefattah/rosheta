<?php

namespace Tests\Feature;

use App\Models\ClientRequest;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\BuildsPharmacyWorld;
use Tests\TestCase;

/** Patients photograph a prescription or a medical file with the phone's camera. */
class PhotoUploadTest extends TestCase
{
    use BuildsPharmacyWorld, DatabaseTransactions;

    public function test_every_patient_upload_offers_the_camera(): void
    {
        [$client] = $this->makePatient();
        foreach ([
            route('client.medicine-requests.create'),
            route('client.test-requests.create', 'test'),
            route('client.test-requests.create', 'radiology'),
            route('client.dashboard'),
            route('client.profile.edit'),
        ] as $url) {
            $this->actingAs($client, 'client')->get($url)->assertOk()
                ->assertSee('capture="environment"', false)->assertSee('js/photo-upload.js', false);
        }
    }

    public function test_photos_alone_are_enough_for_a_medicine_request(): void
    {
        Notification::fake();
        Storage::fake('public');
        [$client, $address] = $this->makePatient();

        $this->actingAs($client, 'client')->post(route('client.test-requests.store', 'medicine'), [
            'client_address_id' => $address->id,
            'medicines' => [['medicine_id' => '', 'quantity' => 1, 'unit' => 'box']], // the form's empty first row
            'images' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg')],
        ])->assertSessionHasNoErrors();

        $this->assertCount(2, ClientRequest::where('client_id', $client->id)->latest('id')->first()->images);
        $this->assertCount(2, Storage::disk('public')->files('requests'));
    }
}
