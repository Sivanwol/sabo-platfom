<?php

namespace App\Enums;

enum MessagingRetentionWindow: int
{
    case Forty = 40;
    case Sixty = 60;
    case Ninety = 90;
    case OneHundredTwenty = 120;

    /**
     * @return list<int>
     */
    public static function values(): array
    {
        return array_map(
            static fn (self $window): int => $window->value,
            self::cases(),
        );
    }

    public static function default(): self
    {
        return self::Sixty;
    }
}
