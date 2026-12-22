<?php

namespace App\Actions;

use App\Enums\PocketTransactionType;
use App\Enums\TopupStatus;
use App\Models\PocketMoneyTopup;
use App\Models\PocketMoneyTransaction;
use App\Models\Student;
use App\Models\User;
use App\Notifications\TopupReviewed;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Semua perubahan saldo uang saku lewat sini: baris santri dikunci,
 * saldo dihitung ulang, dan setiap perubahan dicatat di buku kas.
 */
class PocketMoneyLedger
{
    public function deposit(Student $student, int $amount, string $description, ?User $by, ?PocketMoneyTopup $topup = null): PocketMoneyTransaction
    {
        return $this->post($student, PocketTransactionType::Deposit, $amount, $description, $by, $topup);
    }

    public function withdraw(Student $student, int $amount, string $description, ?User $by): PocketMoneyTransaction
    {
        return $this->post($student, PocketTransactionType::Withdrawal, $amount, $description, $by);
    }

    /**
     * Terima pengajuan top up: saldo santri bertambah.
     */
    public function approve(PocketMoneyTopup $topup, User $by): void
    {
        DB::transaction(function () use ($topup, $by) {
            $fresh = PocketMoneyTopup::query()->lockForUpdate()->findOrFail($topup->id);
            $this->ensurePending($fresh);

            $fresh->forceFill([
                'status' => TopupStatus::Approved,
                'reviewed_by' => $by->id,
                'reviewed_at' => now(),
            ])->save();

            $this->deposit(
                $fresh->student,
                $fresh->amount,
                'Top up dari wali (transfer a.n. '.$fresh->sender_name.')',
                $by,
                $fresh,
            );

            $this->notifyGuardian($fresh);
        });
    }

    public function reject(PocketMoneyTopup $topup, User $by, string $reason): void
    {
        DB::transaction(function () use ($topup, $by, $reason) {
            $fresh = PocketMoneyTopup::query()->lockForUpdate()->findOrFail($topup->id);
            $this->ensurePending($fresh);

            $fresh->forceFill([
                'status' => TopupStatus::Rejected,
                'reviewed_by' => $by->id,
                'reviewed_at' => now(),
                'rejection_reason' => $reason,
            ])->save();

            $this->notifyGuardian($fresh);
        });
    }

    /**
     * Kabar ke akun wali (pengaju, atau akun wali santri tsb) setelah
     * transaksi tersimpan.
     */
    private function notifyGuardian(PocketMoneyTopup $topup): void
    {
        $recipient = $topup->submitter ?? $topup->student->guardian?->user;

        if ($recipient) {
            DB::afterCommit(fn () => $recipient->notify(new TopupReviewed($topup)));
        }
    }

    private function post(Student $student, PocketTransactionType $type, int $amount, string $description, ?User $by, ?PocketMoneyTopup $topup = null): PocketMoneyTransaction
    {
        return DB::transaction(function () use ($student, $type, $amount, $description, $by, $topup) {
            /** @var Student $locked */
            $locked = Student::query()->lockForUpdate()->findOrFail($student->id);

            $balance = $type === PocketTransactionType::Deposit
                ? $locked->pocket_balance + $amount
                : $locked->pocket_balance - $amount;

            if ($balance < 0) {
                throw ValidationException::withMessages([
                    'amount' => 'Saldo tidak cukup. Saldo saat ini Rp '.number_format($locked->pocket_balance, 0, ',', '.').'.',
                ]);
            }

            $locked->forceFill(['pocket_balance' => $balance])->save();
            $student->pocket_balance = $balance;

            return PocketMoneyTransaction::create([
                'student_id' => $locked->id,
                'type' => $type,
                'amount' => $amount,
                'balance_after' => $balance,
                'description' => $description,
                'topup_id' => $topup?->id,
                'recorded_by' => $by?->id,
            ]);
        });
    }

    private function ensurePending(PocketMoneyTopup $topup): void
    {
        if ($topup->status !== TopupStatus::Pending) {
            throw ValidationException::withMessages([
                'topup' => 'Pengajuan ini sudah '.strtolower($topup->status->label()).'.',
            ]);
        }
    }
}
