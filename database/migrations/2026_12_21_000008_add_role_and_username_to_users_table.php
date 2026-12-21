<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 50)->nullable()->unique()->after('name');
            // Hak akses terendah sebagai bawaan; admin harus diberi secara sengaja.
            $table->string('role', 20)->default('wali')->index()->after('username');
            $table->string('email')->nullable()->change();
        });

        // Akun yang sudah ada sebelum ada role adalah pemilik aplikasi.
        DB::table('users')->update(['role' => 'superadmin']);

        Schema::table('staff', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->unique()->after('id')->constrained()->nullOnDelete();
        });

        Schema::table('guardians', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->unique()->after('id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('guardians', fn (Blueprint $table) => $table->dropConstrainedForeignId('user_id'));
        Schema::table('staff', fn (Blueprint $table) => $table->dropConstrainedForeignId('user_id'));

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['username', 'role']);
        });
    }
};
