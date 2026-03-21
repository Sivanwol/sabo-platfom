<?php

namespace App\Contracts\Messaging;

interface TransactionalMailProvider
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function send(string $to, string $template, array $data = []): void;
}
