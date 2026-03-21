<?php

namespace App\Contracts\Messaging;

interface SmsOtpProvider
{
    public function send(string $phoneNumber, string $locale = 'he'): void;

    public function verify(string $phoneNumber, string $code): bool;
}
