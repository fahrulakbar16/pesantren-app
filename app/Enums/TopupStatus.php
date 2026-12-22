<?php

namespace App\Enums;

enum TopupStatus: string
{
    case Pending = 'menunggu';
    case Approved = 'diterima';
    case Rejected = 'ditolak';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu konfirmasi',
            self::Approved => 'Diterima',
            self::Rejected => 'Ditolak',
        };
    }
}
