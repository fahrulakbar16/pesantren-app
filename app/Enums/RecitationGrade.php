<?php

namespace App\Enums;

enum RecitationGrade: string
{
    case Fluent = 'lancar';
    case NotFluent = 'kurang_lancar';
    case Repeat = 'ulang';

    public function label(): string
    {
        return match ($this) {
            self::Fluent => 'Lancar',
            self::NotFluent => 'Kurang lancar',
            self::Repeat => 'Ulang',
        };
    }

    /**
     * Catatan tajwid yang bisa ditandai saat setoran.
     *
     * @return list<string>
     */
    public static function tajwidNotes(): array
    {
        return ['Makhraj', 'Mad', 'Ghunnah', 'Waqaf', 'Kelancaran'];
    }
}
