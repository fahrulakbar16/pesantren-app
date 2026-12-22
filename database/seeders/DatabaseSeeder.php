<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        User::factory()->superadmin()->create([
            'name' => 'Test User',
            'username' => 'superadmin',
            'email' => 'test@example.com',
        ]);

        $this->call([PondokSeeder::class, PengajianSeeder::class, UangSakuSeeder::class]);

        // Ringkasan akun contoh (semua password: password).
        $demo = User::query()->whereIn('username', ['superadmin', 'ustadz', 'wali'])->get();
        $examples = collect([UserRole::Ustadz, UserRole::Guardian])->flatMap(
            fn (UserRole $role) => User::query()->where('role', $role)
                ->whereNotIn('username', ['ustadz', 'wali'])->orderBy('id')->limit(2)->get()
        );

        $this->command?->info('Akun contoh (password: password):');
        $this->command?->table(
            ['Peran', 'Username', 'Nama'],
            $demo->concat($examples)->map(fn (User $u) => [$u->role->label(), $u->username, $u->name])->all(),
        );
        $this->command?->line('Ustadz lain: ust.<angka NIP>. Wali lain: wali.<angka NIS anaknya>.');
    }
}
