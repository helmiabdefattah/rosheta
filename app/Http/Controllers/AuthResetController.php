<?php

namespace App\Http\Controllers;

use App\Mail\ResetPasswordCodeMail;
use App\Models\Client;
use App\Models\PasswordResetCode;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Password reset for patients (API): request a 6-digit code (emailed), check
 * it, then set a new password WITH that code. Patients without an email can
 * sign in with a code sent to their phone instead (Api\PhoneAuthController).
 */
class AuthResetController extends Controller
{
    public function sendCode(Request $request)
    {
        $request->validate([
            'phone_number' => 'required|exists:clients,phone_number',
        ]);

        $client = Client::where('phone_number', $request->phone_number)->first();

        if (! filled($client->email)) {
            return response()->json([
                'message' => 'No email on this account. Sign in with a code sent to your phone instead.',
                'use_phone_login' => true,
            ], 422);
        }

        $code = random_int(100000, 999999);

        PasswordResetCode::where('phone', $request->phone_number)->delete();
        PasswordResetCode::create([
            'phone' => $request->phone_number,
            'code' => $code,
            'expires_at' => Carbon::now()->addMinutes(10),
        ]);

        Mail::to($client->email)->send(new ResetPasswordCodeMail($code));

        return response()->json(['message' => 'Reset code sent to your email.']);
    }

    public function checkCode(Request $request)
    {
        $request->validate([
            'phone_number' => 'required',
            'code' => 'required|digits:6',
        ]);

        if (! $this->validCode($request->phone_number, $request->code)) {
            return response()->json(['message' => 'Invalid or expired code.'], 422);
        }

        return response()->json(['message' => 'Code verified. You can reset your password now.']);
    }

    /** Set the new password — only with a valid, unexpired code for that phone. */
    public function resetPassword(Request $request)
    {
        $request->validate([
            'phone_number' => 'required',
            'code' => 'required|digits:6',
            'password' => 'required|min:6|confirmed',
        ]);

        if (! $this->validCode($request->phone_number, $request->code)) {
            return response()->json(['message' => 'Invalid or expired code.'], 422);
        }

        $client = Client::where('phone_number', $request->phone_number)->first();
        if (! $client) {
            return response()->json(['message' => 'Invalid or expired code.'], 422);
        }

        // The model casts password as "hashed", so it is stored hashed.
        $client->update(['password' => $request->password]);

        PasswordResetCode::where('phone', $request->phone_number)->delete();

        return response()->json(['message' => 'Password reset successfully.']);
    }

    private function validCode(string $phone, string $code): bool
    {
        // Six digits are guessable: five wrong tries per phone, then wait.
        $key = 'password-code:'.$phone;
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return false;
        }
        $record = PasswordResetCode::where('phone', $phone)->where('code', $code)->first();
        $valid = $record && Carbon::now()->lessThanOrEqualTo($record->expires_at);
        if (! $valid) {
            RateLimiter::hit($key, 600);
        }

        return $valid;
    }
}
