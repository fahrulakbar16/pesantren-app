<?php

namespace App\Http\Controllers;

use App\Enums\Gender;
use App\Enums\StaffRole;
use App\Http\Requests\StaffRequest;
use App\Models\Staff;
use App\Support\EnumOptions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class StaffController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = [
            'q' => (string) $request->string('q'),
            'role' => (string) $request->string('role'),
            'active' => (string) $request->string('active', '1'),
        ];

        $staff = Staff::query()
            ->when(trim($filters['q']) !== '', function (Builder $q) use ($filters) {
                $like = '%'.str_replace(['%', '_'], ['\%', '\_'], trim($filters['q'])).'%';
                $q->where(fn (Builder $q) => $q->where('name', 'like', $like)
                    ->orWhere('nip', 'like', $like)
                    ->orWhere('position', 'like', $like));
            })
            ->when($filters['role'], fn (Builder $q, string $role) => $q->where('role', $role))
            ->when($filters['active'] !== 'semua', fn (Builder $q) => $q->where('is_active', $filters['active'] === '1'))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Staff $s) => [
                'id' => $s->id,
                'nip' => $s->nip,
                'name' => $s->name,
                'gender' => $s->gender->value,
                'role' => $s->role->value,
                'roleLabel' => $s->role->label(),
                'position' => $s->position,
                'phone' => $s->phone,
                'is_active' => $s->is_active,
            ]);

        return Inertia::render('staff/Index', [
            'staff' => $staff,
            'filters' => $filters,
            'options' => ['roles' => EnumOptions::for(StaffRole::class)],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('staff/Form', [
            'staff' => null,
            'options' => $this->formOptions(),
        ]);
    }

    public function store(StaffRequest $request): RedirectResponse
    {
        Staff::create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Data berhasil ditambahkan.']);

        return to_route('staff.index');
    }

    public function edit(Staff $staff): Response
    {
        return Inertia::render('staff/Form', [
            'staff' => [
                ...$staff->only(['id', 'nip', 'name', 'position', 'phone', 'address', 'is_active']),
                'gender' => $staff->gender->value,
                'role' => $staff->role->value,
                'joined_on' => $staff->joined_on?->toDateString(),
            ],
            'options' => $this->formOptions(),
        ]);
    }

    public function update(StaffRequest $request, Staff $staff): RedirectResponse
    {
        $staff->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Data diperbarui.']);

        return to_route('staff.index');
    }

    public function destroy(Staff $staff): RedirectResponse
    {
        $staff->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$staff->name} dihapus."]);

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(): array
    {
        return [
            'genders' => EnumOptions::for(Gender::class),
            'roles' => EnumOptions::for(StaffRole::class),
        ];
    }
}
