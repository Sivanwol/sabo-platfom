<?php

namespace App\Integrations\Twilio;

use App\Contracts\Messaging\SmsOtpProvider;
use Twilio\Rest\Client;

class TwilioVerifySmsOtpProvider implements SmsOtpProvider
{
    public function __construct(
        protected Client $client,
    ) {}

    public function send(string $phoneNumber, string $locale = 'he'): void
    {
        $this->client->verify->v2->services((string) config('services.twilio.verify_service_sid'))
            ->verifications
            ->create($phoneNumber, 'sms', ['locale' => $locale]);
    }

    public function verify(string $phoneNumber, string $code): bool
    {
        $verification = $this->client->verify->v2->services((string) config('services.twilio.verify_service_sid'))
            ->verificationChecks
            ->create([
                'to' => $phoneNumber,
                'code' => $code,
            ]);

        return $verification->status === 'approved';
    }
}
