<?php

namespace App\Enums;

enum UserRole: string
{
    case Superadmin = 'superadmin';
    case Admin = 'admin';
    case Ustadz = 'ustadz';
    case Guardian = 'wali';

    public function label(): string
    {
        return match ($this) {
            self::Superadmin => 'Superadmin',
            self::Admin => 'Admin',
            self::Ustadz => 'Ustadz',
            self::Guardian => 'Wali santri',
        };
    }

    public function isAdmin(): bool
    {
        return $this === self::Superadmin || $this === self::Admin;
    }
}
