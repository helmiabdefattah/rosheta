<?php

namespace App\Contracts;

/**
 * Sends a text message to a phone (01XXXXXXXXX). Bound in AppServiceProvider
 * according to config('otp.driver').
 */
interface SmsSender
{
    public function send(string $phone, string $message): void;
}
