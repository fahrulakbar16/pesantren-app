<?php

namespace Database\Seeders;

use App\Enums\ClassLevel;
use App\Enums\Gender;
use App\Enums\Semester;
use App\Enums\StudentStatus;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Room;
use App\Models\Staff;
use App\Models\Student;
use Illuminate\Database\Seeder;

/**
 * Data contoh untuk pengembangan: tahun ajaran, kelas, kamar,
 * ustadz/pegawai, dan santri beserta walinya.
 */
class PondokSeeder extends Seeder
{
    public function run(): void
    {
        AcademicYear::factory()->create([
            'name' => '2025/2026', 'semester' => Semester::Even,
            'starts_on' => '2026-01-01', 'ends_on' => '2026-06-30',
        ]);
        AcademicYear::factory()->active()->create([
            'name' => '2026/2027', 'semester' => Semester::Odd,
            'starts_on' => '2026-07-01', 'ends_on' => '2026-12-31',
        ]);

        // Setiap ustadz punya akun login (ust.<angka NIP> / password).
        $teachers = Staff::factory()->withAccount()->count(12)->create();
        Staff::factory()->employee()->count(5)->create();

        $classrooms = collect([
            ['Ula 1', ClassLevel::Ula], ['Ula 2', ClassLevel::Ula],
            ['Wustho 1', ClassLevel::Wustho], ['Wustho 2', ClassLevel::Wustho], ['Wustho 3', ClassLevel::Wustho],
            ['Ulya 1', ClassLevel::Ulya], ['Ulya 2', ClassLevel::Ulya],
        ])->map(fn (array $c, int $i) => Classroom::factory()->create([
            'name' => $c[0], 'level' => $c[1], 'homeroom_staff_id' => $teachers[$i]->id,
        ]));

        $maleRooms = collect(['Al-Fatih 1', 'Al-Fatih 2', 'Al-Fatih 3', 'Al-Ghazali 1', 'Al-Ghazali 2'])
            ->map(fn (string $name) => Room::factory()->create([
                'name' => $name, 'building' => 'Asrama Putra', 'gender' => Gender::Male, 'capacity' => 24,
            ]));
        $femaleRooms = collect(['Khadijah 1', 'Khadijah 2', 'Aisyah 1', 'Aisyah 2'])
            ->map(fn (string $name) => Room::factory()->create([
                'name' => $name, 'building' => 'Asrama Putri', 'gender' => Gender::Female, 'capacity' => 24,
            ]));

        foreach ([[Gender::Male, $maleRooms, 45], [Gender::Female, $femaleRooms, 39]] as [$gender, $rooms, $count]) {
            // Setiap santri punya akun wali (wali.<angka NIS> / password).
            Student::factory()
                ->withGuardianAccount()
                ->count($count)
                ->{$gender === Gender::Male ? 'male' : 'female'}()
                ->sequence(fn ($seq) => [
                    'classroom_id' => $classrooms->random()->id,
                    'room_id' => $rooms->random()->id,
                    'status' => $seq->index % 15 === 0 ? StudentStatus::Leave : StudentStatus::Active,
                ])
                ->create();
        }
    }
}
