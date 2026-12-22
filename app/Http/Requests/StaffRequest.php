<?php

namespace App\Http\Requests;

use App\Enums\Gender;
use App\Enums\StaffRole;
use App\Enums\UserRole;
use App\Models\Staff;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class StaffRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_active' => $this->boolean('is_active'),
            'username' => is_string($this->input('username')) ? Str::lower(trim($this->input('username'))) : null,
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Staff|null $staff */
        $staff = $this->route('staff');

        return [
            'nip' => ['nullable', 'string', 'max:30', Rule::unique('staff', 'nip')->ignore($staff)],
            'name' => ['required', 'string', 'max:255'],
            'gender' => ['required', Rule::enum(Gender::class)],
            'role' => ['required', Rule::enum(StaffRole::class)],
            'position' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:1000'],
            'joined_on' => ['nullable', 'date'],
            'is_active' => ['boolean'],

            'username' => [
                'nullable', 'required_with:password', 'string', 'min:3', 'max:50', 'regex:/^[a-zA-Z0-9._-]+$/',
                Rule::unique('users', 'username')->ignore($staff?->user_id),
            ],
            'password' => [
                $staff?->user_id ? 'nullable' : 'required_with:username',
                'nullable', 'string', Password::defaults(),
            ],
            'access_role' => ['required_with:username', 'nullable', Rule::in($this->assignableRoles())],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'username.regex' => 'Username hanya boleh berisi huruf, angka, titik, strip, dan garis bawah.',
            'password.required_with' => 'Password wajib diisi untuk membuat akun baru.',
            'access_role.in' => 'Anda tidak bisa memberikan hak akses ini.',
        ];
    }

    /**
     * Hak akses yang boleh diberikan oleh pengguna yang sedang login.
     * Hanya superadmin yang bisa menjadikan seseorang admin.
     *
     * @return list<string>
     */
    public function assignableRoles(): array
    {
        $roles = [UserRole::Ustadz->value];

        if ($this->user()?->role === UserRole::Superadmin) {
            $roles[] = UserRole::Admin->value;
        }

        /** @var Staff|null $staff */
        $staff = $this->route('staff');
        $current = $staff?->user?->role;

        // Peran yang sudah dimiliki boleh dipertahankan saat mengubah data lain.
        if ($current && ! in_array($current->value, $roles, true)) {
            $roles[] = $current->value;
        }

        return $roles;
    }

    /**
     * Data pegawai saja (tanpa kolom akun).
     *
     * @return array<string, mixed>
     */
    public function staffData(): array
    {
        return $this->safe()->except(['username', 'password', 'access_role']);
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'nip' => 'NIP',
            'name' => 'nama',
            'gender' => 'jenis kelamin',
            'role' => 'jenis',
            'position' => 'jabatan',
            'phone' => 'nomor HP',
            'address' => 'alamat',
            'joined_on' => 'tanggal bergabung',
            'access_role' => 'hak akses',
        ];
    }
}
