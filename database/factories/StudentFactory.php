<?php

namespace Database\Factories;

use App\Enums\Gender;
use App\Enums\StudentStatus;
use App\Models\Guardian;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Student>
 */
class StudentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $faker = fake('id_ID');
        $gender = fake()->randomElement(Gender::cases());
        $entry = fake()->dateTimeBetween('-5 years', 'now');

        return [
            'nis' => $entry->format('Y').'.'.fake()->unique()->numerify('####'),
            'nisn' => null,
            'name' => $faker->name($gender === Gender::Male ? 'male' : 'female'),
            'gender' => $gender,
            'birth_place' => $faker->city(),
            'birth_date' => fake()->dateTimeBetween('-20 years', '-12 years'),
            'address' => $faker->address(),
            'guardian_id' => Guardian::factory(),
            'classroom_id' => null,
            'room_id' => null,
            'entry_date' => $entry,
            'status' => StudentStatus::Active,
        ];
    }

    public function male(): static
    {
        return $this->state(fn () => [
            'gender' => Gender::Male,
            'name' => fake('id_ID')->name('male'),
        ]);
    }

    public function female(): static
    {
        return $this->state(fn () => [
            'gender' => Gender::Female,
            'name' => fake('id_ID')->name('female'),
        ]);
    }
}
