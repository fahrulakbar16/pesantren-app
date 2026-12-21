<?php

namespace Database\Factories;

use App\Enums\Gender;
use App\Enums\StaffRole;
use App\Models\Staff;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Staff>
 */
class StaffFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $gender = fake()->randomElement(Gender::cases());
        $faker = fake('id_ID');

        return [
            'nip' => fake()->unique()->numerify('PEG.####'),
            'name' => ($gender === Gender::Male ? 'Ust. ' : 'Ustz. ').$faker->firstName($gender === Gender::Male ? 'male' : 'female'),
            'gender' => $gender,
            'role' => StaffRole::Teacher,
            'position' => null,
            'phone' => $faker->numerify('08##-####-####'),
            'address' => $faker->address(),
            'joined_on' => fake()->dateTimeBetween('-10 years', '-1 year'),
            'is_active' => true,
        ];
    }

    public function employee(): static
    {
        return $this->state(fn () => [
            'name' => fake('id_ID')->name(),
            'role' => StaffRole::Employee,
            'position' => fake()->randomElement(['Bendahara', 'Tata Usaha', 'Keamanan', 'Dapur']),
        ]);
    }
}
