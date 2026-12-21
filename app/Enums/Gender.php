<?php

namespace App\Enums;

enum Gender: string
{
    case Male = 'L';
    case Female = 'P';

    public function label(): string
    {
        return match ($this) {
            self::Male => 'Laki-laki',
            self::Female => 'Perempuan',
        };
    }

    /**
     * Sebutan untuk santri dan asrama: putra / putri.
     */
    public function studentLabel(): string
    {
        return match ($this) {
            self::Male => 'Putra',
            self::Female => 'Putri',
        };
    }
}
