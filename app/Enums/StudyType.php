<?php

namespace App\Enums;

enum StudyType: string
{
    case Kitab = 'kitab';
    case Quran = 'quran';

    public function label(): string
    {
        return match ($this) {
            self::Kitab => 'Pengajian kitab',
            self::Quran => "Setoran Al-Qur'an",
        };
    }
}
