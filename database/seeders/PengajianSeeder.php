<?php

namespace Database\Seeders;

use App\Enums\AttendanceStatus;
use App\Enums\RecitationGrade;
use App\Enums\StaffRole;
use App\Models\AttendanceSession;
use App\Models\Classroom;
use App\Models\Guardian;
use App\Models\Recitation;
use App\Models\Staff;
use App\Models\StudyCircle;
use App\Models\User;
use Database\Factories\UserFactory;
use Illuminate\Database\Seeder;

/**
 * Data contoh pengajian, absen, setoran, serta akun demo (username mudah
 * diingat untuk akun yang dibuat PondokSeeder):
 * - ustadz / password  → ustadz pengampu pengajian
 * - wali   / password  → wali dari salah satu santri
 */
class PengajianSeeder extends Seeder
{
    public function run(): void
    {
        $teacher = Staff::query()->where('role', StaffRole::Teacher)->where('is_active', true)->orderBy('id')->firstOrFail();
        $otherTeachers = Staff::query()->where('role', StaffRole::Teacher)->whereKeyNot($teacher->id)->orderBy('id')->limit(3)->get();
        $wustho = Classroom::query()->where('name', 'Wustho 1')->first() ?? Classroom::query()->firstOrFail();
        $ula = Classroom::query()->where('name', 'Ula 2')->first() ?? Classroom::query()->firstOrFail();

        $kitab = StudyCircle::factory()->create([
            'name' => 'Fathul Qorib', 'method' => 'Bandongan', 'schedule' => "Ba'da Maghrib",
            'staff_id' => $teacher->id, 'classroom_id' => $wustho->id,
        ]);
        $quran = StudyCircle::factory()->quran()->create([
            'staff_id' => $teacher->id, 'classroom_id' => $ula->id,
        ]);
        StudyCircle::factory()->create([
            'name' => 'Alfiyah Ibnu Malik', 'staff_id' => $otherTeachers[0]->id ?? null,
        ]);
        StudyCircle::factory()->create([
            'name' => "Ta'limul Muta'allim", 'schedule' => "Ba'da Isya", 'staff_id' => $otherTeachers[1]->id ?? null,
        ]);

        // Akun demo ustadz: akun pengampu diberi username yang mudah diingat.
        $this->useDemoUsername($teacher->user()->getResults(), $teacher, 'ustadz', fn () => User::factory()->ustadz());

        // Riwayat absen 10 hari terakhir.
        $students = $kitab->participants()->pluck('id');
        foreach (range(10, 1) as $daysAgo) {
            $session = AttendanceSession::query()->create([
                'study_circle_id' => $kitab->id,
                'date' => today()->subDays($daysAgo),
                'from_page' => 100 + (10 - $daysAgo) * 2,
                'to_page' => 101 + (10 - $daysAgo) * 2,
                'recorded_by' => $teacher->user_id,
            ]);
            foreach ($students as $i => $studentId) {
                $roll = ($i * 7 + $daysAgo) % 20;
                $session->records()->create([
                    'student_id' => $studentId,
                    'status' => $roll === 0 ? AttendanceStatus::Absent : ($roll === 1 ? AttendanceStatus::Excused : AttendanceStatus::Present),
                ]);
            }
        }

        // Riwayat setoran 5 hari terakhir.
        foreach ($quran->participants()->pluck('id') as $i => $studentId) {
            $page = 20 + $i * 3;
            foreach (range(5, 1) as $daysAgo) {
                $grade = ($i + $daysAgo) % 6 === 0 ? RecitationGrade::NotFluent : RecitationGrade::Fluent;
                Recitation::query()->create([
                    'student_id' => $studentId,
                    'study_circle_id' => $quran->id,
                    'recorded_by' => $teacher->user_id,
                    'date' => today()->subDays($daysAgo),
                    'surah' => 2,
                    'from_page' => $page,
                    'to_page' => $page,
                    'grade' => $grade,
                    'notes' => $grade === RecitationGrade::Fluent ? [] : ['Mad'],
                ]);
                $page += $grade === RecitationGrade::Fluent ? 1 : 0;
            }
        }

        // Akun demo wali: wali dari santri pertama di kelas pengajian kitab.
        $guardian = Guardian::query()
            ->whereKey($kitab->participants()->whereNotNull('guardian_id')->value('guardian_id'))
            ->firstOrFail();
        $this->useDemoUsername($guardian->user()->getResults(), $guardian, 'wali', fn () => User::factory()->guardian());
    }

    /**
     * Ganti username akun yang sudah ada menjadi username demo; bila belum
     * punya akun, buatkan.
     *
     * @param  callable(): UserFactory  $factory
     */
    private function useDemoUsername(?User $account, Staff|Guardian $owner, string $username, callable $factory): void
    {
        if ($account) {
            $account->update(['username' => $username]);

            return;
        }

        $owner->user()->associate(
            $factory()->create(['name' => $owner->name, 'username' => $username, 'email' => null])
        )->save();
    }
}
