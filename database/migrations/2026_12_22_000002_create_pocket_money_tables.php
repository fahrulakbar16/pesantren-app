<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Uang saku santri: saldo, pengajuan top up dari wali, dan buku kas
     * (riwayat uang masuk & keluar).
     */
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            // Saldo disimpan juga di sini agar daftar saldo cepat; sumber
            // kebenarannya tetap buku kas (pocket_money_transactions).
            $table->unsignedBigInteger('pocket_balance')->default(0)->after('status');
        });

        Schema::table('pondok_profiles', function (Blueprint $table) {
            $table->string('bank_name', 100)->nullable()->after('website');
            $table->string('bank_account_number', 50)->nullable()->after('bank_name');
            $table->string('bank_account_name', 150)->nullable()->after('bank_account_number');
        });

        Schema::create('pocket_money_topups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedBigInteger('amount');
            $table->date('transfer_date');
            $table->string('sender_name', 150);
            $table->string('proof_path')->nullable();
            $table->string('note', 255)->nullable();
            $table->string('status', 20)->default('menunggu')->index();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('rejection_reason', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('pocket_money_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20);
            $table->unsignedBigInteger('amount');
            $table->unsignedBigInteger('balance_after');
            $table->string('description', 255)->nullable();
            $table->foreignId('topup_id')->nullable()->constrained('pocket_money_topups')->nullOnDelete();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['student_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pocket_money_transactions');
        Schema::dropIfExists('pocket_money_topups');

        Schema::table('pondok_profiles', function (Blueprint $table) {
            $table->dropColumn(['bank_name', 'bank_account_number', 'bank_account_name']);
        });

        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn('pocket_balance');
        });
    }
};
