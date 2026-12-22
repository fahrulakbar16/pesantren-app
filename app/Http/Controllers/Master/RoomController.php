<?php

namespace App\Http\Controllers\Master;

use App\Enums\Gender;
use App\Http\Controllers\Controller;
use App\Http\Requests\RoomRequest;
use App\Models\Room;
use App\Models\Staff;
use App\Support\EnumOptions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class RoomController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = [
            'q' => (string) $request->string('q'),
            'gender' => in_array($request->input('gender'), ['L', 'P'], true) ? $request->input('gender') : '',
        ];

        $rooms = Room::query()
            ->with('supervisor:id,name')
            ->withCount(['students' => fn ($q) => $q->where('status', 'aktif')])
            ->when(trim($filters['q']) !== '', function (Builder $q) use ($filters) {
                $like = '%'.str_replace(['%', '_'], ['\%', '\_'], trim($filters['q'])).'%';
                $q->where(fn (Builder $q) => $q->where('name', 'like', $like)
                    ->orWhere('building', 'like', $like)
                    ->orWhereHas('supervisor', fn (Builder $s) => $s->where('name', 'like', $like)));
            })
            ->when($filters['gender'], fn (Builder $q, string $gender) => $q->where('gender', $gender))
            ->orderBy('gender')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Room $r) => [
                'id' => $r->id,
                'name' => $r->name,
                'building' => $r->building,
                'gender' => $r->gender->value,
                'genderLabel' => $r->gender->studentLabel(),
                'capacity' => $r->capacity,
                'supervisor_staff_id' => $r->supervisor_staff_id,
                'supervisor' => $r->supervisor?->name,
                'studentsCount' => $r->students_count,
            ]);

        return Inertia::render('master/Rooms', [
            'rooms' => $rooms,
            'filters' => $filters,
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
