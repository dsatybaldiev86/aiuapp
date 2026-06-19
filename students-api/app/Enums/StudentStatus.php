<?php

namespace App\Enums;

enum StudentStatus: string
{
    case Active = 'active';
    case Inactive = 'inactive';
    case Graduated = 'graduated';
    case Suspended = 'suspended';

    public static function values(): array
    {
        return array_map(fn (self $s) => $s->value, self::cases());
    }
}
