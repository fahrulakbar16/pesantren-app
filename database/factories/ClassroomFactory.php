<?php

namespace Database\Factories;

use App\Enums\ClassLevel;
use App\Models\Classroom;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Classroom>
 */
class ClassroomFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $level = fake()->randomElement(ClassLevel::cases());

        return [
            'name' => $level->label().' '.fake()->unique()->numberBetween(1, 999),
            'level' => $level,
            'homeroom_staff_id' => null,
        ];
    }
}
