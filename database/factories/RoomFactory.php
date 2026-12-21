<?php

namespace Database\Factories;

use App\Enums\Gender;
use App\Models\Room;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Room>
 */
class RoomFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Kamar '.fake()->unique()->numberBetween(1, 999),
            'building' => null,
            'gender' => Gender::Male,
            'capacity' => 20,
            'supervisor_staff_id' => null,
        ];
    }

    public function female(): static
    {
        return $this->state(fn () => ['gender' => Gender::Female]);
    }
}
