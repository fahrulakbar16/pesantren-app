<?php

namespace App\Models;

use App\Enums\Gender;
use App\Enums\StaffRole;
use Database\Factories\StaffFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Ustadz/ustadzah dan pegawai pondok.
 *
 * @property int $id
 * @property string|null $nip
 * @property string $name
 * @property Gender $gender
 * @property StaffRole $role
 * @property string|null $position
 * @property string|null $phone
 * @property string|null $address
 * @property Carbon|null $joined_on
 * @property bool $is_active
 * @property int|null $user_id
 * @property-read User|null $user
 */
#[Fillable(['nip', 'name', 'gender', 'role', 'position', 'phone', 'address', 'joined_on', 'is_active'])]
class Staff extends Model
{
    /** @use HasFactory<StaffFactory> */
    use HasFactory;

    protected $table = 'staff';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'gender' => Gender::class,
            'role' => StaffRole::class,
            'joined_on' => 'date',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @param  Builder<Staff>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * Pengajian yang diampu.
     *
     * @return HasMany<StudyCircle, $this>
     */
    public function studyCircles(): HasMany
    {
        return $this->hasMany(StudyCircle::class);
    }

    /**
     * Akun login.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
