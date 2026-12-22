<?php

namespace App\Models;

use App\Enums\ClassLevel;
use Database\Factories\ClassroomFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Kelas Madrasah Diniyah (Ula, Wustho, Ulya).
 *
 * @property int $id
 * @property string $name
 * @property ClassLevel $level
 * @property int|null $homeroom_staff_id
 */
#[Fillable(['name', 'level', 'homeroom_staff_id'])]
class Classroom extends Model
{
    /** @use HasFactory<ClassroomFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'level' => ClassLevel::class,
        ];
    }

    /**
     * @return BelongsTo<Staff, $this>
     */
    public function homeroomTeacher(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'homeroom_staff_id');
    }

    /**
     * @return HasMany<Student, $this>
     */
    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }
}
