<?php

use App\Enums\StaffRole;
use App\Enums\UserRole;
use App\Models\Guardian;
use App\Models\Staff;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;

test('seeder gives every ustadz and every guardian a login account', function () {
    $this->seed(DatabaseSeeder::class);

    expect(Staff::query()->where('role', StaffRole::Teacher)->whereNull('user_id')->count())->toBe(0)
        ->and(Guardian::query()->whereNull('user_id')->count())->toBe(0);

    // Akun demo tetap ada dan terhubung.
    $ustadz = User::query()->where('username', 'ustadz')->firstOrFail();
    $wali = User::query()->where('username', 'wali')->firstOrFail();
    expect($ustadz->role)->toBe(UserRole::Ustadz)
        ->and($ustadz->staff)->not->toBeNull()
        ->and($wali->role)->toBe(UserRole::Guardian)
        ->and($wali->guardian?->students()->count())->toBeGreaterThan(0);

    // Pola username.
    $staff = Staff::query()->where('role', StaffRole::Teacher)->whereHas('user', fn ($q) => $q->where('username', '!=', 'ustadz'))->firstOrFail();
    expect($staff->user->username)->toBe('ust.'.preg_replace('/\D/', '', $staff->nip));
});
