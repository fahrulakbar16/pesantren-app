<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * @property int $id
 * @property string $name
 * @property string|null $short_name
 * @property string|null $tagline
 * @property string|null $nspp
 * @property string|null $leader_name
 * @property int|null $founded_year
 * @property string|null $address
 * @property string|null $village
 * @property string|null $district
 * @property string|null $city
 * @property string|null $province
 * @property string|null $postal_code
 * @property string|null $phone
 * @property string|null $email
 * @property string|null $website
 * @property string|null $logo_path
 * @property-read string|null $logo_url
 */
#[Fillable([
    'name', 'short_name', 'tagline', 'nspp', 'leader_name', 'founded_year',
    'address', 'village', 'district', 'city', 'province', 'postal_code',
    'phone', 'email', 'website',
])]
class PondokProfile extends Model
{
    /**
     * Profil pondok yang berlaku (dibuat otomatis bila belum ada).
     */
    public static function current(): self
    {
        return self::query()->first()
            ?? self::create(['name' => (string) config('app.name')]);
    }

    protected function casts(): array
    {
        return ['founded_year' => 'integer'];
    }

    /**
     * @return Attribute<string|null, never>
     */
    protected function logoUrl(): Attribute
    {
        return Attribute::get(fn () => $this->logo_path ? Storage::disk('public')->url($this->logo_path) : null);
    }

    /**
     * Data ringkas yang dibagikan ke semua halaman.
     *
     * @return array{name: string, shortName: string, tagline: string|null, logoUrl: string|null, city: string|null}
     */
    public function brand(): array
    {
        return [
            'name' => $this->name,
            'shortName' => $this->short_name ?: $this->name,
            'tagline' => $this->tagline,
            'logoUrl' => $this->logo_url,
            'city' => $this->city,
        ];
    }
}
