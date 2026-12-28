<?php

namespace App\Services;

use App\Contracts\SmsSender;
use App\Models\PhoneLoginCode;
use App\Support\SiteBrand;
use Illuminate\Support\Facades\Hash;

/**
 * One-time codes for signing in with a phone number (web and app).
 *
 *   send()   — issues a fresh code (any older one stops working), throttled to
 *              one per resend_seconds and max_per_hour per phone;
 *   verify() — checks a code: unexpired, unused, at most max_attempts wrong
 *              guesses; a correct code is consumed so it works once.
 *
 * Only a hash of the code is stored. Phones are expected already normalised
 * (App\Support\PhoneNumber).
 */
class PhoneOtp
{
    public function __construct(private SmsSender $sms)
    {
    }

    /**
     * @return array{sent: bool, retry_after?: int, dev_code?: string}
     */
    public function send(string $phone, ?string $ip = null): array
    {
        $latest = PhoneLoginCode::where('phone', $phone)->latest('id')->first();
        $resend = (int) config('otp.resend_seconds', 60);
        if ($latest && $latest->created_at->gt(now()->subSeconds($resend))) {
            return ['sent' => false, 'retry_after' => max(1, $resend - (int) $latest->created_at->diffInSeconds(now()))];
        }

        $lastHour = PhoneLoginCode::where('phone', $phone)->where('created_at', '>', now()->subHour())->count();
        if ($lastHour >= (int) config('otp.max_per_hour', 5)) {
            return ['sent' => false, 'retry_after' => 3600];
        }

        $length = (int) config('otp.length', 6);
        $code = str_pad((string) random_int(0, 10 ** $length - 1), $length, '0', STR_PAD_LEFT);

        // A new code replaces any earlier one still open.
        PhoneLoginCode::where('phone', $phone)->whereNull('consumed_at')->update(['consumed_at' => now()]);
        PhoneLoginCode::create([
            'phone' => $phone,
            'code_hash' => Hash::make($code),
            'expires_at' => now()->addMinutes((int) config('otp.ttl_minutes', 10)),
            'ip' => $ip,
        ]);

        $brand = SiteBrand::name('ar');
        $this->sms->send($phone, "رمز الدخول إلى {$brand}: {$code}\nYour {$brand} sign-in code: {$code}");

        return ['sent' => true] + ($this->exposesCode() ? ['dev_code' => $code] : []);
    }

    public function verify(string $phone, string $code): bool
    {
        $record = PhoneLoginCode::where('phone', $phone)
            ->whereNull('consumed_at')
            ->where('expires_at', '>', now())
            ->latest('id')
            ->first();

        if (! $record || $record->attempts >= (int) config('otp.max_attempts', 5)) {
            return false;
        }

        $record->increment('attempts');

        if (! Hash::check($code, $record->code_hash)) {
            return false;
        }

        $record->forceFill(['consumed_at' => now()])->save();

        return true;
    }

    /** Show the code on screen? Never in production, whatever the config says. */
    public function exposesCode(): bool
    {
        if (app()->environment('production')) {
            return false;
        }

        return (bool) (config('otp.expose_code') ?? app()->environment('local', 'testing'));
    }
}
