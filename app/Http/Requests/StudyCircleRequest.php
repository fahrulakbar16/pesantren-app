<?php

namespace App\Http\Requests;

use App\Enums\Gender;
use App\Enums\StudyType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StudyCircleRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge(['is_active' => $this->boolean('is_active', true)]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'type' => ['required', Rule::enum(StudyType::class)],
            'method' => ['nullable', 'string', 'max:50'],
            'schedule' => ['nullable', 'string', 'max:100'],
            'staff_id' => ['nullable', 'integer', 'exists:staff,id'],
            'classroom_id' => ['nullable', 'integer', 'exists:classrooms,id'],
            'gender' => ['nullable', Rule::enum(Gender::class)],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'nama kitab/kegiatan',
            'type' => 'jenis',
            'method' => 'metode',
            'schedule' => 'jadwal',
            'staff_id' => 'pengampu',
            'classroom_id' => 'kelas',
            'gender' => 'santri',
        ];
    }
}
