<?php

namespace App\Http\Controllers\Clinic;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Client;
use App\Models\Clinic;
use App\Models\Prescription;
use App\Notifications\PrintPrescriptionNotification;
use App\Notifications\PrintQueueTicketNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Self-service Kiosk for a single clinic (public, no login). A patient
 * identifies themselves by phone; the kiosk finds their file, prints today's
 * ticket if they already have an appointment, books a new one, or registers a
 * brand-new patient. Scoped to a clinic via the route parameter.
 */
class KioskController extends Controller
{
    public function welcome(Clinic $clinic): View
    {
        return view('clinic.kiosk.welcome', compact('clinic'));
    }

    public function lookup(Request $request, Clinic $clinic): RedirectResponse|View
    {
        $data = $request->validate(['phone' => ['required', 'string', 'max:50']]);
        $phone = trim($data['phone']);
        $patient = $this->findLocalPatient($phone);

        if (! $patient) {
            return redirect()->route('practice.kiosk.register', ['clinic' => $clinic->id, 'phone' => $phone]);
        }

        // Already booked today: this is a check-in, so print their existing
        // number on the ticket printer rather than sending them to the browser
        // print page.
        if ($appointment = $this->todaysAppointment($clinic, $patient)) {
            return $this->afterCheckIn($clinic, $appointment);
        }

        $request->session()->put('kiosk_patient', $patient->id);

        return view('clinic.kiosk.found', compact('patient', 'clinic'));
    }

    public function register(Request $request, Clinic $clinic): View
    {
        $phone = (string) $request->query('phone', '');

        return view('clinic.kiosk.register', compact('phone', 'clinic'));
    }

