<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Master\AcademicYearController;
use App\Http\Controllers\Master\ClassroomController;
use App\Http\Controllers\Master\RoomController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\StudentController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::resource('santri', StudentController::class)
        ->except('show')
        ->parameters(['santri' => 'student'])
        ->names('students');

    Route::resource('pegawai', StaffController::class)
        ->except('show')
        ->parameters(['pegawai' => 'staff'])
        ->names('staff');

    // Data master (menu Pengaturan): tahun ajaran, kelas, kamar.
    Route::prefix('pengaturan')->group(function () {
        Route::resource('tahun-ajaran', AcademicYearController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['tahun-ajaran' => 'academic_year'])
            ->names('academic-years');
        Route::post('tahun-ajaran/{academic_year}/aktifkan', [AcademicYearController::class, 'activate'])
            ->name('academic-years.activate');

        Route::resource('kelas', ClassroomController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['kelas' => 'classroom'])
            ->names('classrooms');

        Route::resource('kamar', RoomController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['kamar' => 'room'])
            ->names('rooms');
    });

    // Modul yang belum dibangun: sementara menampilkan halaman "segera hadir".
    $modules = [
        'psb' => 'Penerimaan Santri (PSB)',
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
