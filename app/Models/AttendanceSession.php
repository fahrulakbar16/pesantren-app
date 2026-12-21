<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Satu kali pertemuan ngaji (absen) untuk sebuah pengajian.
 *
 * @property int $id
 * @property int $study_circle_id
 * @property Carbon $date
 * @property int|null $from_page
 * @property int|null $to_page
 * @property int|null $recorded_by
 * @property-read StudyCircle $circle
 */
#[Fillable(['study_circle_id', 'date', 'from_page', 'to_page', 'recorded_by'])]
class AttendanceSession extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['date' => 'date'];
    }

    /**
     * @return BelongsTo<StudyCircle, $this>
     */
    public function circle(): BelongsTo
    {
        return $this->belongsTo(StudyCircle::class, 'study_circle_id');
    }

    /**
     * @return HasMany<AttendanceRecord, $this>
     */
    public function records(): HasMany
    {
        return $this->hasMany(AttendanceRecord::class);
    }
}
