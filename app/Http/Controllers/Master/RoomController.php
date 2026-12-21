<?php

namespace App\Http\Controllers\Master;

use App\Enums\Gender;
use App\Http\Controllers\Controller;
use App\Http\Requests\RoomRequest;
use App\Models\Room;
use App\Models\Staff;
use App\Support\EnumOptions;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class RoomController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('master/Rooms', [
            'rooms' => Room::query()
                ->with('supervisor:id,name')
                ->withCount(['students' => fn ($q) => $q->where('status', 'aktif')])
                ->orderBy('gender')
                ->orderBy('name')
                ->get()
                ->map(fn (Room $r) => [
                    'id' => $r->id,
                    'name' => $r->name,
                    'building' => $r->building,
                    'gender' => $r->gender->value,
                    'genderLabel' => $r->gender->studentLabel(),
                    'capacity' => $r->capacity,
                    'supervisor_staff_id' => $r->supervisor_staff_id,
                    'supervisor' => $r->supervisor?->name,
                    'studentsCount' => $r->students_count,
                ]),
            'options' => [
                'genders' => EnumOptions::for(Gender::class, 'studentLabel'),
                'staff' => Staff::query()->active()->orderBy('name')->get(['id', 'name']),
            ],
        ]);
    }

    public function store(RoomRequest $request): RedirectResponse
    {
        Room::create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Kamar ditambahkan.']);

        return back();
    }

    public function update(RoomRequest $request, Room $room): RedirectResponse
    {
        $room->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Kamar diperbarui.']);

        return back();
    }

    public function destroy(Room $room): RedirectResponse
    {
        if ($room->students()->exists()) {
            Inertia::flash('toast', ['type' => 'error', 'message' => "Kamar {$room->name} masih dihuni santri. Pindahkan santrinya dulu."]);

            return back();
        }

        $room->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Kamar dihapus.']);

        return back();
    }
}
