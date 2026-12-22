<?php

namespace App\Models;

use App\Enums\TopupStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Pengajuan top up uang saku dari wali, menunggu konfirmasi admin.
 *
 * @property int $id
 * @property int $student_id
 * @property int|null $submitted_by
 * @property int $amount
 * @property Carbon $transfer_date
 * @property string $sender_name
 * @property string|null $proof_path
 * @property string|null $note
 * @property TopupStatus $status
 * @property int|null $reviewed_by
 * @property Carbon|null $reviewed_at
 * @property string|null $rejection_reason
 * @property Carbon $created_at
 * @property-read Student $student
 * @property-read User|null $submitter
 * @property-read User|null $reviewer
 */
#[Fillable(['student_id', 'submitted_by', 'amount', 'transfer_date', 'sender_name', 'proof_path', 'note'])]
class PocketMoneyTopup extends Model
{
    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'transfer_date' => 'date',
            'status' => TopupStatus::class,
            'reviewed_at' => 'datetime',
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
    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * @param  Builder<PocketMoneyTopup>  $query
     */
    public function scopePending(Builder $query): void
    {
        $query->where('status', TopupStatus::Pending);
    }
}
