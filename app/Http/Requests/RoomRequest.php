<?php

namespace App\Http\Requests;

use App\Enums\Gender;
use App\Models\Room;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RoomRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Room|null $room */
        $room = $this->route('room');

        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('rooms', 'name')->ignore($room)],
            'building' => ['nullable', 'string', 'max:100'],
            'gender' => ['required', Rule::enum(Gender::class)],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:500'],
            'supervisor_staff_id' => ['nullable', 'integer', 'exists:staff,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'nama kamar',
            'building' => 'gedung',
            'gender' => 'asrama',
            'capacity' => 'kapasitas',
            'supervisor_staff_id' => 'musyrif',
        ];
    }
}
