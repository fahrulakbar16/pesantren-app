<?php

use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    // Modul yang belum dibangun: sementara menampilkan halaman "segera hadir".
    $modules = [
        'psb' => 'Penerimaan Santri (PSB)',
        'santri' => 'Data Santri',
        'pegawai' => 'Ustadz & Pegawai',
        'madin' => 'Madrasah Diniyah',
        'pengajian' => 'Pengajian Kitab',
        'setoran' => "Setoran Al-Qur'an",
        'asrama' => 'Asrama & Perizinan',
        'kedisiplinan' => 'Pelanggaran & Prestasi',
        'keuangan' => 'Keuangan',
        'laporan' => 'Laporan',
    ];

    foreach ($modules as $slug => $title) {
        Route::inertia($slug, 'ComingSoon', ['title' => $title])->name("{$slug}.index");
    }
});

require __DIR__.'/settings.php';
