<?php

namespace Database\Factories;

use App\Enums\Gender;
use App\Enums\StaffRole;
use App\Models\Staff;
use App\Models\User;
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

    /**
     * Sekaligus buat akun login ustadz.
     * Username: "ust." + angka NIP (mis. PEG.4821 → ust.4821), password: password.
     */
    public function withAccount(): static
    {
        return $this->afterCreating(function (Staff $staff) {
            if ($staff->user_id) {
                return;
            }

            $digits = preg_replace('/\D/', '', (string) $staff->nip) ?: (string) $staff->id;

            $staff->user()->associate(User::factory()->ustadz()->create([
                'name' => $staff->name,
                'username' => 'ust.'.$digits,
                'email' => null,
            ]))->save();
        });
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
