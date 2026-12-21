<?php

use App\Enums\UserRole;
use App\Models\Guardian;
use App\Models\Staff;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('users can log in with their username', function () {
    $user = User::factory()->ustadz()->create(['username' => 'ust.hamdan', 'email' => null]);

    $this->post(route('login.store'), ['login' => 'Ust.Hamdan', 'password' => 'password'])
        ->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($user);
});

test('users can still log in with their email', function () {
    $user = User::factory()->create();

    $this->post(route('login.store'), ['login' => $user->email, 'password' => 'password']);

    $this->assertAuthenticatedAs($user);
});

test('inactive staff cannot log in', function () {
    $user = User::factory()->ustadz()->create(['username' => 'ust.lama']);
    Staff::factory()->create(['user_id' => $user->id, 'is_active' => false]);

    $this->post(route('login.store'), ['login' => 'ust.lama', 'password' => 'password'])
        ->assertSessionHasErrors('login');

    $this->assertGuest();
});

test('registration is disabled', function () {
    $this->get('/register')->assertNotFound();
});

test('dashboard sends each role to its own home', function () {
    $this->actingAs(User::factory()->ustadz()->create())
        ->get(route('dashboard'))->assertRedirect(route('ustadz.home'));

    $this->actingAs(User::factory()->guardian()->create())
        ->get(route('dashboard'))->assertRedirect(route('wali.home'));

    $this->actingAs(User::factory()->create())
        ->get(route('dashboard'))->assertOk();
});

test('ustadz and wali cannot open admin pages', function (string $state) {
    $user = User::factory()->{$state}()->create();

    foreach (['students.index', 'staff.index', 'rooms.index', 'classrooms.index', 'study-circles.index', 'academic-years.index'] as $route) {
        $this->actingAs($user)->get(route($route))->assertForbidden();
    }
})->with(['ustadz', 'guardian']);

test('admins cannot open the ustadz or wali portal', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('ustadz.home'))->assertForbidden();
    $this->get(route('wali.home'))->assertForbidden();
});

test('saving a student with a username creates a wali account', function () {
    $this->actingAs(User::factory()->create());

    $this->post(route('students.store'), [
        'nis' => '2026.0101',
        'name' => 'Ahmad Fauzi',
        'gender' => 'L',
        'status' => 'aktif',
        'guardian_name' => 'Bpk. Mahmud',
        'guardian_relationship' => 'ayah',
        'guardian_phone' => '0812-0000-1120',
        'guardian_username' => 'Wali.Fauzi',
        'guardian_password' => 'rahasia-123',
    ])->assertSessionHasNoErrors();

    $guardian = Guardian::firstOrFail();
    expect($guardian->user)->not->toBeNull()
        ->and($guardian->user->username)->toBe('wali.fauzi')
        ->and($guardian->user->role)->toBe(UserRole::Guardian)
        ->and(Hash::check('rahasia-123', $guardian->user->password))->toBeTrue();
});

test('a new wali account needs a password', function () {
    $this->actingAs(User::factory()->create());

    $this->post(route('students.store'), [
        'nis' => '2026.0102',
        'name' => 'Ahmad Fauzi',
        'gender' => 'L',
        'status' => 'aktif',
        'guardian_name' => 'Bpk. Mahmud',
        'guardian_relationship' => 'ayah',
        'guardian_phone' => '0812-0000-1121',
        'guardian_username' => 'wali.fauzi',
    ])->assertSessionHasErrors('guardian_password');
});

test('clearing the username removes the wali account', function () {
    $this->actingAs(User::factory()->create());
    $account = User::factory()->guardian()->create(['username' => 'wali.lama']);
    $student = Student::factory()->create();
    $student->guardian->user()->associate($account)->save();

    $this->put(route('students.update', $student), [
        'nis' => $student->nis,
        'name' => $student->name,
        'gender' => $student->gender->value,
        'status' => 'aktif',
        'guardian_name' => $student->guardian->name,
        'guardian_relationship' => 'ayah',
        'guardian_phone' => $student->guardian->phone,
        'guardian_username' => '',
    ])->assertSessionHasNoErrors();

    expect(User::find($account->id))->toBeNull()
        ->and($student->guardian->fresh()->user_id)->toBeNull();
});

test('saving staff with a username creates an ustadz account', function () {
    $this->actingAs(User::factory()->create());

    $this->post(route('staff.store'), [
        'name' => 'Ust. Hamdan',
        'gender' => 'L',
        'role' => 'ustadz',
        'is_active' => '1',
        'username' => 'ust.hamdan',
        'password' => 'rahasia-123',
        'access_role' => 'ustadz',
    ])->assertSessionHasNoErrors();

    $staff = Staff::firstOrFail();
    expect($staff->user->username)->toBe('ust.hamdan')
        ->and($staff->user->role)->toBe(UserRole::Ustadz);
});

test('only a superadmin can grant admin access', function () {
    $payload = [
        'name' => 'Ust. Hamdan',
        'gender' => 'L',
        'role' => 'ustadz',
        'is_active' => '1',
        'username' => 'ust.hamdan',
        'password' => 'rahasia-123',
        'access_role' => 'admin',
    ];

    $this->actingAs(User::factory()->create())
        ->post(route('staff.store'), $payload)
        ->assertSessionHasErrors('access_role');

    $this->actingAs(User::factory()->superadmin()->create())
        ->post(route('staff.store'), $payload)
        ->assertSessionHasNoErrors();

    expect(Staff::firstOrFail()->user->role)->toBe(UserRole::Admin);
});

test('an admin cannot change a superadmin account', function () {
    $super = User::factory()->superadmin()->create(['username' => 'boss']);
    $staff = Staff::factory()->create(['user_id' => $super->id]);

    $this->actingAs(User::factory()->create())
        ->put(route('staff.update', $staff), [
            'name' => $staff->name,
            'gender' => $staff->gender->value,
            'role' => $staff->role->value,
            'is_active' => '1',
            'username' => 'boss',
            'password' => 'diambil-alih-1',
            'access_role' => 'superadmin',
        ])->assertSessionHasNoErrors();

    $super->refresh();
    expect($super->role)->toBe(UserRole::Superadmin)
        ->and(Hash::check('password', $super->password))->toBeTrue();
});
