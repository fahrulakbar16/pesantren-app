<?php

namespace App\Models;

use App\Enums\PocketTransactionType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Satu baris buku kas uang saku (masuk atau keluar).
 *
 * @property int $id
 * @property int $student_id
 * @property PocketTransactionType $type
 * @property int $amount
 * @property int $balance_after
 * @property string|null $description
 * @property int|null $topup_id
 * @property int|null $recorded_by
 * @property Carbon $created_at
 * @property-read Student $student
 * @property-read User|null $recorder
 */
#[Fillable(['student_id', 'type', 'amount', 'balance_after', 'description', 'topup_id', 'recorded_by'])]
class PocketMoneyTransaction extends Model
{
    protected function casts(): array
    {
        return [
            'type' => PocketTransactionType::class,
            'amount' => 'integer',
            'balance_after' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    /**
     * Data untuk tabel riwayat.
     *
     * @return array<string, mixed>
     */
    public function toHistory(): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type->value,
            'typeLabel' => $this->type->label(),
            'amount' => $this->amount,
            'balanceAfter' => $this->balance_after,
            'description' => $this->description,
            'recordedBy' => $this->recorder?->name,
            'at' => $this->created_at->toIso8601String(),
        ];
    }
}
