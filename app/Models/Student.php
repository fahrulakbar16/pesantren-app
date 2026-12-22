<?php

namespace App\Models;

use App\Enums\Gender;
use App\Enums\StudentStatus;
use Database\Factories\StudentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * @property int $id
 * @property string $nis
 * @property string|null $nisn
 * @property string $name
 * @property Gender $gender
 * @property string|null $birth_place
 * @property Carbon|null $birth_date
 * @property string|null $address
 * @property string|null $photo_path
 * @property-read string|null $photo_url
 * @property int|null $guardian_id
 * @property int|null $classroom_id
 * @property int|null $room_id
 * @property Carbon|null $entry_date
 * @property StudentStatus $status
 * @property int $pocket_balance
 * @property-read Guardian|null $guardian
 * @property-read Classroom|null $classroom
 * @property-read Room|null $room
 */
#[Fillable([
    'nis', 'nisn', 'name', 'gender', 'birth_place', 'birth_date', 'address',
    'guardian_id', 'classroom_id', 'room_id', 'entry_date', 'status',
])]
class Student extends Model
{
    /** @use HasFactory<StudentFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'gender' => Gender::class,
            'status' => StudentStatus::class,
            'birth_date' => 'date',
            'entry_date' => 'date',
            'pocket_balance' => 'integer',
        ];
    }

    /**
     * URL foto santri, atau null jika belum ada foto.
     */
    public function getPhotoUrlAttribute(): ?string
    {
        return $this->photo_path ? Storage::disk('public')->url($this->photo_path) : null;
    }

    /**
     * @return BelongsTo<Guardian, $this>
     */
    public function guardian(): BelongsTo
    {
        return $this->belongsTo(Guardian::class);
    }

    /**
     * @return BelongsTo<Classroom, $this>
     */
    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
    }

    /**
     * @return BelongsTo<Room, $this>
     */
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    /**
     * @return HasMany<AttendanceRecord, $this>
     */
    public function attendanceRecords(): HasMany
    {
        return $this->hasMany(AttendanceRecord::class);
    }

    /**
     * @return HasMany<Recitation, $this>
     */
    public function recitations(): HasMany
    {
        return $this->hasMany(Recitation::class);
    }

    /**
     * @return HasMany<PocketMoneyTransaction, $this>
     */
    public function pocketTransactions(): HasMany
    {
        return $this->hasMany(PocketMoneyTransaction::class);
    }

    /**
     * @return HasMany<PocketMoneyTopup, $this>
     */
    public function pocketTopups(): HasMany
    {
        return $this->hasMany(PocketMoneyTopup::class);
    }

    /**
     * Cari berdasarkan nama santri, NIS, atau nama wali.
     *
     * @param  Builder<Student>  $query
     */
    public function scopeSearch(Builder $query, ?string $term): void
    {
        $term = trim((string) $term);

        if ($term === '') {
            return;
        }

        $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $term).'%';

        $query->where(function (Builder $q) use ($like) {
            $q->where('name', 'like', $like)
                ->orWhere('nis', 'like', $like)
                ->orWhereHas('guardian', fn (Builder $g) => $g->where('name', 'like', $like));
        });
    }
}
