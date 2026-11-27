<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PregnancyRecord;
use App\Models\PregnancyUltrasound;
use App\Support\PregnancyCalculator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/**
 * Pregnancy data for the patient's mobile app: her followed pregnancy (as her
 * doctor dated it) and a due-date calculator using the same maths as the
 * doctor's screen (App\Support\PregnancyCalculator).
 */
class PregnancyController extends Controller
{
    /** GET /api/pregnancy — the pregnancy her doctor is following, if any. */
    public function show(Request $request): JsonResponse
    {
        $client = $request->user();
        $record = PregnancyRecord::where('client_id', $client->id)->first();

        if (! $record) {
            return response()->json(['pregnancy' => null]);
        }

        $scans = PregnancyUltrasound::where('client_id', $client->id)
            ->orderByDesc('scan_date')->orderByDesc('id')->limit(12)->get()
            ->map(fn (PregnancyUltrasound $us) => [
                'scan_date' => $us->scan_date->toDateString(),
                'scan_type' => $us->scan_type,
                'ga_by_scan_days' => $us->ga_by_scan_days,
                'fetal_heart_rate' => $us->fetal_heart_rate,
                'crl_mm' => $us->crl_mm,
                'bpd_mm' => $us->bpd_mm,
                'hc_mm' => $us->hc_mm,
                'ac_mm' => $us->ac_mm,
                'fl_mm' => $us->fl_mm,
                'efw_g' => $us->efw_g,
                'afi_cm' => $us->afi_cm,
                'placenta_location' => $us->placenta_location,
                'presentation' => $us->presentation,
                'fetal_sex' => $us->fetal_sex,
            ]);

        return response()->json([
            'pregnancy' => [
                'active' => (bool) $record->is_active,
                'outcome' => $record->outcome,
                'ended_at' => $record->ended_at?->toDateString(),
                'dating_method' => $record->dating_method,
                'reference_date' => $record->referenceDate()?->toDateString(),
                'summary' => $record->is_active ? $record->summary() : null,
                'ultrasounds' => $scans,
            ],
        ]);
    }

    /**
     * GET /api/pregnancy/calculate — due date and today's figures from:
     *   method=lmp        date (first day of last period), cycle_length (optional)
     *   method=scan       date (scan day), ga_weeks, ga_days
     *   method=conception date
     *   method=ivf        date (transfer day), embryo_days (3 or 5)
     */
    public function calculate(Request $request): JsonResponse
    {
        $data = $request->validate([
            'method' => ['required', Rule::in(['lmp', 'scan', 'conception', 'ivf'])],
            'date' => ['required', 'date', 'before_or_equal:today'],
            'cycle_length' => ['nullable', 'integer', 'min:20', 'max:45'],
            'ga_weeks' => ['nullable', 'required_if:method,scan', 'integer', 'min:0', 'max:45'],
            'ga_days' => ['nullable', 'integer', 'min:0', 'max:6'],
            'embryo_days' => ['nullable', 'required_if:method,ivf', Rule::in([3, 5])],
        ]);

        $date = Carbon::parse($data['date']);
        [$anchor, $anchorGa] = match ($data['method']) {
            'lmp' => PregnancyCalculator::anchorFromLmp($date, isset($data['cycle_length']) ? (int) $data['cycle_length'] : null),
            'scan' => PregnancyCalculator::anchorFromScan($date, (int) $data['ga_weeks'] * 7 + (int) ($data['ga_days'] ?? 0)),
            'conception' => PregnancyCalculator::anchorFromConception($date),
            'ivf' => PregnancyCalculator::anchorFromIvf($date, (int) $data['embryo_days']),
        };

        return response()->json(PregnancyCalculator::summary($anchor, $anchorGa));
    }
}
