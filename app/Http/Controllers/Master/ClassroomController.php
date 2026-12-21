<?php

namespace App\Http\Controllers\Master;

use App\Enums\ClassLevel;
use App\Http\Controllers\Controller;
use App\Http\Requests\ClassroomRequest;
use App\Models\Classroom;
use App\Models\Staff;
use App\Support\EnumOptions;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ClassroomController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('master/Classrooms', [
            'classrooms' => Classroom::query()
                ->with('homeroomTeacher:id,name')
                ->withCount(['students' => fn ($q) => $q->where('status', 'aktif')])
                ->orderBy('name')
                ->get()
                ->map(fn (Classroom $c) => [
                    'id' => $c->id,
                    'name' => $c->name,
                    'level' => $c->level->value,
                    'levelLabel' => $c->level->label(),
                    'homeroom_staff_id' => $c->homeroom_staff_id,
                    'homeroomTeacher' => $c->homeroomTeacher?->name,
                    'studentsCount' => $c->students_count,
                ]),
            'options' => [
                'levels' => EnumOptions::for(ClassLevel::class),
                'teachers' => Staff::query()->active()->orderBy('name')->get(['id', 'name']),
            ],
        ]);
    }

    public function store(ClassroomRequest $request): RedirectResponse
    {
        Classroom::create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Kelas ditambahkan.']);

        return back();
    }

    public function update(ClassroomRequest $request, Classroom $classroom): RedirectResponse
    {
        $classroom->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Kelas diperbarui.']);

        return back();
    }

    public function destroy(Classroom $classroom): RedirectResponse
    {
        if ($classroom->students()->exists()) {
            Inertia::flash('toast', ['type' => 'error', 'message' => "Kelas {$classroom->name} masih memiliki santri. Pindahkan santrinya dulu."]);

            return back();
        }

        $classroom->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Kelas dihapus.']);

        return back();
    }
}
