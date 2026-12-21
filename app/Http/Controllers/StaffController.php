<?php

namespace App\Http\Controllers;

use App\Actions\SyncLoginAccount;
use App\Enums\Gender;
use App\Enums\StaffRole;
use App\Enums\UserRole;
use App\Http\Requests\StaffRequest;
use App\Models\Staff;
use App\Support\EnumOptions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class StaffController extends Controller
{
    public function __construct(private readonly SyncLoginAccount $accounts) {}

    public function index(Request $request): Response
    {
        $filters = [
            'q' => (string) $request->string('q'),
            'role' => (string) $request->string('role'),
            'active' => (string) $request->string('active', '1'),
        ];

        $staff = Staff::query()
            ->with('user:id,username,role')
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
                'username' => $s->user?->username,
                'accessLabel' => $s->user?->role->label(),
            ]);

        return Inertia::render('staff/Index', [
            'staff' => $staff,
            'filters' => $filters,
            'options' => ['roles' => EnumOptions::for(StaffRole::class)],
        ]);
    }

    public function create(Request $request): Response
    {
        return Inertia::render('staff/Form', [
            'staff' => null,
            'options' => $this->formOptions($request),
        ]);
    }

    public function store(StaffRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request) {
            $staff = new Staff($request->staffData());
            $this->syncAccount($request, $staff);
            $staff->save();
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Data berhasil ditambahkan.']);

        return to_route('staff.index');
    }

    public function edit(Request $request, Staff $staff): Response
    {
        $staff->load('user');

        return Inertia::render('staff/Form', [
            'staff' => [
                ...$staff->only(['id', 'nip', 'name', 'position', 'phone', 'address', 'is_active']),
                'gender' => $staff->gender->value,
                'role' => $staff->role->value,
                'joined_on' => $staff->joined_on?->toDateString(),
                'username' => $staff->user?->username,
                'access_role' => $staff->user?->role->value,
                'has_account' => (bool) $staff->user_id,
                'is_superadmin' => $staff->user?->role === UserRole::Superadmin,
            ],
            'options' => $this->formOptions($request, $staff),
        ]);
    }

    public function update(StaffRequest $request, Staff $staff): RedirectResponse
    {
        DB::transaction(function () use ($request, $staff) {
            $staff->fill($request->staffData());
            $this->syncAccount($request, $staff);
            $staff->save();
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Data diperbarui.']);

        return to_route('staff.index');
    }

    public function destroy(Staff $staff): RedirectResponse
    {
        if ($staff->user?->role === UserRole::Superadmin) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'Data milik akun superadmin tidak bisa dihapus.']);

            return back();
        }

        DB::transaction(function () use ($staff) {
            $user = $staff->user;
            $staff->delete();
            $user?->delete();
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$staff->name} dihapus."]);

        return back();
    }

    private function syncAccount(StaffRequest $request, Staff $staff): void
    {
        // Akun superadmin hanya bisa diubah oleh superadmin sendiri.
        if ($staff->user?->role === UserRole::Superadmin && $request->user()?->role !== UserRole::Superadmin) {
            return;
        }

        $role = UserRole::tryFrom((string) $request->validated('access_role')) ?? UserRole::Ustadz;

        $account = $this->accounts->handle(
            $staff->user,
            $staff->name,
            $request->validated('username'),
            $request->validated('password'),
            $role,
        );

        $staff->user_id = $account?->id;
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(Request $request, ?Staff $staff = null): array
    {
        $roles = [UserRole::Ustadz];

        if ($request->user()?->role === UserRole::Superadmin || $staff?->user?->role === UserRole::Admin) {
            $roles[] = UserRole::Admin;
        }

        return [
            'genders' => EnumOptions::for(Gender::class),
            'roles' => EnumOptions::for(StaffRole::class),
            'accessRoles' => array_map(fn (UserRole $r) => ['value' => $r->value, 'label' => $r->label()], $roles),
            'canAssignAdmin' => $request->user()?->role === UserRole::Superadmin,
        ];
    }
}
