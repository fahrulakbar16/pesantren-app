<?php

use App\Enums\Gender;
use App\Enums\StudentStatus;
use App\Models\Classroom;
use App\Models\Guardian;
use App\Models\Room;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

function studentPayload(array $overrides = []): array
{
    return array_merge([
        'nis' => '2026.0001',
        'name' => 'Ahmad Fauzi',
        'gender' => 'L',
        'status' => 'aktif',
        'guardian_name' => 'Bpk. Mahmud',
        'guardian_relationship' => 'ayah',
        'guardian_phone' => '0812-0000-1120',
    ], $overrides);
}

test('guests cannot see the student list', function () {
    auth()->logout();

    $this->get(route('students.index'))->assertRedirect(route('login'));
});

test('student list shows active students by default with gender counts', function () {
    Student::factory()->male()->count(3)->create();
    Student::factory()->female()->count(2)->create();
    Student::factory()->male()->create(['status' => StudentStatus::Alumni]);

    $this->get(route('students.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('students/Index')
            ->has('students.data', 5)
            ->where('counts', ['all' => 5, 'L' => 3, 'P' => 2])
        );
});

test('student list can be filtered by gender, room, and search term', function () {
    $room = Room::factory()->create();
    $target = Student::factory()->male()->create(['name' => 'Yusuf Hidayat', 'room_id' => $room->id]);
    Student::factory()->male()->create(['name' => 'Ilham Akbar']);
    Student::factory()->female()->create(['name' => 'Siti Yusufa']);

    $this->get(route('students.index', ['gender' => 'L', 'q' => 'yusuf']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('students.data', 1)
            ->where('students.data.0.id', $target->id)
        );

    $this->get(route('students.index', ['room' => $room->id]))
        ->assertInertia(fn (Assert $page) => $page->has('students.data', 1));
});

test('students can be found by guardian name', function () {
    $guardian = Guardian::factory()->create(['name' => 'Bpk. Syamsul']);
    Student::factory()->create(['guardian_id' => $guardian->id]);
    Student::factory()->create();

    $this->get(route('students.index', ['q' => 'syamsul']))
        ->assertInertia(fn (Assert $page) => $page->has('students.data', 1));
});

test('a student can be created together with a guardian', function () {
    $classroom = Classroom::factory()->create();
    $room = Room::factory()->create(['gender' => Gender::Male]);

    $this->post(route('students.store'), studentPayload([
        'classroom_id' => $classroom->id,
        'room_id' => $room->id,
    ]))->assertRedirect(route('students.index'));

    $student = Student::where('nis', '2026.0001')->firstOrFail();

    expect($student->name)->toBe('Ahmad Fauzi')
        ->and($student->classroom_id)->toBe($classroom->id)
        ->and($student->room_id)->toBe($room->id)
        ->and($student->guardian->name)->toBe('Bpk. Mahmud');
});

test('siblings share the guardian when the phone number matches', function () {
    $this->post(route('students.store'), studentPayload());
    $this->post(route('students.store'), studentPayload([
        'nis' => '2026.0002',
        'name' => 'Aisyah',
        'gender' => 'P',
    ]));

    expect(Guardian::count())->toBe(1)
        ->and(Guardian::first()->students)->toHaveCount(2);
});

test('a student cannot be placed in a room for the other gender', function () {
    $room = Room::factory()->female()->create();

    $this->post(route('students.store'), studentPayload(['room_id' => $room->id]))
        ->assertSessionHasErrors('room_id');

    expect(Student::count())->toBe(0);
});

test('nis must be unique', function () {
    Student::factory()->create(['nis' => '2026.0001']);

    $this->post(route('students.store'), studentPayload())
        ->assertSessionHasErrors('nis');
});

test('a student can be updated without changing their nis', function () {
    $student = Student::factory()->male()->create(['nis' => '2026.0001']);

    $this->put(route('students.update', $student), studentPayload([
        'name' => 'Ahmad Fauzi Rahman',
        'status' => 'cuti',
    ]))->assertRedirect(route('students.index'));

    $student->refresh();

    expect($student->name)->toBe('Ahmad Fauzi Rahman')
        ->and($student->status)->toBe(StudentStatus::Leave);
});

test('the edit page shows the student and guardian data', function () {
    $student = Student::factory()->create();

    $this->get(route('students.edit', $student))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('students/Form')
            ->where('student.nis', $student->nis)
            ->where('student.guardian_name', $student->guardian->name)
        );
});

test('a student can be deleted', function () {
    $student = Student::factory()->create();

    $this->delete(route('students.destroy', $student))->assertRedirect();

    expect(Student::count())->toBe(0);
});

test('a student can be created with a photo', function () {
    Storage::fake('public');

    $this->post(route('students.store'), studentPayload([
        'photo' => UploadedFile::fake()->image('foto.jpg', 300, 400),
    ]))->assertRedirect(route('students.index'));

    $student = Student::firstOrFail();

    expect($student->photo_path)->toStartWith('students/')
        ->and($student->photo_url)->not->toBeNull();
    Storage::disk('public')->assertExists($student->photo_path);
});

test('photo must be an image no larger than 2 MB', function () {
    Storage::fake('public');

    $this->post(route('students.store'), studentPayload([
        'photo' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
    ]))->assertSessionHasErrors('photo');

    $this->post(route('students.store'), studentPayload([
        'photo' => UploadedFile::fake()->image('besar.jpg')->size(3000),
    ]))->assertSessionHasErrors('photo');
});

test('replacing a photo deletes the old file', function () {
    Storage::fake('public');
    $student = Student::factory()->male()->create([
        'nis' => '2026.0001',
        'photo_path' => UploadedFile::fake()->image('lama.jpg')->store('students', 'public'),
    ]);
    $old = $student->photo_path;

    $this->put(route('students.update', $student), studentPayload([
        'photo' => UploadedFile::fake()->image('baru.jpg'),
    ]))->assertRedirect(route('students.index'));

    $student->refresh();

    expect($student->photo_path)->not->toBe($old);
    Storage::disk('public')->assertMissing($old);
    Storage::disk('public')->assertExists($student->photo_path);
});

test('a photo can be removed', function () {
    Storage::fake('public');
    $path = UploadedFile::fake()->image('foto.jpg')->store('students', 'public');
    $student = Student::factory()->male()->create(['nis' => '2026.0001', 'photo_path' => $path]);

    $this->put(route('students.update', $student), studentPayload(['remove_photo' => '1']))
        ->assertRedirect(route('students.index'));

    expect($student->refresh()->photo_path)->toBeNull();
    Storage::disk('public')->assertMissing($path);
});

test('updating without a new photo keeps the existing one', function () {
    Storage::fake('public');
    $path = UploadedFile::fake()->image('foto.jpg')->store('students', 'public');
    $student = Student::factory()->male()->create(['nis' => '2026.0001', 'photo_path' => $path]);

    $this->put(route('students.update', $student), studentPayload(['remove_photo' => '0']));

    expect($student->refresh()->photo_path)->toBe($path);
    Storage::disk('public')->assertExists($path);
});

test('deleting a student deletes their photo', function () {
    Storage::fake('public');
    $path = UploadedFile::fake()->image('foto.jpg')->store('students', 'public');
    $student = Student::factory()->create(['photo_path' => $path]);

    $this->delete(route('students.destroy', $student));

    Storage::disk('public')->assertMissing($path);
});
