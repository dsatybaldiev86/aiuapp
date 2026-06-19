<?php

namespace App\Enums;

enum Department: string
{
    case COM = 'COM';
    case MAT = 'MAT';
    case EEAIR = 'EEAIR';
    case IEMIT = 'IEMIT';

    public static function values(): array
    {
        return array_map(fn (self $d) => $d->value, self::cases());
    }
}
