<?php

use App\Models\PondokProfile;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

test('admins can view the pondok profile', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('pondok-profile.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('settings/Pondok')
            ->where('profile.name', config('app.name'))
        );
});

test('ustadz and wali cannot open the pondok profile', function () {
    $this->actingAs(User::factory()->ustadz()->create())
        ->get(route('pondok-profile.edit'))->assertForbidden();
});

test('admins can update the pondok profile and logo', function () {
    Storage::fake('public');

    $this->actingAs(User::factory()->create())
        ->put(route('pondok-profile.update'), [
            'name' => 'Pondok Pesantren Al-Hikmah',
            'short_name' => 'PP Al-Hikmah',
            'city' => 'Kediri',
            'founded_year' => 1985,
            'website' => 'www.alhikmah.id',
            'logo' => UploadedFile::fake()->image('logo.png'),
        ])
        ->assertRedirect(route('pondok-profile.edit'))
        ->assertSessionHasNoErrors();

    $profile = PondokProfile::current();
    expect($profile->short_name)->toBe('PP Al-Hikmah')
        ->and($profile->founded_year)->toBe(1985)
        ->and($profile->website)->toBe('https://www.alhikmah.id');
    Storage::disk('public')->assertExists($profile->logo_path);

    // Nama pondok dibagikan ke semua halaman.
    $this->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('pondok.shortName', 'PP Al-Hikmah')
            ->where('pondok.city', 'Kediri')
        );
});

test('removing the logo deletes the file', function () {
    Storage::fake('public');
    $profile = PondokProfile::current();
    $profile->logo_path = UploadedFile::fake()->image('logo.png')->store('pondok', 'public');
    $profile->save();

    $this->actingAs(User::factory()->create())
        ->put(route('pondok-profile.update'), ['name' => 'PP Al-Hikmah', 'remove_logo' => '1'])
        ->assertSessionHasNoErrors();

    Storage::disk('public')->assertMissing($profile->logo_path);
    expect(PondokProfile::current()->logo_path)->toBeNull();
});
