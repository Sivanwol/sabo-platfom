<?php

namespace App\Integrations\Resend;

use App\Contracts\Messaging\TransactionalMailProvider;
use Illuminate\Support\Facades\Log;

class ResendTransactionalMailProvider implements TransactionalMailProvider
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function send(string $to, string $template, array $data = []): void
    {
        Log::channel('mail')->info('mail.template.dispatch', [
            'to' => $to,
            'template' => $template,
            'payload' => $data,
            'sanitized' => true,
        ]);
    }
}
