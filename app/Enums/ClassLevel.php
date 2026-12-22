<?php

namespace App\Enums;

enum ClassLevel: string
{
    case Ula = 'ula';
    case Wustho = 'wustho';
    case Ulya = 'ulya';

    public function label(): string
    {
        return match ($this) {
            self::Ula => 'Ula',
            self::Wustho => 'Wustho',
            self::Ulya => 'Ulya',
        };
    }
}
