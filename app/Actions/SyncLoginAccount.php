<?php

namespace App\Actions;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * Membuat, memperbarui, atau mencabut akun login milik
 * data pegawai/ustadz atau wali santri.
 */
class SyncLoginAccount
{
    /**
     * @param  User|null  $existing  akun yang sudah terhubung (jika ada)
     * @param  string|null  $username  kosong = akun dicabut
     * @param  string|null  $password  kosong = password tidak diubah
     * @return User|null akun yang terhubung setelah disinkronkan
     */
    public function handle(?User $existing, string $name, ?string $username, ?string $password, UserRole $role): ?User
    {
        $username = $username !== null ? Str::lower(trim($username)) : '';

        if ($username === '') {
            // Superadmin tidak boleh terhapus lewat form data.
            if ($existing && $existing->role !== UserRole::Superadmin) {
                $existing->delete();

                return null;
            }

            return $existing;
        }

        $user = $existing ?? new User;
        $user->name = $name;
        $user->username = $username;

        if ($user->role !== UserRole::Superadmin) {
            $user->role = $role;
        }

        if (filled($password)) {
            $user->password = $password;
        }

        if (! $user->exists) {
            // Akun dibuat admin, jadi tidak perlu verifikasi email.
            $user->forceFill(['email_verified_at' => now()]);
        }

        $user->save();

        return $user;
    }
}
