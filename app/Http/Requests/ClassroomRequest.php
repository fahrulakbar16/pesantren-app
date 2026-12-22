<?php

namespace App\Http\Requests;

use App\Enums\ClassLevel;
use App\Models\Classroom;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ClassroomRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Classroom|null $classroom */
        $classroom = $this->route('classroom');

        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('classrooms', 'name')->ignore($classroom)],
            'level' => ['required', Rule::enum(ClassLevel::class)],
            'homeroom_staff_id' => ['nullable', 'integer', 'exists:staff,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['name' => 'nama kelas', 'level' => 'tingkatan', 'homeroom_staff_id' => 'wali kelas'];
    }
}
