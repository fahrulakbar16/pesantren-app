<?php

namespace App\Http\Controllers;

use App\Http\Requests\PondokProfileRequest;
use App\Models\PondokProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class PondokProfileController extends Controller
{
    public function edit(): Response
    {
        $profile = PondokProfile::current();

        return Inertia::render('settings/Pondok', [
            'profile' => [
                ...$profile->only([
                    'name', 'short_name', 'tagline', 'nspp', 'leader_name', 'founded_year',
                    'address', 'village', 'district', 'city', 'province', 'postal_code',
                    'phone', 'email', 'website', 'bank_name', 'bank_account_number', 'bank_account_name',
                ]),
                'logo_url' => $profile->logo_url,
            ],
        ]);
    }

    public function update(PondokProfileRequest $request): RedirectResponse
    {
        $profile = PondokProfile::current();
        $old = $profile->logo_path;

        $profile->fill($request->profileData());

        if ($request->hasFile('logo')) {
            $path = $request->file('logo')?->store('pondok', 'public');

            if (! is_string($path)) {
                throw ValidationException::withMessages(['logo' => 'Logo gagal disimpan. Silakan coba lagi.']);
            }

            $profile->logo_path = $path;
        } elseif ($request->boolean('remove_logo')) {
            $profile->logo_path = null;
        }

        $profile->save();

        if ($old && $old !== $profile->logo_path) {
            Storage::disk('public')->delete($old);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Profil pondok disimpan.']);

        return to_route('pondok-profile.edit');
    }
}
