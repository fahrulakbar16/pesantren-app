<?php

namespace App\Http\Requests;

use App\Enums\Semester;
use App\Models\AcademicYear;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AcademicYearRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var AcademicYear|null $year */
        $year = $this->route('academic_year');

        return [
            'name' => [
                'required', 'string', 'regex:/^\d{4}\/\d{4}$/',
                Rule::unique('academic_years', 'name')->where('semester', $this->input('semester'))->ignore($year),
            ],
            'semester' => ['required', Rule::enum(Semester::class)],
            'starts_on' => ['nullable', 'date'],
            'ends_on' => ['nullable', 'date', 'after_or_equal:starts_on'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.regex' => 'Format tahun ajaran harus seperti 2026/2027.',
            'name.unique' => 'Tahun ajaran dan semester ini sudah ada.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['name' => 'tahun ajaran', 'starts_on' => 'tanggal mulai', 'ends_on' => 'tanggal selesai'];
    }
}
