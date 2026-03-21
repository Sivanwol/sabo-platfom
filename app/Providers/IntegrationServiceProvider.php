<?php

namespace App\Providers;

use App\Contracts\Analytics\AnalyticsProvider;
use App\Contracts\Billing\PaymentGateway;
use App\Contracts\Messaging\SmsOtpProvider;
use App\Contracts\Messaging\TransactionalMailProvider;
use App\Contracts\Storage\AssetStorage;
use App\Integrations\PayPlus\PayPlusGateway;
use App\Integrations\Posthog\PosthogAnalyticsProvider;
use App\Integrations\Resend\ResendTransactionalMailProvider;
use App\Integrations\S3\S3AssetStorage;
use App\Integrations\Twilio\TwilioVerifySmsOtpProvider;
use Illuminate\Support\ServiceProvider;
use Twilio\Rest\Client;

class IntegrationServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(TransactionalMailProvider::class, ResendTransactionalMailProvider::class);
        $this->app->singleton(PaymentGateway::class, PayPlusGateway::class);
        $this->app->singleton(AnalyticsProvider::class, PosthogAnalyticsProvider::class);
        $this->app->singleton(AssetStorage::class, S3AssetStorage::class);
        $this->app->singleton(Client::class, function (): Client {
            return new Client(
                (string) config('services.twilio.sid'),
                (string) config('services.twilio.token'),
            );
        });
        $this->app->singleton(SmsOtpProvider::class, TwilioVerifySmsOtpProvider::class);
    }
}
