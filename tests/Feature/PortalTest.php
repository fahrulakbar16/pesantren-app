<?php

use App\Models\AttendanceSession;
use App\Models\Recitation;
use App\Models\Staff;
use App\Models\Student;
use App\Models\StudyCircle;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function ustadzWithCircle(string $type = 'kitab'): array
{
    $user = User::factory()->ustadz()->create();
    $staff = Staff::factory()->create(['user_id' => $user->id]);
    $factory = StudyCircle::factory();
    $circle = ($type === 'quran' ? $factory->quran() : $factory)->create(['staff_id' => $staff->id]);

    return [$user, $circle];
}

test('ustadz home lists their circles', function () {
    [$user, $circle] = ustadzWithCircle();
    StudyCircle::factory()->create(); // milik orang lain

    $this->actingAs($user)->get(route('ustadz.home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('ustadz/Home')
            ->where('linked', true)
            ->has('circles', 1)
            ->where('circles.0.id', $circle->id)
        );
});

test('ustadz can record attendance for their circle', function () {
    [$user, $circle] = ustadzWithCircle();
    [$present, $absent] = Student::factory()->count(2)->create();

    $this->actingAs($user)->get(route('ustadz.attendance.edit', $circle))
        ->assertInertia(fn (Assert $page) => $page->component('ustadz/Attendance')->has('students', 2));

    $this->put(route('ustadz.attendance.update', $circle), [
        'date' => today()->toDateString(),
        'from_page' => 12,
        'to_page' => 15,
        'statuses' => [$present->id => 'H', $absent->id => 'A'],
    ])->assertSessionHasNoErrors();

    $session = AttendanceSession::firstOrFail();
    expect($session->to_page)->toBe(15)
        ->and($session->records()->where('status', 'A')->value('student_id'))->toBe($absent->id);
});

test('ustadz cannot open another teacher circle', function () {
    [$user] = ustadzWithCircle();
    $other = StudyCircle::factory()->create(['staff_id' => Staff::factory()->create()->id]);

    $this->actingAs($user)->get(route('ustadz.attendance.edit', $other))->assertForbidden();
});

test('ustadz can record a recitation and moves to the next student', function () {
    [$user, $circle] = ustadzWithCircle('quran');
    $students = Student::factory()->count(2)->sequence(['name' => 'Abdul'], ['name' => 'Bakri'])->create();

    $this->actingAs($user)->post(route('ustadz.recitations.store', $circle), [
        'student_id' => $students[0]->id,
        'surah' => 2,
        'from_page' => 5,
        'to_page' => 6,
        'grade' => 'lancar',
        'notes' => ['Mad'],
    ])->assertRedirect(route('ustadz.recitations.create', ['study_circle' => $circle->id, 'santri' => $students[1]->id]));

    expect(Recitation::firstOrFail()->notes)->toBe(['Mad']);
});

test('wali sees only their own children', function () {
    $user = User::factory()->guardian()->create();
    $mine = Student::factory()->create();
    $mine->guardian->user()->associate($user)->save();
    $other = Student::factory()->create();

    $this->actingAs($user)->get(route('wali.home'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('wali/Home')
            ->has('children', 1)
            ->where('children.0.id', $mine->id)
        );

    $this->get(route('wali.diniyah', ['santri' => $mine->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('wali/Diniyah')
            ->where('student.id', $mine->id)
            ->has('diniyah')
        );
    $this->get(route('wali.diniyah', ['santri' => $other->id]))->assertForbidden();
});

test('wali finance page is available', function () {
    $user = User::factory()->guardian()->create();

    $this->actingAs($user)->get(route('wali.finance'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('wali/Finance'));

    $this->get(route('wali.diniyah'))
        ->assertInertia(fn (Assert $page) => $page->where('student', null));
});

test('wali profile shows their children biodata', function () {
    $user = User::factory()->guardian()->create();
    $child = Student::factory()->create();
    $child->guardian->user()->associate($user)->save();

    $this->actingAs($user)->get(route('wali.profile'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('wali/Profile')
            ->has('children', 1)
            ->where('children.0.nis', $child->nis)
            ->where('guardian.name', $child->guardian->name)
        );
});
