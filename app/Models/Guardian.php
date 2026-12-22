<?php

namespace App\Models;

use Database\Factories\GuardianFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Wali santri. Satu wali bisa punya beberapa anak di pondok.
 *
 * @property int $id
 * @property string $name
 * @property string $relationship
 * @property string|null $phone
 * @property string|null $occupation
 * @property string|null $address
 * @property int|null $user_id
 * @property-read User|null $user
 */
#[Fillable(['name', 'relationship', 'phone', 'occupation', 'address'])]
class Guardian extends Model
{
    /** @use HasFactory<GuardianFactory> */
    use HasFactory;

    public const RELATIONSHIPS = ['ayah' => 'Ayah', 'ibu' => 'Ibu', 'wali' => 'Wali'];

    /**
     * @return HasMany<Student, $this>
     */
    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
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
