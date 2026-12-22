<?php

namespace Database\Factories;

use App\Models\Guardian;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Guardian>
 */
class GuardianFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $faker = fake('id_ID');
        $relationship = fake()->randomElement(['ayah', 'ayah', 'ibu', 'wali']);

        return [
            'name' => $faker->name($relationship === 'ibu' ? 'female' : 'male'),
            'relationship' => $relationship,
            'phone' => $faker->unique()->numerify('08##-####-####'),
            'occupation' => fake()->randomElement(['Petani', 'Wiraswasta', 'Guru', 'Pedagang', 'Karyawan swasta', null]),
            'address' => $faker->address(),
        ];
    }
}
