<?php

namespace App\Support;

/**
 * Standard fetal biometry formulas, used to pre-fill what the doctor did not
 * type on an ultrasound entry. All inputs are in millimetres (as scan reports
 * give them); results are estimates and are labelled as such on screen.
 *
 *   - Estimated fetal weight: Hadlock 1985 (HC, AC, FL).
 *   - Gestational age from CRL (first trimester): Robinson.
 *   - Gestational age from BPD / HC / AC / FL: Hadlock 1984 single-parameter
 *     regressions, averaged over whichever were measured.
 *
 * The same formulas run in the browser for the live preview (pregnancy partial),
 * so keep the two in step.
 */
class FetalBiometry
{
    public static function estimatedFetalWeight(?float $hcMm, ?float $acMm, ?float $flMm): ?int
    {
        if (! $hcMm || ! $acMm || ! $flMm) {
            return null;
        }

        [$hc, $ac, $fl] = [$hcMm / 10, $acMm / 10, $flMm / 10];
        $log10 = 1.326 - 0.00326 * $ac * $fl + 0.0107 * $hc + 0.0438 * $ac + 0.158 * $fl;

        return (int) round(10 ** $log10);
    }

    /** Gestational age in days from the crown-rump length (valid ~5–90 mm). */
    public static function gaFromCrl(?float $crlMm): ?int
    {
        if (! $crlMm || $crlMm < 5 || $crlMm > 90) {
            return null;
        }

        return (int) round(8.052 * sqrt($crlMm) + 23.73);
    }

    /** Gestational age in days, averaged over the biometry that was measured. */
    public static function gaFromBiometry(?float $bpdMm, ?float $hcMm, ?float $acMm, ?float $flMm): ?int
    {
        $weeks = [];

        if ($bpdMm) {
            $x = $bpdMm / 10;
            $weeks[] = 9.54 + 1.482 * $x + 0.1676 * $x * $x;
        }
        if ($hcMm) {
            $x = $hcMm / 10;
            $weeks[] = 8.8 + 0.55 * $x + 0.00028 * $x ** 3;
        }
        if ($acMm) {
            $x = $acMm / 10;
            $weeks[] = 8.14 + 0.753 * $x + 0.0036 * $x * $x;
        }
        if ($flMm) {
            $x = $flMm / 10;
            $weeks[] = 10.35 + 2.46 * $x + 0.17 * $x * $x;
        }

        if ($weeks === []) {
            return null;
        }

        return (int) round(array_sum($weeks) / count($weeks) * 7);
    }

    /** CRL when there is one (most accurate early on), else the biometry average. */
    public static function estimateGa(?float $crlMm, ?float $bpdMm, ?float $hcMm, ?float $acMm, ?float $flMm): ?int
    {
        return self::gaFromCrl($crlMm) ?? self::gaFromBiometry($bpdMm, $hcMm, $acMm, $flMm);
    }
}
