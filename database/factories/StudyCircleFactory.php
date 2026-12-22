<?php

namespace Database\Factories;

use App\Enums\StudyType;
use App\Models\StudyCircle;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StudyCircle>
 */
class StudyCircleFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->randomElement(['Fathul Qorib', 'Alfiyah Ibnu Malik', "Ta'limul Muta'allim", 'Safinatun Najah']),
            'type' => StudyType::Kitab,
            'method' => 'Bandongan',
            'schedule' => "Ba'da Maghrib",
            'staff_id' => null,
            'classroom_id' => null,
            'gender' => null,
            'is_active' => true,
        ];
    }

    public function quran(): static
    {
        return $this->state(fn () => [
            'name' => "Setoran Al-Qur'an",
            'type' => StudyType::Quran,
            'method' => 'Bin nadzor',
            'schedule' => "Ba'da Subuh",
        ]);
    }
}
