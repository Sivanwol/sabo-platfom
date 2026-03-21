<?php

namespace App\Enums;

use Carbon\CarbonImmutable;

enum FreezeDuration: string
{
    case OneMonth = 'one_month';
    case HalfYear = 'half_year';
    case OneYear = 'one_year';
    case Permanent = 'permanent';

    public function resolveUntil(): ?CarbonImmutable
    {
        $now = CarbonImmutable::now();

        return match ($this) {
            self::OneMonth => $now->addMonth(),
            self::HalfYear => $now->addMonths(6),
            self::OneYear => $now->addYear(),
            self::Permanent => null,
        };
    }
}
