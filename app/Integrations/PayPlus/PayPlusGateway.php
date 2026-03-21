<?php

namespace App\Integrations\PayPlus;

use App\Contracts\Billing\PaymentGateway;
use Illuminate\Support\Facades\Http;

class PayPlusGateway implements PaymentGateway
{
    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function createTransaction(array $payload): array
    {
        $response = Http::baseUrl((string) config('services.payplus.base_url'))
            ->withToken((string) config('services.payplus.api_key'))
            ->post('/transactions', $payload);

        return $response->json();
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function handleCallback(array $payload): array
    {
        return [
            'status' => 'received',
            'payload' => $payload,
        ];
    }
}
