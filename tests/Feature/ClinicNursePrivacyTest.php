<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Client;
use App\Models\Clinic;
use App\Models\Doctor;
use App\Models\HomeNurseRequest;
use App\Models\Nurse;
use App\Models\NurseOffer;
use App\Models\Setting;
use App\Models\Specialization;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Tests\Concerns\BuildsPharmacyWorld;
use Tests\TestCase;

/** Home nurses and clinics reach a patient's phone and address only once accepted. */
class ClinicNursePrivacyTest extends TestCase
{
    use BuildsPharmacyWorld, DatabaseTransactions;

    private Client $client;
    private $address;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        [$this->client, $this->address] = $this->makePatient('01099887766');
        $this->client->update(['address' => '12 Test St']);
    }

    protected function tearDown(): void
    {
        Setting::flushCache();
        parent::tearDown();
    }

    private function user(string $name): User
    {
        $user = User::create(['name' => $name, 'email' => Str::random(10).'@staff.test', 'password' => 'secret-password']);
        $user->forceFill(['is_active' => true])->save();

        return $user;
    }

    /** @return array{0: User, 1: User, 2: Clinic} the doctor's login, the reception's, and the clinic */
    private function clinic(): array
    {
        $login = $this->user('Doctor');
        $doctor = Doctor::create(['user_id' => $login->id, 'name' => 'Doctor', 'specialization_id' => Specialization::firstOrCreate(['name' => 'General'], ['slug' => 'general-test'])->id]);
        $clinic = Clinic::create(['name' => 'Clinic', 'doctor_id' => $doctor->id]);
        $desk = $this->user('Reception');
        $desk->forceFill(['doctor_id' => $doctor->id, 'clinic_id' => $clinic->id])->save();

        return [$login->fresh(), $desk->fresh(), $clinic];
    }

    private function book(Clinic $clinic): Appointment
    {
        return Appointment::create(['client_id' => $this->client->id, 'doctor_id' => $clinic->doctor_id, 'clinic_id' => $clinic->id,
            'type' => 'medical_examination', 'status' => 'pending', 'appointment_date' => today(), 'appointment_time' => '10:00', 'price' => 100]);
    }

    public function test_a_nurse_sees_the_street_and_phone_only_after_winning(): void
    {
        $login = $this->user('Nurse');
        $nurse = Nurse::create(['user_id' => $login->id, 'gender' => 'female', 'area_ids' => [], 'status' => 'active']);
        $login->forceFill(['nurse_id' => $nurse->id])->save();
        $request = HomeNurseRequest::create(['client_id' => $this->client->id, 'address_id' => $this->address->id, 'service_type' => 'Wound Care & Dressing Changes',
            'medical_notes' => 'Call 0109 988 7766', 'visits_count' => 1, 'visit_start_date' => today(), 'visit_time' => '10:00', 'status' => 'pending']);

        foreach ([route('nurse.requests.index'), route('nurse.offers.create', ['request_id' => $request->id])] as $page) {
            $this->actingAs($login->fresh())->get($page)->assertOk()->assertSee($this->client->name)
                ->assertDontSee('12 Test St')->assertDontSee('01099887766')->assertDontSee('0109 988 7766');
        }

        $offer = NurseOffer::create(['home_nurse_request_id' => $request->id, 'nurse_id' => $nurse->id, 'visits_count' => 1, 'visit_period' => 'daily',
            'visit_price' => 100, 'total_price' => 100, 'price' => 100, 'status' => 'pending']);
        $this->actingAs($login->fresh())->get(route('nurse.dashboard'))->assertOk()->assertDontSee('12 Test St');
        $this->actingAs($this->client, 'client')->put(route('client.nurse-offers.accept', $offer))->assertSessionHas('success');
        foreach (['nurse.dashboard', 'nurse.visits.index'] as $page) {
            $this->actingAs($login->fresh(), 'web')->get(route($page))->assertOk()->assertSee('12 Test St')->assertSee('01099887766');
        }
    }

    public function test_a_clinic_sees_the_phone_and_file_only_after_accepting_the_booking(): void
    {
        [$doctor, $desk, $clinic] = $this->clinic();
        $file = route('practice.patients.show', $this->client);
        $desktop = route('practice.assistant.dashboard');

        // A stranger to this clinic: not in the page, and no file by address.
        $this->actingAs($desk)->get($desktop)->assertOk()->assertDontSee('01099887766');
        $this->actingAs($desk)->get($file)->assertForbidden();
        $this->actingAs($desk)->put(route('practice.patients.update', $this->client), ['name' => 'X', 'gender' => 'male', 'phone_number' => '01000000000'])->assertForbidden();
        $visit = ['type' => 'examination', 'scheduled_at' => now()->format('Y-m-d H:i')];
        $this->actingAs($desk)->post(route('practice.assistant.appointments.store'), $visit + ['client_id' => $this->client->id])->assertSessionHasErrors('client_id');

        $booking = $this->book($clinic);
        $manager = route('practice.doctor.manager.patients');
        $hidden = function () use ($desk, $doctor, $desktop, $file, $manager, $booking) {
            foreach ([[$desk, $desktop], [$desk, route('practice.appointments.ticket', $booking)], [$doctor, $manager], [$doctor, route('practice.doctor.dashboard')]] as [$who, $page]) {
                $this->actingAs($who)->get($page)->assertOk()->assertSee($this->client->name)->assertDontSee('01099887766')->assertDontSee('12 Test St');
            }
            $this->actingAs($doctor)->get(route('practice.doctor.examine', $booking))->assertRedirect(route('practice.doctor.dashboard'));
            $this->actingAs($doctor)->get($manager.'?search=01099887766')->assertViewHas('appointments', fn ($found) => $found->isEmpty());
            $this->actingAs($desk)->get($file)->assertForbidden();
        };
        $hidden();
        $this->actingAs($desk)->post(route('practice.assistant.pending.cancel'), ['appointment_id' => $booking->id]);
        $hidden(); // declining it does not open it either

        $booking->fresh()->update(['status' => 'pending']);
        $this->actingAs($desk)->post(route('practice.assistant.pending.confirm'), ['appointment_id' => $booking->id]);
        $this->actingAs($desk)->get($desktop)->assertOk()->assertSee('01099887766')->assertSee('12 Test St');
        $this->actingAs($desk)->get($file)->assertOk()->assertSee('01099887766');
        $this->actingAs($doctor)->get(route('practice.doctor.examine', $booking))->assertOk()->assertSee('01099887766');
        $this->actingAs($doctor)->get($manager.'?search=01099887766')->assertViewHas('appointments', fn ($found) => $found->count() === 1);
        $this->actingAs($desk)->post(route('practice.assistant.appointments.store'), $visit + ['client_id' => $this->client->id])->assertSessionHasNoErrors();
    }

    public function test_the_desk_finds_a_registered_patient_by_phone_and_name_together(): void
    {
        [, $desk] = $this->clinic();
        $add = fn (string $name) => $this->actingAs($desk)->post(route('practice.assistant.appointments.store'), ['type' => 'examination',
            'scheduled_at' => now()->format('Y-m-d H:i'), 'new_patient_name' => $name, 'new_patient_phone' => '+20 109 988 7766'])->assertSessionHasNoErrors();

        $add('Someone Else');
        $this->assertNotSame($this->client->id, Appointment::latest('id')->first()->client_id); // family sharing a phone
        $add($this->client->name);
        $this->assertSame($this->client->id, Appointment::latest('id')->first()->client_id);
    }

    public function test_the_kiosk_books_only_for_the_phone_just_typed(): void
    {
        [, , $clinic] = $this->clinic();
        $book = fn () => $this->post(route('practice.kiosk.book', $clinic), ['client_id' => $this->client->id, 'type' => 'examination']);

        $book()->assertRedirect(route('practice.kiosk.welcome', $clinic));
        $this->assertSame(0, Appointment::where('client_id', $this->client->id)->count());
        $this->post(route('practice.kiosk.lookup', $clinic), ['phone' => '01099887766'])->assertOk();
        $book();
        $ticket = fn () => $this->get(route('practice.kiosk.ticket', [$clinic, Appointment::where('client_id', $this->client->id)->sole()]));
        $ticket()->assertOk()->assertSee('01099887766');
        $this->flushSession();
        $ticket()->assertNotFound(); // a visitor guessing ticket numbers
    }
}
