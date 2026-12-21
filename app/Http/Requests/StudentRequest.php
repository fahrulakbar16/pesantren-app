<?php

namespace App\Http\Requests;

use App\Enums\Gender;
use App\Enums\StudentStatus;
use App\Models\Guardian;
use App\Models\Room;
use App\Models\Student;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;

class StudentRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('guardian_username'))) {
            $this->merge(['guardian_username' => Str::lower(trim($this->input('guardian_username')))]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Student|null $student */
        $student = $this->route('student');

        return [
            'nis' => ['required', 'string', 'max:30', Rule::unique('students', 'nis')->ignore($student)],
            'nisn' => ['nullable', 'string', 'max:20', Rule::unique('students', 'nisn')->ignore($student)],
            'name' => ['required', 'string', 'max:255'],
            'gender' => ['required', Rule::enum(Gender::class)],
            'birth_place' => ['nullable', 'string', 'max:100'],
            'birth_date' => ['nullable', 'date', 'before:today'],
            'address' => ['nullable', 'string', 'max:1000'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_photo' => ['nullable', 'boolean'],
            'classroom_id' => ['nullable', 'integer', 'exists:classrooms,id'],
            'room_id' => ['nullable', 'integer', 'exists:rooms,id', $this->roomMatchesGender()],
            'entry_date' => ['nullable', 'date'],
            'status' => ['required', Rule::enum(StudentStatus::class)],

            'guardian_name' => ['nullable', 'string', 'max:255'],
            'guardian_relationship' => ['required_with:guardian_name', 'nullable', Rule::in(array_keys(Guardian::RELATIONSHIPS))],
            'guardian_phone' => ['nullable', 'string', 'max:30'],
            'guardian_occupation' => ['nullable', 'string', 'max:100'],
            'guardian_address' => ['nullable', 'string', 'max:1000'],

            'guardian_username' => [
                'nullable', 'required_with:guardian_password', 'string', 'min:3', 'max:50', 'regex:/^[a-zA-Z0-9._-]+$/',
                Rule::unique('users', 'username')->ignore($student?->guardian?->user_id),
            ],
            'guardian_password' => [
                $student?->guardian?->user_id ? 'nullable' : 'required_with:guardian_username',
                'nullable', 'string', Password::defaults(),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'nis' => 'NIS',
            'nisn' => 'NISN',
            'name' => 'nama',
            'gender' => 'jenis kelamin',
            'birth_place' => 'tempat lahir',
            'birth_date' => 'tanggal lahir',
            'address' => 'alamat',
            'photo' => 'foto',
            'classroom_id' => 'kelas',
            'room_id' => 'kamar',
            'entry_date' => 'tanggal masuk',
            'guardian_name' => 'nama wali',
            'guardian_relationship' => 'hubungan wali',
            'guardian_phone' => 'nomor HP wali',
            'guardian_username' => 'username wali',
            'guardian_password' => 'password wali',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'guardian_username.regex' => 'Username hanya boleh berisi huruf, angka, titik, strip, dan garis bawah.',
            'guardian_password.required_with' => 'Password wajib diisi untuk membuat akun wali baru.',
        ];
    }

    /**
     * Wali yang punya akun login harus punya nama.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->sometimes('guardian_name', 'required', fn ($input) => filled($input->guardian_username));
    }

    /**
     * Santri putra hanya boleh di kamar putra, begitu juga putri.
     */
    private function roomMatchesGender(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) {
            if (! is_numeric($value)) {
                return;
            }

            $room = Room::query()->whereKey((int) $value)->first();

            if ($room && $room->gender->value !== $this->input('gender')) {
                $fail("Kamar {$room->name} khusus santri {$room->gender->studentLabel()}.");
            }
        };
    }

    /**
     * Data santri saja (tanpa kolom wali).
     *
     * @return array<string, mixed>
     */
    public function studentData(): array
    {
        return $this->safe()->except([
            'photo', 'remove_photo', 'guardian_username', 'guardian_password',
            'guardian_name', 'guardian_relationship', 'guardian_phone', 'guardian_occupation', 'guardian_address',
        ]);
    }

    /**
     * Data wali, atau null jika nama wali dikosongkan.
     *
     * @return array<string, mixed>|null
     */
    public function guardianData(): ?array
    {
        if (blank($this->validated('guardian_name'))) {
            return null;
        }

        return [
            'name' => $this->validated('guardian_name'),
            'relationship' => $this->validated('guardian_relationship'),
            'phone' => $this->validated('guardian_phone'),
            'occupation' => $this->validated('guardian_occupation'),
            'address' => $this->validated('guardian_address'),
        ];
    }
}
