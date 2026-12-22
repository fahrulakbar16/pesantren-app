<?php

namespace App\Models;

use App\Enums\Gender;
use App\Enums\StudentStatus;
use App\Enums\StudyType;
use Database\Factories\StudyCircleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Pengajian: kelompok ngaji kitab atau setoran Al-Qur'an.
 * Pesertanya santri aktif di kelas (dan jenis kelamin) yang ditentukan;
 * jika kelas kosong, pesertanya semua santri aktif.
 *
 * @property int $id
 * @property string $name
 * @property StudyType $type
 * @property string|null $method
 * @property string|null $schedule
 * @property int|null $staff_id
 * @property int|null $classroom_id
 * @property Gender|null $gender
 * @property bool $is_active
 * @property-read Staff|null $teacher
 * @property-read Classroom|null $classroom
 */
#[Fillable(['name', 'type', 'method', 'schedule', 'staff_id', 'classroom_id', 'gender', 'is_active'])]
class StudyCircle extends Model
{
    /** @use HasFactory<StudyCircleFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => StudyType::class,
            'gender' => Gender::class,
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Staff, $this>
     */
    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'staff_id');
    }

    /**
     * @return BelongsTo<Classroom, $this>
     */
    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
    }

    /**
     * @return HasMany<AttendanceSession, $this>
     */
    public function sessions(): HasMany
    {
        return $this->hasMany(AttendanceSession::class);
    }

    /**
     * Santri peserta pengajian ini.
     *
     * @return Builder<Student>
     */
    public function participants(): Builder
    {
        return Student::query()
            ->where('status', StudentStatus::Active)
            ->when($this->classroom_id, fn (Builder $q, int $id) => $q->where('classroom_id', $id))
            ->when($this->gender, fn (Builder $q, Gender $g) => $q->where('gender', $g))
            ->orderBy('name');
    }

    public function audienceLabel(): string
    {
        $who = $this->classroom->name ?? 'Semua kelas';

        return $this->gender ? "{$who} · {$this->gender->studentLabel()}" : $who;
    }
}
