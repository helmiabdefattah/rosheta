<?php

/*
 * Sign in / sign up with a phone number and a one-time code (no password).
 * See App\Services\PhoneOtp.
 */
return [

    // How codes reach the phone. "log" writes them to the application log —
    // there is no SMS provider wired in yet; bind a real App\Contracts\SmsSender
    // (AppServiceProvider) once one is chosen.
    'driver' => env('OTP_DRIVER', 'log'),

    'length' => 6,
    'ttl_minutes' => 10,

    // Wrong guesses allowed per code before it is burnt.
    'max_attempts' => 5,

    // A new code for the same phone at most this often, and this many per hour.
    'resend_seconds' => 60,
    'max_per_hour' => 5,

    // Show the code on screen / in the API response, for testing without SMS.
    // Always off in production whatever this says (PhoneOtp enforces it);
    // on by default only in the local and testing environments.
    'expose_code' => env('OTP_EXPOSE_CODE'),
];
