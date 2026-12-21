<?php

namespace App\Support;

use BackedEnum;

class EnumOptions
{
    /**
     * Ubah enum menjadi daftar pilihan untuk dropdown di frontend.
     *
     * @param  class-string<BackedEnum>  $enum
     * @return list<array{value: string, label: string}>
     */
    public static function for(string $enum, string $labelMethod = 'label'): array
    {
        return array_map(
            fn (BackedEnum $case) => ['value' => (string) $case->value, 'label' => $case->{$labelMethod}()],
            $enum::cases(),
        );
    }
}
