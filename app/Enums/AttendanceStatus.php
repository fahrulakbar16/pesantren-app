<?php

namespace App\Enums;

enum AttendanceStatus: string
{
    case Present = 'H';
    case Excused = 'I';
    case Absent = 'A';

    public function label(): string
    {
        return match ($this) {
            self::Present => 'Hadir',
            self::Excused => 'Izin',
            self::Absent => 'Alpa',
        };
    }
}
