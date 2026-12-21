<?php

namespace App\Http\Requests;

use App\Enums\Gender;
use App\Enums\StaffRole;
use App\Models\Staff;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StaffRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge(['is_active' => $this->boolean('is_active')]);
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
        ];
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
        ];
    }
}