    public function store(Request $request, Clinic $clinic): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:50'],
            'gender' => ['nullable', 'in:male,female'],
            'age' => ['nullable', 'integer', 'min:0', 'max:150'],
            'type' => ['required', 'in:examination,consultation'],
        ]);

        // Patients give their age at the kiosk; store it as a 1 Jan birth date
        // of the implied year so the file still carries a usable date of birth.
        $dob = $request->filled('age')
            ? Carbon::create(Carbon::now()->year - (int) $data['age'], 1, 1)->toDateString()
            : null;

        $patient = Client::create([
            'name' => $data['name'],
            'phone_number' => $data['phone'],
            'gender' => $data['gender'] ?? null,
            'dob' => $dob,
            // Walk-in patients aren't app users; give them a random password so
            // the non-nullable clients.password column is satisfied.
            'password' => Str::random(40),
        ]);

        $appointment = $this->bookAppointment($clinic, $patient, $data['type']);

        return $this->afterCheckIn($clinic, $appointment);
    }

    public function book(Request $request, Clinic $clinic): RedirectResponse
    {
        $data = $request->validate([
            'client_id' => ['required', 'exists:clients,id'],
            'type' => ['required', 'in:examination,consultation'],
        ]);

        // Only whoever just typed their phone: a booking opens the patient's file to the clinic.
        if ((int) $request->session()->pull('kiosk_patient') !== (int) $data['client_id']) {
            return redirect()->route('practice.kiosk.welcome', $clinic);
        }
        $patient = Client::findOrFail($data['client_id']);

        $appointment = $this->todaysAppointment($clinic, $patient)
            ?? $this->bookAppointment($clinic, $patient, $data['type']);

        return $this->afterCheckIn($clinic, $appointment);
    }

    /**
     * Every check-in ends here — new walk-in, new booking, or a patient who
     * already had a reservation today. Push the queue ticket to the clinic's
     * Bluetooth printer via the staff app (best effort — check-in must never
     * fail on it). When a printer is online the ticket prints itself, so skip
     * the browser print page; otherwise fall back to it.
     */
    /** The phone-entry screen for a patient collecting their own prescription. */
    public function prescription(Clinic $clinic): View
    {
        return view('clinic.kiosk.prescription', compact('clinic'));
    }

    /**
     * Print the patient's latest prescription from this clinic on the clinic's
     * own printer, once.
     *
     * This route is public — it is the waiting-room screen — so it is
     * deliberately narrow: it only ever reaches the most recent prescription
     * written by this clinic's doctor, it prints to the clinic's own printer
     * rather than showing anything on screen, and self_printed_at makes it a
     * single copy. Anything else, including "no prescription", returns the same
     * neutral screen so the kiosk cannot be used to probe who is a patient here.
     */
    public function printPrescription(Request $request, Clinic $clinic): View
    {
        $data = $request->validate(['phone' => ['required', 'string', 'max:50']]);

        $patient = $this->findLocalPatient(trim($data['phone']));
        $prescription = $patient ? $this->latestPrescriptionAt($clinic, $patient) : null;

        if (! $prescription) {
            return view('clinic.kiosk.prescription', [
                'clinic' => $clinic,
                'result' => 'none',
            ]);
        }

        if ($prescription->wasSelfPrinted()) {
            return view('clinic.kiosk.prescription', [
                'clinic' => $clinic,
                'result' => 'already',
                'printedAt' => $prescription->self_printed_at,
            ]);
        }

        // Stamp before sending: a printer that is offline still consumes the one
        // copy, which is the safe way round for a public button. The front desk
        // can always print another from the dashboard.
        $prescription->forceFill(['self_printed_at' => now()])->save();

        try {
            PrintPrescriptionNotification::sendToClinicStaff($prescription);
        } catch (\Throwable $e) {
            report($e);

            return view('clinic.kiosk.prescription', [
                'clinic' => $clinic,
                'result' => 'failed',
            ]);
        }

        return view('clinic.kiosk.prescription', [
            'clinic' => $clinic,
            'result' => 'printed',
            'code' => $prescription->code,
        ]);
    }

    /** This patient's most recent prescription from this clinic's doctor. */
    private function latestPrescriptionAt(Clinic $clinic, Client $patient): ?Prescription
    {
        return Prescription::where('client_id', $patient->id)
            ->where('doctor_id', $clinic->doctor_id)
            ->latest('id')
            ->first();
    }

    private function afterCheckIn(Clinic $clinic, Appointment $appointment): RedirectResponse
    {
        try {
            PrintQueueTicketNotification::sendToClinicStaff($appointment);
        } catch (\Throwable $e) {
            report($e);
        }

        // Tell the patient their number and how many are still ahead.
        try {
            \App\Notifications\QueueReservationNotification::sendTo($appointment);
        } catch (\Throwable $e) {
            report($e);
        }

        if ($clinic->hasConnectedPrinter()) {
            // Ticket auto-prints on the clinic's Bluetooth printer (FCM); send
            // the patient straight back to the waiting-room check-in display.
            return redirect()->route('practice.display.screen', [
                'clinic' => $clinic->id,
                'checkin' => 1,
                'started' => 1,
            ]);
        }

        // No printer online: fall back to the browser-printable ticket page.
        session(['kiosk_ticket' => $appointment->id]);

        return redirect()->route('practice.kiosk.ticket', ['clinic' => $clinic->id, 'appointment' => $appointment->id]);
    }

    /** Public page with a name and phone: only the ticket this kiosk just issued. */
    public function ticket(Clinic $clinic, Appointment $appointment): View
    {
        abort_unless((int) session('kiosk_ticket') === $appointment->id, 404);
        $appointment->load(['client', 'doctor', 'clinic']);

        return view('clinic.appointments.ticket', compact('appointment'));
    }

    /** Match a local patient by phone, comparing digits only. */
    private function findLocalPatient(string $phone): ?Client
    {
        $digits = preg_replace('/\D/', '', $phone);

        if ($digits === '') {
            return null;
        }

        return Client::whereNotNull('phone_number')
            ->get()
            ->first(fn (Client $c) => preg_replace('/\D/', '', (string) $c->phone_number) === $digits);
    }

    /** Today's still-active appointment for a patient at this clinic, if any. */
    private function todaysAppointment(Clinic $clinic, Client $patient): ?Appointment
    {
        return Appointment::where('clinic_id', $clinic->id)
            ->where('client_id', $patient->id)
            ->whereDate('scheduled_at', today())
            ->whereNotIn('status', ['cancelled', 'completed'])
            ->orderBy('queue_number')
            ->first();
    }

    /** Create a walk-in appointment for today with the next queue number. */
    private function bookAppointment(Clinic $clinic, Client $patient, string $type): Appointment
    {
        $now = Carbon::now();
        $doctorId = $clinic->doctor_id;

        $queue = (Appointment::where('doctor_id', $doctorId)
            ->whereDate('scheduled_at', $now->toDateString())
            ->max('queue_number') ?? 0) + 1;

        // The ticket is printed by afterCheckIn(), which every caller goes
        // through — don't send it from here as well.
        return Appointment::create([
            'client_id' => $patient->id,
            'doctor_id' => $doctorId,
            'clinic_id' => $clinic->id,
            'type' => $type,
            'status' => 'scheduled',
            'source' => 'system',
            'scheduled_at' => $now,
            'queue_number' => $queue,
            'price' => $clinic->priceFor($type),
            'reason' => __('app.kiosk.walk_in'),
        ]);
    }
}
