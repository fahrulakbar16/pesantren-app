<?php

use App\Enums\StaffRole;
use App\Models\Staff;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

test('staff list shows only active staff by default', function () {
    Staff::factory()->count(2)->create();
    Staff::factory()->create(['is_active' => false]);

    $this->get(route('staff.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('staff/Index')
            ->has('staff.data', 2)
        );
});

test('staff list can be filtered by role', function () {
    Staff::factory()->count(2)->create();
    Staff::factory()->employee()->create();

    $this->get(route('staff.index', ['role' => 'pegawai']))
        ->assertInertia(fn (Assert $page) => $page->has('staff.data', 1));
});

test('staff can be created', function () {
    $this->post(route('staff.store'), [
        'name' => 'Ust. Hamdan',
        'gender' => 'L',
        'role' => 'ustadz',
        'position' => 'Kepala Madin',
        'is_active' => '1',
    ])->assertRedirect(route('staff.index'));

    $staff = Staff::firstOrFail();

    expect($staff->name)->toBe('Ust. Hamdan')
        ->and($staff->role)->toBe(StaffRole::Teacher)
        ->and($staff->is_active)->toBeTrue();
});

test('staff can be marked inactive', function () {
    $staff = Staff::factory()->create();

    $this->put(route('staff.update', $staff), [
        'name' => $staff->name,
        'gender' => $staff->gender->value,
        'role' => 'ustadz',
        'is_active' => '0',
    ])->assertRedirect(route('staff.index'));

    expect($staff->refresh()->is_active)->toBeFalse();
});

test('staff can be deleted', function () {
    $staff = Staff::factory()->create();

    $this->delete(route('staff.destroy', $staff))->assertRedirect();

    expect(Staff::count())->toBe(0);
});
