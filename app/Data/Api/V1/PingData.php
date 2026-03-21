<?php

namespace App\Data\Api\V1;

use Spatie\LaravelData\Data;

class PingData extends Data
{
    public function __construct(
        public ?string $echo = null,
    ) {}
}
