<?php

namespace Database\Factories;

use App\Enums\Semester;
use App\Models\AcademicYear;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AcademicYear>
 */
class AcademicYearFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $year = fake()->unique()->numberBetween(2015, 2040);

        return [
            'name' => $year.'/'.($year + 1),
            'semester' => Semester::Odd,
            'starts_on' => "{$year}-07-01",
            'ends_on' => "{$year}-12-31",
            'is_active' => false,
        ];
    }

    public function active(): static
    {
        return $this->state(fn () => ['is_active' => true]);
    }
}
