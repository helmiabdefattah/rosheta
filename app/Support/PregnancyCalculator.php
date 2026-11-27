<?php

namespace App\Support;

use Illuminate\Support\Carbon;

/**
 * Pregnancy dating maths, shared by the doctor's screen, the patient's own
 * calculator, the API and the monthly notifications so they can never disagree.
 *
 * Every method reduces to an ANCHOR: a calendar date plus the gestational age
 * (in days) on that date. Gestational age is counted from the first day of the
 * last menstrual period (LMP = day 0), so:
 *
 *   LMP              : anchor = LMP (shifted by cycle length − 28), age 0
 *   Ultrasound/manual: anchor = scan date, age = the age read on the scan
 *   Conception       : anchor = conception date, age 14 days
 *   IVF transfer     : anchor = transfer date, age 14 + embryo age (3 or 5)
 *
 * Age on any day = anchor age + days since the anchor; the expected delivery
 * date is 280 days (40 weeks) of gestation.
 */
class PregnancyCalculator
{
    public const TERM_DAYS = 280;

    /** Pregnancy "months" are counted in 30-day steps, so month 10 is the last weeks to term. */
    public const MONTH_DAYS = 30;

    /** @return array{0: Carbon, 1: int} */
    public static function anchorFromLmp(Carbon $lmp, ?int $cycleLengthDays = null): array
    {
        // Naegele's rule assumes a 28-day cycle; a longer cycle ovulates later.
        $shift = $cycleLengthDays ? $cycleLengthDays - 28 : 0;

        return [$lmp->copy()->startOfDay()->addDays($shift), 0];
    }

    /** @return array{0: Carbon, 1: int} */
    public static function anchorFromScan(Carbon $scanDate, int $gaDaysOnScan): array
    {
        return [$scanDate->copy()->startOfDay(), $gaDaysOnScan];
    }

    /** @return array{0: Carbon, 1: int} */
    public static function anchorFromConception(Carbon $conceptionDate): array
    {
        return [$conceptionDate->copy()->startOfDay(), 14];
    }

    /** @return array{0: Carbon, 1: int} */
    public static function anchorFromIvf(Carbon $transferDate, int $embryoAgeDays): array
    {
        return [$transferDate->copy()->startOfDay(), 14 + $embryoAgeDays];
    }

    /** Gestational age in days on a date (today by default); never negative. */
    public static function gaDaysOn(Carbon $anchor, int $anchorGaDays, ?Carbon $on = null): int
    {
        $on = ($on ?? Carbon::today())->copy()->startOfDay();
        // Signed, integer day delta — robust across Carbon 2/3 diff defaults.
        $elapsed = (int) $anchor->copy()->startOfDay()->diffInDays($on, false);

        return max(0, $anchorGaDays + $elapsed);
    }

    /** The calendar date on which the pregnancy reaches a given age. */
    public static function dateForGa(Carbon $anchor, int $anchorGaDays, int $gaDays): Carbon
    {
        return $anchor->copy()->startOfDay()->addDays($gaDays - $anchorGaDays);
    }

    public static function edd(Carbon $anchor, int $anchorGaDays): Carbon
    {
        return self::dateForGa($anchor, $anchorGaDays, self::TERM_DAYS);
    }

    public static function monthForDays(int $gaDays): int
    {
        return max(1, min(10, intdiv($gaDays, self::MONTH_DAYS) + 1));
    }

    public static function trimesterForDays(int $gaDays): int
    {
        $weeks = intdiv($gaDays, 7);

        return $weeks < 14 ? 1 : ($weeks < 28 ? 2 : 3);
    }

    /**
     * Everything a screen needs about a pregnancy on a given day.
     *
     * @return array<string, mixed>
     */
    public static function summary(Carbon $anchor, int $anchorGaDays, ?Carbon $today = null): array
    {
        $today = ($today ?? Carbon::today())->copy()->startOfDay();
        $ga = self::gaDaysOn($anchor, $anchorGaDays, $today);
        $edd = self::edd($anchor, $anchorGaDays);
        $at = fn (int $weeks) => self::dateForGa($anchor, $anchorGaDays, $weeks * 7)->toDateString();

        return [
            'ga_days' => $ga,
            'ga_weeks' => intdiv($ga, 7),
            'ga_extra_days' => $ga % 7,
            'month' => self::monthForDays($ga),
            'trimester' => self::trimesterForDays($ga),
            'edd' => $edd->toDateString(),
            'days_to_edd' => (int) $today->diffInDays($edd, false),
            'progress' => (int) min(100, round($ga / self::TERM_DAYS * 100)),
            'lmp_equivalent' => self::dateForGa($anchor, $anchorGaDays, 0)->toDateString(),
            'conception_date' => self::dateForGa($anchor, $anchorGaDays, 14)->toDateString(),
            // Standard antenatal windows, as calendar dates for this pregnancy.
            'milestones' => [
                'nt_scan' => ['from' => $at(11), 'to' => self::dateForGa($anchor, $anchorGaDays, 13 * 7 + 6)->toDateString()],
                'anomaly_scan' => ['from' => $at(18), 'to' => $at(22)],
                'glucose_test' => ['from' => $at(24), 'to' => $at(28)],
                'third_trimester' => ['from' => $at(28), 'to' => null],
                'full_term' => ['from' => $at(37), 'to' => null],
            ],
        ];
    }
}
