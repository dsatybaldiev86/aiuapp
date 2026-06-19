<?php

namespace App\Enums;

enum GradingType: string
{
    case Regular = 'regular';
    case PassFail = 'pass_fail';
    case Audit = 'audit';

    public static function values(): array
    {
        return array_map(fn (self $g) => $g->value, self::cases());
    }

    public function label(): string
    {
        return match ($this) {
            self::Regular => 'Regular Course',
            self::PassFail => 'Pass / Fail',
            self::Audit => 'Audit',
        };
    }
}
