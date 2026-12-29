<?php

namespace App\Services\Sms;

use App\Contracts\SmsSender;
use Illuminate\Support\Facades\Log;

/**
 * Stand-in until an SMS provider is chosen: the message goes to the
 * application log (storage/logs) instead of the phone.
 */
class LogSmsSender implements SmsSender
{
    public function send(string $phone, string $message): void
    {
        Log::info('SMS (log driver — not actually sent)', ['to' => $phone, 'message' => $message]);
    }
}
