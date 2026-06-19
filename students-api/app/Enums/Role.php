<?php

namespace App\Enums;

enum Role: string
{
    case SuperAdmin = 'super_admin';
    case Admin = 'admin';
    case Registrar = 'registrar';
    case Teacher = 'teacher';
    case Student = 'student';

    public static function values(): array
    {
        return array_map(fn (self $r) => $r->value, self::cases());
    }

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super Admin',
            self::Admin => 'Admin',
            self::Registrar => 'Registrar',
            self::Teacher => 'Teacher',
            self::Student => 'Student',
        };
    }
}
