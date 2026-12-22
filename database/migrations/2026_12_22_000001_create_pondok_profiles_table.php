<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Profil (identitas) pondok: satu baris saja.
     */
    public function up(): void
    {
        Schema::create('pondok_profiles', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('short_name', 50)->nullable();
            $table->string('tagline', 150)->nullable();
            $table->string('nspp', 30)->nullable();
            $table->string('leader_name', 150)->nullable();
            $table->unsignedSmallInteger('founded_year')->nullable();
            $table->text('address')->nullable();
            $table->string('village', 100)->nullable();
            $table->string('district', 100)->nullable();
            $table->string('city', 100)->nullable();
            $table->string('province', 100)->nullable();
            $table->string('postal_code', 10)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('email')->nullable();
            $table->string('website')->nullable();
            $table->string('logo_path')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pondok_profiles');
    }
};
