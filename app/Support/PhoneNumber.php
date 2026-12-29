<?php

namespace App\Support;

/**
 * Egyptian mobile numbers in one canonical form: 01XXXXXXXXX (11 digits).
 *
 * People type the same number many ways — "+20 100 123 4567", "0020100…",
 * "100…", "010-0123-4567" — and clinics stored them as typed. Phone sign-in
 * normalises what is typed and matches stored numbers on their digits, so one
 * person never ends up with two accounts.
 */
class PhoneNumber
{
    /** The canonical 01XXXXXXXXX form, or null if it is not an Egyptian mobile. */
    public static function normalize(?string $raw): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $raw);

        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        }
        if (str_starts_with($digits, '20') && strlen($digits) === 12) {
            $digits = '0'.substr($digits, 2);
        }
        if (strlen($digits) === 10 && $digits[0] === '1') {
            $digits = '0'.$digits;
        }

        return preg_match('/^01[0125]\d{8}$/', $digits) ? $digits : null;
    }

    /**
     * The digit strings a stored number for this phone may reduce to
     * (01XXXXXXXXX or 201XXXXXXXXX), for matching existing records.
     *
     * @return array<int, string>
     */
    public static function digitVariants(string $normalized): array
    {
        return [$normalized, '20'.substr($normalized, 1), '0020'.substr($normalized, 1)];
    }
}
