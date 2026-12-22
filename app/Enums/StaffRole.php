<?php

namespace App\Enums;

enum StaffRole: string
{
    case Teacher = 'ustadz';
    case Employee = 'pegawai';

    public function label(): string
    {
        return match ($this) {
            self::Teacher => 'Ustadz/Ustadzah',
            self::Employee => 'Pegawai',
        };
    }
}
