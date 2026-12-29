<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\PhoneAccount;
use App\Services\PhoneOtp;
use App\Support\PhoneNumber;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Phone sign-in / sign-up for the patient app (no password):
 *
 *   POST /api/auth/phone/send-code  {phone}
 *   POST /api/auth/phone/verify     {phone, code, name?, fcm_token?, platform?}
 *
 * verify returns a Sanctum token like /api/login does, creating the account
 * first when the number is new (account_created: true).
 */
class PhoneAuthController extends Controller
{
    public function sendCode(Request $request, PhoneOtp $otp, PhoneAccount $accounts): JsonResponse
    {
        $request->validate(['phone' => 'required|string|max:30']);

        $phone = PhoneNumber::normalize($request->input('phone'));
        if (! $phone) {
            return response()->json([
                'message' => 'Enter a valid Egyptian mobile number (e.g. 01012345678).',
                'errors' => ['phone' => ['invalid']],
            ], 422);
        }

        $result = $otp->send($phone, $request->ip());
        if (! $result['sent']) {
            return response()->json([
                'message' => 'Please wait before asking for a new code.',
                'retry_after' => $result['retry_after'],
            ], 429);
        }

        return response()->json(array_filter([
            'message' => 'Code sent.',
            'phone' => $phone,
            'is_new_account' => $accounts->find($phone) === null,
            'expires_in' => (int) config('otp.ttl_minutes', 10) * 60,
            'dev_code' => $result['dev_code'] ?? null, // testing only; never in production
        ], fn ($v) => $v !== null));
    }

    public function verify(Request $request, PhoneOtp $otp, PhoneAccount $accounts): JsonResponse
    {
        $request->validate([
            'phone' => 'required|string|max:30',
            'code' => 'required|digits:'.config('otp.length', 6),
            'name' => 'nullable|string|max:255',
            'fcm_token' => 'nullable|string',
            'platform' => 'nullable|string|in:web,android,ios',
        ]);

        $phone = PhoneNumber::normalize($request->input('phone'));
        if (! $phone || ! $otp->verify($phone, $request->input('code'))) {
            return response()->json(['message' => 'That code is wrong or has expired.'], 422);
        }

        [$client, $created] = $accounts->findOrCreate($phone, $request->input('name'));

        if ($request->filled('fcm_token') && $request->filled('platform')) {
            $request->platform === 'web'
                ? $client->fcm_token_web = $request->input('fcm_token')
                : $client->fcm_token_mobile = $request->input('fcm_token');
            $client->save();
        }

        return response()->json([
            'message' => $created ? 'Account created.' : 'Login successful',
            'account_type' => 'client',
            'account_created' => $created,
            'client' => [
                'id' => $client->id,
                'name' => $client->name,
                'phone_number' => $client->phone_number,
                'email' => $client->email,
            ],
            'access_token' => $client->createToken('auth_token')->plainTextToken,
            'token_type' => 'Bearer',
        ]);
    }
}
