<?php

namespace App\Http\Controllers\Clinic;

use App\Http\Controllers\Clinic\Concerns\ClinicContext;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\PatientReminder;
use App\Models\PregnancyRecord;
use App\Models\PregnancyUltrasound;
use App\Models\PregnancyVisit;
use App\Support\FetalBiometry;
use App\Support\PregnancyCalculator;
use App\Support\WomensCare;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/**
 * The pregnancy follow-up on the examination screen for women's clinics.
 *
 * Shown only for women's / obstetric specialisations (fixed by the acting
 * doctor's specialisation, never taken from the request). The pregnancy itself
 * is one row per patient, edited in place; antenatal visits are one row per
 * visit; ultrasounds and reminders accumulate as logs.
 */
class PregnancyRecordController extends Controller
{
    use ClinicContext;

    /** Set or correct the dating, the obstetric history and the follow-up status. */
    public function storeRecord(Request $request, Appointment $appointment): RedirectResponse
    {
        $doctor = $this->guard($request, $appointment);

        $count = ['nullable', 'integer', 'min:0', 'max:30'];
        $data = $request->validate([
            'dating_method' => ['required', Rule::in(['lmp', 'manual'])],
            'lmp_date' => ['nullable', 'date', 'before_or_equal:today', 'required_if:dating_method,lmp'],
            'cycle_length_days' => ['nullable', 'integer', 'min:20', 'max:45'],
            'ga_assessed_on' => ['nullable', 'date', 'before_or_equal:today', 'required_if:dating_method,manual'],
            'ga_weeks' => ['nullable', 'integer', 'min:0', 'max:45', 'required_if:dating_method,manual'],
            'ga_days' => ['nullable', 'integer', 'min:0', 'max:6'],
            'conception' => ['nullable', Rule::in(config('pregnancy.conception'))],
            'gravida' => $count,
            'para' => $count,
            'abortions' => $count,
            'living_children' => $count,
            'previous_cesareans' => $count,
            'height_cm' => ['nullable', 'numeric', 'min:100', 'max:220'],
            'pre_pregnancy_weight_kg' => ['nullable', 'numeric', 'min:25', 'max:250'],
            'blood_group' => ['nullable', 'string', 'max:8'],
            'risk_factors' => ['nullable', 'string', 'max:2000'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'outcome' => ['nullable', Rule::in(config('pregnancy.outcomes'))],
            'ended_at' => ['nullable', 'date', 'before_or_equal:today'],
        ]);

        $manual = $data['dating_method'] === 'manual';
        $ended = filled($data['outcome'] ?? null);
        $existing = PregnancyRecord::where('client_id', $appointment->client_id)->first();

        $record = PregnancyRecord::updateOrCreate(
            ['client_id' => $appointment->client_id],
            [
                'doctor_id' => $doctor->id,
                'dating_method' => $data['dating_method'],
                // Keep only the fields the chosen method uses, so the other
                // method's stale values can never drive the calculation.
                'lmp_date' => $manual ? null : $data['lmp_date'],
                'cycle_length_days' => $manual ? null : ($data['cycle_length_days'] ?? null),
                'ga_assessed_on' => $manual ? $data['ga_assessed_on'] : null,
                'ga_weeks' => $manual ? $data['ga_weeks'] : null,
                'ga_days' => $manual ? ($data['ga_days'] ?? 0) : null,
                'conception' => $data['conception'] ?? null,
                'gravida' => $data['gravida'] ?? null,
                'para' => $data['para'] ?? null,
                'abortions' => $data['abortions'] ?? null,
                'living_children' => $data['living_children'] ?? null,
                'previous_cesareans' => $data['previous_cesareans'] ?? null,
                'height_cm' => $data['height_cm'] ?? null,
                'pre_pregnancy_weight_kg' => $data['pre_pregnancy_weight_kg'] ?? null,
                'blood_group' => $data['blood_group'] ?? null,
                'risk_factors' => $data['risk_factors'] ?? null,
                'notes' => $data['notes'] ?? null,
                'notify_monthly' => $request->boolean('notify_monthly'),
                'is_active' => ! $ended,
                'outcome' => $data['outcome'] ?? null,
                'ended_at' => $ended ? ($data['ended_at'] ?? today()->toDateString()) : null,
            ],
        );

        // A new or reopened pregnancy starts its monthly notifications from the
        // month she is already in, so the first one goes out when the next starts.
        if (! $ended && (! $existing || ! $existing->is_active || $existing->last_month_notified === null)) {
            $this->baselineMonth($record);
        }

        return $this->back($appointment, 'pregnancy', __('app.pregnancy.dating_saved'));
    }

    /** Record this visit's fetal + maternal data (edited in place per visit). */
    public function storeVisit(Request $request, Appointment $appointment): RedirectResponse
    {
        $doctor = $this->guard($request, $appointment);

        $data = $request->validate([
            'weight_kg' => ['nullable', 'numeric', 'min:0', 'max:300'],
            'blood_pressure' => ['nullable', 'string', 'max:12'],
            'urine_protein' => ['nullable', 'string', 'max:12'],
            'urine_glucose' => ['nullable', 'string', 'max:12'],
            'hemoglobin' => ['nullable', 'numeric', 'min:2', 'max:25'],
            'edema' => ['nullable', 'string', 'max:20'],
            'fundal_height_cm' => ['nullable', 'numeric', 'min:0', 'max:60'],
            'fetal_heart_rate' => ['nullable', 'integer', 'min:0', 'max:300'],
            'presentation' => ['nullable', 'string', 'max:40'],
            'fetal_weight_g' => ['nullable', 'integer', 'min:0', 'max:9000'],
            'fetus_count' => ['nullable', 'integer', 'min:1', 'max:6'],
            'fetal_movements' => ['nullable', 'string', 'max:20'],
            'complaints' => ['nullable', 'string', 'max:2000'],
            'ultrasound' => ['nullable', 'string', 'max:2000'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $hasValue = collect($data)->contains(fn ($v) => $v !== null && $v !== '');
        if (! $hasValue) {
            return $this->back($appointment, 'pregnancy-fetal', __('app.pregnancy.visit_empty'), 'error');
        }

        // Freeze the gestational age as it stands on the visit date.
        $record = PregnancyRecord::where('client_id', $appointment->client_id)->first();
        $visitDate = $appointment->scheduled_at ?? now();

        PregnancyVisit::updateOrCreate(
            ['appointment_id' => $appointment->id],
            array_merge($data, [
                'client_id' => $appointment->client_id,
                'doctor_id' => $doctor->id,
                'ga_days' => $record?->gestationalAgeDays($visitDate),
                'recorded_at' => now(),
            ]),
        );

        return $this->back($appointment, 'pregnancy-fetal', __('app.pregnancy.visit_saved'));
    }

    /**
     * Log an ultrasound's findings. Whatever the doctor leaves blank that the
     * biometry can give (fetal weight, age by scan) is estimated; optionally the
     * scan re-dates the pregnancy.
     */
    public function storeUltrasound(Request $request, Appointment $appointment): RedirectResponse
    {
        $doctor = $this->guard($request, $appointment);

        $mm = ['nullable', 'numeric', 'min:0', 'max:500'];
        $data = $request->validate([
            'scan_date' => ['required', 'date', 'before_or_equal:today'],
            'scan_type' => ['nullable', Rule::in(config('pregnancy.scan_types'))],
            'fetus_count' => ['nullable', 'integer', 'min:1', 'max:6'],
            'fetal_heart_rate' => ['nullable', 'integer', 'min:0', 'max:300'],
            'crl_mm' => $mm,
            'bpd_mm' => $mm,
            'hc_mm' => $mm,
            'ac_mm' => $mm,
            'fl_mm' => $mm,
            'nt_mm' => ['nullable', 'numeric', 'min:0', 'max:20'],
            'efw_g' => ['nullable', 'integer', 'min:0', 'max:9000'],
            'afi_cm' => ['nullable', 'numeric', 'min:0', 'max:60'],
            'placenta_location' => ['nullable', 'string', 'max:40'],
            'placenta_grade' => ['nullable', 'string', 'max:10'],
            'presentation' => ['nullable', 'string', 'max:40'],
            'fetal_sex' => ['nullable', Rule::in(['male', 'female', 'unknown'])],
            'cervical_length_mm' => ['nullable', 'numeric', 'min:0', 'max:80'],
            'ga_scan_weeks' => ['nullable', 'integer', 'min:0', 'max:45'],
            'ga_scan_days' => ['nullable', 'integer', 'min:0', 'max:6'],
            'findings' => ['nullable', 'string', 'max:5000'],
        ]);

        $num = fn (string $key) => isset($data[$key]) && $data[$key] !== '' ? (float) $data[$key] : null;
        $scanDate = Carbon::parse($data['scan_date'])->startOfDay();
        $record = PregnancyRecord::where('client_id', $appointment->client_id)->first();

        // Age by scan: the doctor's own reading wins, else estimated from CRL / biometry.
        $gaByScan = isset($data['ga_scan_weeks'])
            ? (int) $data['ga_scan_weeks'] * 7 + (int) ($data['ga_scan_days'] ?? 0)
            : FetalBiometry::estimateGa($num('crl_mm'), $num('bpd_mm'), $num('hc_mm'), $num('ac_mm'), $num('fl_mm'));

        $measures = collect($data)->except(['ga_scan_weeks', 'ga_scan_days'])->all();

        PregnancyUltrasound::create(array_merge($measures, [
            'client_id' => $appointment->client_id,
            'appointment_id' => $appointment->id,
            'doctor_id' => $doctor->id,
            'ga_days' => $record?->gestationalAgeDays($scanDate),
            'ga_by_scan_days' => $gaByScan,
            'efw_g' => $data['efw_g'] ?? FetalBiometry::estimatedFetalWeight($num('hc_mm'), $num('ac_mm'), $num('fl_mm')),
        ]));

        // "Date the pregnancy from this scan": the scan's age becomes the anchor.
        if ($request->boolean('date_from_scan') && $gaByScan !== null) {
            $wasFollowed = $record && $record->is_active;
            $record = PregnancyRecord::updateOrCreate(
                ['client_id' => $appointment->client_id],
                [
                    'doctor_id' => $doctor->id,
                    'dating_method' => 'manual',
                    'ga_assessed_on' => $scanDate->toDateString(),
                    'ga_weeks' => intdiv($gaByScan, 7),
                    'ga_days' => $gaByScan % 7,
                    'is_active' => true,
                    'outcome' => null,
                    'ended_at' => null,
                ],
            );
            if (! $wasFollowed) {
                $this->baselineMonth($record);
            }
        }

        return $this->back($appointment, 'pregnancy-ultrasound', __('app.pregnancy.us_saved'));
    }

    /** Remove a scan. A doctor may only take back one they recorded themselves. */
    public function destroyUltrasound(Request $request, Appointment $appointment, PregnancyUltrasound $ultrasound): RedirectResponse
    {
        $doctor = $this->guard($request, $appointment);
        abort_unless((int) $ultrasound->client_id === (int) $appointment->client_id, 404);
        abort_unless((int) $ultrasound->doctor_id === (int) $doctor->id, 403);

        $ultrasound->delete();

        return $this->back($appointment, 'pregnancy-ultrasound', __('app.pregnancy.us_removed'));
    }

    /**
     * Schedule a reminder to the patient through the app: now, on a date, or on
     * the day the pregnancy reaches a given week.
     */
    public function storeReminder(Request $request, Appointment $appointment): RedirectResponse
    {
        $doctor = $this->guard($request, $appointment);

        $data = $request->validate([
            'preset' => ['nullable', 'string', 'max:40'],
            'message' => ['required', 'string', 'max:1000'],
            'when' => ['required', Rule::in(['now', 'date', 'week'])],
            'send_date' => ['nullable', 'required_if:when,date', 'date', 'after_or_equal:today'],
            'send_week' => ['nullable', 'required_if:when,week', 'integer', 'min:1', 'max:42'],
        ]);

        // An unedited preset goes out in both languages; anything typed is sent as written.
        $message = trim($data['message']);
        $preset = config('pregnancy.reminder_presets.'.($data['preset'] ?? ''));
        if (is_array($preset) && in_array($message, [$preset['ar'], $preset['en']], true)) {
            [$messageAr, $messageEn] = [$preset['ar'], $preset['en']];
        } else {
            $messageAr = $messageEn = $message;
        }

        // Scheduled reminders go out at 10:00 on their day.
        $sendAt = match ($data['when']) {
            'now' => now(),
            'date' => Carbon::parse($data['send_date'])->setTime(10, 0),
            'week' => $this->weekDate($appointment, (int) $data['send_week']),
        };
        if ($sendAt === null) {
            return $this->back($appointment, 'pregnancy-reminders', __('app.pregnancy.reminder_needs_dating'), 'error');
        }
        if ($data['when'] === 'week' && $sendAt->isPast()) {
            return $this->back($appointment, 'pregnancy-reminders', __('app.pregnancy.reminder_week_past'), 'error');
        }

        $reminder = PatientReminder::create([
            'client_id' => $appointment->client_id,
            'doctor_id' => $doctor->id,
            'clinic_id' => $appointment->clinic_id,
            'category' => 'pregnancy',
            'message_ar' => $messageAr,
            'message_en' => $messageEn,
            'send_at' => $sendAt,
        ]);

        if ($sendAt->lessThanOrEqualTo(now())) {
            $reminder->deliver();

            return $this->back($appointment, 'pregnancy-reminders', __('app.pregnancy.reminder_sent'));
        }

        return $this->back($appointment, 'pregnancy-reminders',
            __('app.pregnancy.reminder_scheduled', ['date' => $sendAt->format('Y-m-d')]));
    }

    /** Withdraw a reminder that has not gone out yet (own reminders only). */
    public function cancelReminder(Request $request, Appointment $appointment, PatientReminder $reminder): RedirectResponse
    {
        $doctor = $this->guard($request, $appointment);
        abort_unless((int) $reminder->client_id === (int) $appointment->client_id, 404);
        abort_unless((int) $reminder->doctor_id === (int) $doctor->id, 403);

        if ($reminder->isPending()) {
            $reminder->forceFill(['cancelled_at' => now()])->save();
        }

        return $this->back($appointment, 'pregnancy-reminders', __('app.pregnancy.reminder_cancelled'));
    }

    /** 10:00 on the day the pregnancy reaches $week weeks, or null without dating. */
    private function weekDate(Appointment $appointment, int $week): ?Carbon
    {
        $anchor = PregnancyRecord::where('client_id', $appointment->client_id)->first()?->anchor();

        return $anchor
            ? PregnancyCalculator::dateForGa($anchor[0], $anchor[1], $week * 7)->setTime(10, 0)
            : null;
    }

    /** Start the monthly notifications from the month she is in now. */
    private function baselineMonth(PregnancyRecord $record): void
    {
        $ga = $record->gestationalAgeDays();
        $record->forceFill([
            'last_month_notified' => $ga === null ? null : PregnancyCalculator::monthForDays($ga),
        ])->save();
    }

    /**
     * The acting doctor, having confirmed this is their appointment and their
     * clinic is a women's one.
     */
    private function guard(Request $request, Appointment $appointment): Doctor
    {
        $doctor = $this->clinicDoctor($request);
        abort_unless($appointment->doctor_id === $doctor->id, 403);

        $doctor->loadMissing('specialization');
        abort_unless(WomensCare::forSpecialization($doctor->specialization), 404);

        return $doctor;
    }

    private function back(Appointment $appointment, string $anchor, string $status, string $tone = 'status'): RedirectResponse
    {
        return redirect()
            ->to(route('practice.doctor.examine', $appointment).'#'.$anchor)
            ->with($tone, $status);
    }
}
