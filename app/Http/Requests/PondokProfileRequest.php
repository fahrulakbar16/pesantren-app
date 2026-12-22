<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class PondokProfileRequest extends FormRequest
{
    /**
     * Lengkapi situs web dengan https:// bila pengguna menulis tanpa skema.
     */
    protected function prepareForValidation(): void
    {
        $website = trim((string) $this->input('website'));

        if ($website !== '' && ! preg_match('#^https?://#i', $website)) {
            $this->merge(['website' => 'https://'.$website]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'short_name' => ['nullable', 'string', 'max:50'],
            'tagline' => ['nullable', 'string', 'max:150'],
            'nspp' => ['nullable', 'string', 'max:30'],
            'leader_name' => ['nullable', 'string', 'max:150'],
            'founded_year' => ['nullable', 'integer', 'between:1500,'.now()->year],
            'address' => ['nullable', 'string', 'max:500'],
            'village' => ['nullable', 'string', 'max:100'],
            'district' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:100'],
            'province' => ['nullable', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'max:10'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'website' => ['nullable', 'url', 'max:255'],
            'bank_name' => ['nullable', 'string', 'max:100'],
            'bank_account_number' => ['nullable', 'string', 'max:50', 'required_with:bank_name'],
            'bank_account_name' => ['nullable', 'string', 'max:150'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_logo' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'nama pondok',
            'short_name' => 'nama singkat',
            'tagline' => 'slogan',
            'nspp' => 'NSPP',
            'leader_name' => 'pengasuh',
            'founded_year' => 'tahun berdiri',
            'address' => 'alamat',
            'village' => 'desa/kelurahan',
            'district' => 'kecamatan',
            'city' => 'kabupaten/kota',
            'province' => 'provinsi',
            'postal_code' => 'kode pos',
            'phone' => 'telepon',
            'website' => 'situs web',
            'bank_name' => 'nama bank',
            'bank_account_number' => 'nomor rekening',
            'bank_account_name' => 'atas nama',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function profileData(): array
    {
        return $this->safe()->except(['logo', 'remove_logo']);
    }
}
