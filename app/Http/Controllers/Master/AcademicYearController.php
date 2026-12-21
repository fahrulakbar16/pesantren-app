<?php

namespace App\Http\Controllers\Master;

use App\Enums\Semester;
use App\Http\Controllers\Controller;
use App\Http\Requests\AcademicYearRequest;
use App\Models\AcademicYear;
use App\Support\EnumOptions;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class AcademicYearController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('master/AcademicYears', [
            'years' => AcademicYear::query()
                ->orderByDesc('name')
                ->orderByDesc('semester')
                ->get()
                ->map(fn (AcademicYear $y) => [
                    'id' => $y->id,
                    'name' => $y->name,
                    'semester' => $y->semester->value,
                    'semesterLabel' => $y->semester->label(),
                    'starts_on' => $y->starts_on?->toDateString(),
                    'ends_on' => $y->ends_on?->toDateString(),
                    'is_active' => $y->is_active,
                ]),
            'options' => ['semesters' => EnumOptions::for(Semester::class)],
        ]);
    }

    public function store(AcademicYearRequest $request): RedirectResponse
    {
        $year = AcademicYear::create($request->validated());

        if (! AcademicYear::query()->where('is_active', true)->exists()) {
            $year->activate();
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Tahun ajaran ditambahkan.']);

        return back();
    }

    public function update(AcademicYearRequest $request, AcademicYear $academicYear): RedirectResponse
    {
        $academicYear->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Tahun ajaran diperbarui.']);

        return back();
    }

    public function activate(AcademicYear $academicYear): RedirectResponse
    {
        $academicYear->activate();

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$academicYear->label} sekarang aktif."]);

        return back();
    }

    public function destroy(AcademicYear $academicYear): RedirectResponse
    {
        if ($academicYear->is_active) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'Tahun ajaran yang sedang aktif tidak bisa dihapus.']);

            return back();
        }

        $academicYear->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Tahun ajaran dihapus.']);

        return back();
    }
}
