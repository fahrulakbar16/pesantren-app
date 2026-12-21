<?php

use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Room;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

test('master data pages render', function (string $route, string $component) {
    $this->get(route($route))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component($component));
})->with([
    ['academic-years.index', 'master/AcademicYears'],
    ['classrooms.index', 'master/Classrooms'],
    ['rooms.index', 'master/Rooms'],
]);

test('the first academic year becomes active automatically', function () {
    $this->post(route('academic-years.store'), ['name' => '2026/2027', 'semester' => 'ganjil'])
        ->assertRedirect();

    expect(AcademicYear::current()?->name)->toBe('2026/2027');
});

test('academic year name must look like 2026/2027 and be unique per semester', function () {
    AcademicYear::factory()->create(['name' => '2026/2027', 'semester' => 'ganjil']);

    $this->post(route('academic-years.store'), ['name' => '2026', 'semester' => 'ganjil'])
        ->assertSessionHasErrors('name');
    $this->post(route('academic-years.store'), ['name' => '2026/2027', 'semester' => 'ganjil'])
        ->assertSessionHasErrors('name');
    $this->post(route('academic-years.store'), ['name' => '2026/2027', 'semester' => 'genap'])
        ->assertSessionHasNoErrors();
});

test('activating an academic year deactivates the others', function () {
    $old = AcademicYear::factory()->active()->create();
    $new = AcademicYear::factory()->create();

    $this->post(route('academic-years.activate', $new))->assertRedirect();

    expect($old->refresh()->is_active)->toBeFalse()
        ->and($new->refresh()->is_active)->toBeTrue();
});

test('the active academic year cannot be deleted', function () {
    $year = AcademicYear::factory()->active()->create();

    $this->delete(route('academic-years.destroy', $year));

    expect(AcademicYear::count())->toBe(1);
});

test('classrooms can be created and updated', function () {
    $this->post(route('classrooms.store'), ['name' => 'Wustho 1', 'level' => 'wustho'])
        ->assertSessionHasNoErrors();

    $classroom = Classroom::firstOrFail();

    $this->put(route('classrooms.update', $classroom), ['name' => 'Wustho 1A', 'level' => 'wustho'])
        ->assertSessionHasNoErrors();

    expect($classroom->refresh()->name)->toBe('Wustho 1A');
});

test('a classroom with students cannot be deleted', function () {
    $classroom = Classroom::factory()->create();
    Student::factory()->create(['classroom_id' => $classroom->id]);

    $this->delete(route('classrooms.destroy', $classroom));

    expect(Classroom::count())->toBe(1);
});

test('rooms can be created and empty rooms deleted', function () {
    $this->post(route('rooms.store'), ['name' => 'Al-Fatih 1', 'gender' => 'L', 'capacity' => 24])
        ->assertSessionHasNoErrors();

    $room = Room::firstOrFail();
    expect($room->capacity)->toBe(24);

    $this->delete(route('rooms.destroy', $room));
    expect(Room::count())->toBe(0);
});

test('a room with students cannot be deleted', function () {
    $room = Room::factory()->create();
    Student::factory()->male()->create(['room_id' => $room->id]);

    $this->delete(route('rooms.destroy', $room));

    expect(Room::count())->toBe(1);
});

test('the database seeder creates sample pondok data', function () {
    $this->seed(DatabaseSeeder::class);

    expect(Student::count())->toBe(84)
        ->and(Classroom::count())->toBe(7)
        ->and(Room::count())->toBe(9)
        ->and(AcademicYear::current())->not->toBeNull();
});
