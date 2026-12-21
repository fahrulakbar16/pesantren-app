<?php

namespace App\Models;

use App\Enums\Gender;
use Database\Factories\RoomFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Kamar asrama.
 *
 * @property int $id
 * @property string $name
 * @property string|null $building
 * @property Gender $gender
 * @property int|null $capacity
 * @property int|null $supervisor_staff_id
 */
#[Fillable(['name', 'building', 'gender', 'capacity', 'supervisor_staff_id'])]
class Room extends Model
{
    /** @use HasFactory<RoomFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'gender' => Gender::class,
            'capacity' => 'integer',
        ];
    }

    /**
     * Musyrif/musyrifah yang membina kamar.
     *
     * @return BelongsTo<Staff, $this>
     */
    public function supervisor(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'supervisor_staff_id');
    }

    /**
     * @return HasMany<Student, $this>
     */
    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }
}
