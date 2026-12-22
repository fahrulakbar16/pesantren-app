<?php

namespace App\Enums;

enum PocketTransactionType: string
{
    /** Uang masuk: top up wali yang dikonfirmasi, atau setoran tunai. */
    case Deposit = 'masuk';

    /** Uang keluar: diambil santri di kantor pondok. */
    case Withdrawal = 'keluar';

    public function label(): string
    {
        return match ($this) {
            self::Deposit => 'Uang masuk',
            self::Withdrawal => 'Pengambilan',
        };
    }
}
