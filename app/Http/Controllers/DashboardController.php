<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\PocketMoneyTopup;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Show the admin dashboard.
     *
     * Semua angka di bawah masih data contoh. Ganti dengan query ke
     * model (Santri, Tagihan, Absensi, dst.) setelah modulnya dibuat.
     */
    public function __invoke(Request $request): Response|RedirectResponse
    {
        $user = $request->user();

        if ($user->role === UserRole::Ustadz) {
            return to_route('ustadz.home');
        }

        if ($user->role === UserRole::Guardian) {
            return to_route('wali.home');
        }

        return Inertia::render('Dashboard', [
            'isSampleData' => true,
            'academicYears' => ['2026/2027 · Ganjil', '2025/2026 · Genap'],
            'stats' => [
                'activeStudents' => ['total' => 842, 'male' => 451, 'female' => 391],
                'billing' => ['month' => 'Desember', 'amount' => 'Rp 312,4 jt', 'paidPercent' => 78],
                'attendance' => ['percent' => 91, 'absent' => 76],
                'permissions' => ['total' => 14, 'home' => 9, 'out' => 5],
            ],
            'payments' => [
                ['month' => 'Jul', 'percent' => 92],
                ['month' => 'Agu', 'percent' => 88],
                ['month' => 'Sep', 'percent' => 85],
                ['month' => 'Okt', 'percent' => 90],
                ['month' => 'Nov', 'percent' => 83],
                ['month' => 'Des', 'percent' => 78],
            ],
            'actions' => [
                ['label' => 'Izin menunggu persetujuan', 'count' => 5, 'tone' => 'warning', 'href' => route('asrama.index', absolute: false)],
                // Data asli: top up uang saku yang menunggu konfirmasi.
                ['label' => 'Top up uang saku menunggu konfirmasi', 'count' => PocketMoneyTopup::query()->pending()->count(), 'tone' => 'danger', 'href' => route('pocket-money.topups.index', absolute: false)],
                ['label' => 'Pendaftar PSB baru', 'count' => 18, 'tone' => 'success', 'href' => route('psb.index', absolute: false)],
                ['label' => 'Pelanggaran baru minggu ini', 'count' => 7, 'tone' => 'neutral', 'href' => route('kedisiplinan.index', absolute: false)],
            ],
            'sessions' => [
                ['name' => 'Fathul Qorib', 'method' => 'Bandongan', 'class' => 'Wustho 1', 'teacher' => 'Ust. Hamdan', 'present' => 46, 'total' => 48],
                ['name' => 'Alfiyah Ibnu Malik', 'method' => 'Bandongan', 'class' => 'Ulya', 'teacher' => "Ust. Ma'ruf", 'present' => 38, 'total' => 40],
                ['name' => "Setoran Al-Qur'an", 'method' => 'Bin nadzor', 'class' => 'Ula 2', 'teacher' => 'Ust. Zainal', 'present' => 22, 'total' => 25],
                ['name' => "Ta'limul Muta'allim", 'method' => 'Bandongan', 'class' => 'Semua santri', 'teacher' => 'Ust. Hamdan', 'present' => 790, 'total' => 842],
            ],
        ]);
    }
}
