<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Finance\PocketMoneyController;
use App\Http\Controllers\Finance\TopupController;
use App\Http\Controllers\Guardian\PortalController;
use App\Http\Controllers\Master\AcademicYearController;
use App\Http\Controllers\Master\ClassroomController;
use App\Http\Controllers\Master\RoomController;
use App\Http\Controllers\PondokProfileController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\StudyCircleController;
use App\Http\Controllers\Ustadz\AttendanceController;
use App\Http\Controllers\Ustadz\HomeController;
use App\Http\Controllers\Ustadz\RecitationController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    // Mengarahkan tiap role ke halaman utamanya.
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    // Bukti transfer top up (admin & wali santri ybs; dicek di controller).
    Route::get('keuangan/bukti-top-up/{topup}', [TopupController::class, 'proof'])->name('pocket-money.topups.proof');

    /*
    |--------------------------------------------------------------------------
    | Panel admin (superadmin & admin)
    |--------------------------------------------------------------------------
    */
    Route::middleware('role:superadmin,admin')->group(function () {
        Route::resource('santri', StudentController::class)
            ->except('show')
            ->parameters(['santri' => 'student'])
            ->names('students');

        Route::resource('pegawai', StaffController::class)
            ->except('show')
            ->parameters(['pegawai' => 'staff'])
            ->names('staff');

        Route::resource('kelas', ClassroomController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['kelas' => 'classroom'])
            ->names('classrooms');

        Route::resource('kamar', RoomController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['kamar' => 'room'])
            ->names('rooms');

        Route::resource('pengajian', StudyCircleController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['pengajian' => 'study_circle'])
            ->names('study-circles');

        // Menu Pengaturan: tahun ajaran.
        Route::prefix('pengaturan')->group(function () {
            Route::get('profil-pondok', [PondokProfileController::class, 'edit'])->name('pondok-profile.edit');
            Route::put('profil-pondok', [PondokProfileController::class, 'update'])->name('pondok-profile.update');
            Route::resource('tahun-ajaran', AcademicYearController::class)
                ->only(['index', 'store', 'update', 'destroy'])
                ->parameters(['tahun-ajaran' => 'academic_year'])
                ->names('academic-years');
            Route::post('tahun-ajaran/{academic_year}/aktifkan', [AcademicYearController::class, 'activate'])
                ->name('academic-years.activate');
        });

        // Keuangan: uang saku santri
        Route::prefix('keuangan/uang-saku')->name('pocket-money.')->group(function () {
            Route::get('/', [PocketMoneyController::class, 'index'])->name('index');
            Route::get('konfirmasi', [TopupController::class, 'index'])->name('topups.index');
            Route::post('konfirmasi/{topup}/terima', [TopupController::class, 'approve'])->name('topups.approve');
            Route::post('konfirmasi/{topup}/tolak', [TopupController::class, 'reject'])->name('topups.reject');
            Route::get('santri/{student}', [PocketMoneyController::class, 'show'])->name('show');
            Route::post('santri/{student}/ambil', [PocketMoneyController::class, 'withdraw'])->name('withdraw');
            Route::post('santri/{student}/setor', [PocketMoneyController::class, 'deposit'])->name('deposit');
        });

        // Modul yang belum dibangun: sementara menampilkan halaman "segera hadir".
        $modules = [
            'psb' => 'Penerimaan Santri (PSB)',
            'madin' => 'Madrasah Diniyah',
            'setoran' => "Setoran Al-Qur'an",
            'asrama' => 'Asrama & Perizinan',
            'kedisiplinan' => 'Pelanggaran & Prestasi',
            'laporan' => 'Laporan',
        ];

        foreach ($modules as $slug => $title) {
            Route::inertia($slug, 'ComingSoon', ['title' => $title])->name("{$slug}.index");
        }
    });

    /*
    |--------------------------------------------------------------------------
    | Aplikasi ustadz
    |--------------------------------------------------------------------------
    */
    Route::middleware('role:ustadz')->prefix('ustadz')->name('ustadz.')->group(function () {
        Route::get('/', HomeController::class)->name('home');
        Route::get('absen/{study_circle}', [AttendanceController::class, 'edit'])->name('attendance.edit');
        Route::put('absen/{study_circle}', [AttendanceController::class, 'update'])->name('attendance.update');
        Route::get('setoran/{study_circle}', [RecitationController::class, 'create'])->name('recitations.create');
        Route::post('setoran/{study_circle}', [RecitationController::class, 'store'])->name('recitations.store');
    });

    /*
    |--------------------------------------------------------------------------
    | Portal wali santri
    |--------------------------------------------------------------------------
    */
    Route::middleware('role:wali')->prefix('wali')->name('wali.')->group(function () {
        Route::get('/', [PortalController::class, 'home'])->name('home');
        Route::get('diniyah', [PortalController::class, 'diniyah'])->name('diniyah');
        Route::get('keuangan', [PortalController::class, 'finance'])->name('finance');
        Route::get('keuangan/top-up', [PortalController::class, 'topupForm'])->name('topup');
        Route::get('keuangan/riwayat', [PortalController::class, 'financeHistory'])->name('finance-history');
        Route::get('kabar', [PortalController::class, 'notifications'])->name('notifications');
        Route::get('profil', [PortalController::class, 'profile'])->name('profile');
        Route::post('keuangan/top-up', [PortalController::class, 'storeTopup'])->name('topups.store');
    });
});

require __DIR__.'/settings.php';
