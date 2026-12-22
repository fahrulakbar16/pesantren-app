<?php

namespace Database\Seeders;

use App\Actions\PocketMoneyLedger;
use App\Enums\UserRole;
use App\Models\PocketMoneyTopup;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Contoh uang saku: saldo awal, beberapa pengambilan, dan top up dari
 * wali demo yang menunggu konfirmasi.
 */
class UangSakuSeeder extends Seeder
{
    public function run(PocketMoneyLedger $ledger): void
    {
        $admin = User::query()->whereIn('role', [UserRole::Superadmin, UserRole::Admin])->first();

        Student::query()->orderBy('id')->limit(20)->get()->each(function (Student $student, int $i) use ($ledger, $admin) {
            $ledger->deposit($student, 200_000 + ($i % 4) * 50_000, 'Setoran tunai di kantor pondok', $admin);
            $ledger->withdraw($student, 20_000, 'Jajan', $admin);

            if ($i % 3 === 0) {
                $ledger->withdraw($student, 35_000, 'Beli kitab', $admin);
            }
        });

        // Top up menunggu konfirmasi dari akun wali demo.
        $wali = User::query()->where('username', 'wali')->first();
        $child = $wali?->guardian?->students()->first();

        if ($wali && $child) {
            foreach ([[100_000, 1], [250_000, 0]] as [$amount, $daysAgo]) {
                PocketMoneyTopup::create([
                    'student_id' => $child->id,
                    'submitted_by' => $wali->id,
                    'amount' => $amount,
                    'transfer_date' => today()->subDays($daysAgo),
                    'sender_name' => $wali->guardian->name,
                    'note' => 'Uang saku bulan ini',
                ]);
            }
        }
    }
}
