<?php

namespace App\Enums;

enum TablePaginationOption: int
{
    case Twenty = 20;
    case Fifty = 50;
    case SeventyFive = 75;
    case OneHundred = 100;

    /**
     * @return list<int>
     */
    public static function values(): array
    {
        return array_map(
            static fn (self $option): int => $option->value,
            self::cases(),
        );
    }

    public static function defaultValue(): int
    {
        return self::Twenty->value;
    }
}
