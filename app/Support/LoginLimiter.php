<?php

namespace App\Support;

use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Wrong-password limit shared by the website and the app sign-in.
 *
 * shortcut: counted per address, so guesses at one account from many addresses
 * are not stopped; add a per-account cap or a captcha if that shows up in the logs.
 */
class LoginLimiter
{
    private const PER_ACCOUNT = 5;

    // High enough for a clinic or a mobile network sharing one address.
    private const PER_ADDRESS = 30;

    private const WAIT_SECONDS = 600;

    /** Counted before the password is checked, so parallel guesses cannot slip through. */
    public static function attempt(string $login, ?string $ip, string $field): void
    {
        foreach ([[self::accountKey($login, $ip), self::PER_ACCOUNT], [self::addressKey($ip), self::PER_ADDRESS]] as [$key, $max]) {
            if (RateLimiter::hit($key, self::WAIT_SECONDS) > $max) {
                $minutes = max(1, (int) ceil(RateLimiter::availableIn($key) / 60));

                throw ValidationException::withMessages([
                    $field => [app()->getLocale() === 'ar'
                        ? "محاولات كثيرة غير صحيحة. حاول مرة أخرى بعد {$minutes} دقيقة."
                        : "Too many wrong attempts. Try again in {$minutes} minute(s)."],
                ]);
            }
        }
    }

    /** The password was right: only wrong ones count. */
    public static function passed(string $login, ?string $ip): void
    {
        RateLimiter::clear(self::accountKey($login, $ip));
        RateLimiter::decrement(self::addressKey($ip), self::WAIT_SECONDS);
    }

    private static function accountKey(string $login, ?string $ip): string
    {
        // "010 123" and "010-123" are the same account.
        $digits = preg_replace('/\D/', '', $login);
        $name = ! str_contains($login, '@') && $digits !== '' ? $digits : Str::transliterate(Str::lower(trim($login)));

        return 'login:'.sha1($name).'|'.$ip;
    }

    private static function addressKey(?string $ip): string
    {
        return 'login-address:'.$ip;
    }
}
