<?php

namespace App\Enums;

enum StudentStatus: string
{
    case Active = 'aktif';
    case Leave = 'cuti';
    case Withdrawn = 'boyong';
    case Alumni = 'alumni';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Aktif',
            self::Leave => 'Cuti',
            self::Withdrawn => 'Boyong',
            self::Alumni => 'Alumni',
        };
    }
}
