<?php

namespace App\Notifications;

use App\Enums\TopupStatus;
use App\Models\PocketMoneyTopup;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * Kabar ke wali bahwa top up uang saku sudah diterima atau ditolak.
 */
class TopupReviewed extends Notification
{
    use Queueable;

    public function __construct(private readonly PocketMoneyTopup $topup) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array{title: string, body: string, tone: string, url: string, kind: string}
     */
    public function toArray(object $notifiable): array
    {
        $topup = $this->topup;
        $student = $topup->student;
        $amount = self::rupiah($topup->amount);

        if ($topup->status === TopupStatus::Approved) {
            return [
                'kind' => 'topup',
                'tone' => 'success',
                'title' => "Top up {$amount} untuk {$student->name} diterima",
                'body' => 'Saldo uang saku sekarang '.self::rupiah($student->fresh()->pocket_balance ?? $student->pocket_balance).'.',
                'url' => route('wali.finance', absolute: false),
            ];
        }

        return [
            'kind' => 'topup',
            'tone' => 'danger',
            'title' => "Top up {$amount} untuk {$student->name} ditolak",
            'body' => 'Alasan: '.($topup->rejection_reason ?? '-').'. Silakan hubungi admin pondok atau ajukan ulang.',
            'url' => route('wali.finance', absolute: false),
        ];
    }

    private static function rupiah(int $value): string
    {
        return 'Rp '.number_format($value, 0, ',', '.');
    }
}
