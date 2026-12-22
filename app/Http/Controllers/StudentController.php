<?php

namespace App\Http\Controllers;

use App\Actions\SyncLoginAccount;
use App\Enums\ClassLevel;
use App\Enums\Gender;
use App\Enums\StudentStatus;
use App\Enums\UserRole;
use App\Http\Requests\StudentRequest;
use App\Models\Classroom;
use App\Models\Guardian;
use App\Models\Room;
use App\Models\Student;
use App\Support\EnumOptions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class StudentController extends Controller
{
    public function __construct(private readonly SyncLoginAccount $accounts) {}

    public function index(Request $request): Response
    {
        $filters = [
            'q' => (string) $request->string('q'),
            'gender' => in_array($request->input('gender'), ['L', 'P'], true) ? $request->input('gender') : '',
            'level' => (string) $request->string('level'),
            'classroom' => (string) $request->string('classroom'),
            'room' => (string) $request->string('room'),
            'status' => (string) $request->string('status', StudentStatus::Active->value),
        ];

        $byStatus = fn (Builder $q) => $q->when(
            $filters['status'] !== 'semua',
            fn (Builder $q) => $q->where('status', $filters['status']),
        );

        $students = Student::query()
            ->with(['guardian:id,name,phone', 'classroom:id,name', 'room:id,name'])
            ->tap($byStatus)
            ->search($filters['q'])
            ->when($filters['gender'], fn (Builder $q, string $g) => $q->where('gender', $g))
            ->when($filters['level'], fn (Builder $q, string $l) => $q->whereHas('classroom', fn (Builder $c) => $c->where('level', $l)))
            ->when($filters['classroom'], fn (Builder $q, string $id) => $q->where('classroom_id', $id))
            ->when($filters['room'], fn (Builder $q, string $id) => $q->where('room_id', $id))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Student $s) => [
                'id' => $s->id,
                'nis' => $s->nis,
                'name' => $s->name,
                'photo_url' => $s->photo_url,
                'gender' => $s->gender->value,
                'classroom' => $s->classroom?->name,
                'room' => $s->room?->name,
                'guardian' => $s->guardian ? ['name' => $s->guardian->name, 'phone' => $s->guardian->phone] : null,
                'status' => $s->status->value,
                'statusLabel' => $s->status->label(),
            ]);

        $genderCounts = Student::query()->tap($byStatus)
            ->selectRaw('gender, count(*) as total')
            ->groupBy('gender')
            ->pluck('total', 'gender');

        return Inertia::render('students/Index', [
            'students' => $students,
            'filters' => $filters,
            'counts' => [
                'all' => (int) $genderCounts->sum(),
                'L' => (int) ($genderCounts['L'] ?? 0),
                'P' => (int) ($genderCounts['P'] ?? 0),
            ],
            'options' => [
                'levels' => EnumOptions::for(ClassLevel::class),
                'statuses' => EnumOptions::for(StudentStatus::class),
                'classrooms' => Classroom::query()->orderBy('name')->get(['id', 'name', 'level']),
                'rooms' => Room::query()->orderBy('name')->get(['id', 'name', 'gender']),
            ],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('students/Form', [
            'student' => null,
            'options' => $this->formOptions(),
        ]);
    }

    public function store(StudentRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request) {
            $student = new Student($request->studentData());
            $student->guardian_id = $this->resolveGuardian($request, null)?->id;
            $student->photo_path = $request->hasFile('photo') ? $this->storePhoto($request) : null;
            $student->save();
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Santri berhasil ditambahkan.']);

        return to_route('students.index');
    }

    public function edit(Student $student): Response
    {
        $student->load('guardian.user');

        return Inertia::render('students/Form', [
            'student' => [
                'id' => $student->id,
                'nis' => $student->nis,
                'nisn' => $student->nisn,
                'name' => $student->name,
                'gender' => $student->gender->value,
                'birth_place' => $student->birth_place,
                'birth_date' => $student->birth_date?->toDateString(),
                'address' => $student->address,
                'photo_url' => $student->photo_url,
                'classroom_id' => $student->classroom_id,
                'room_id' => $student->room_id,
                'entry_date' => $student->entry_date?->toDateString(),
                'status' => $student->status->value,
                'guardian_name' => $student->guardian?->name,
                'guardian_relationship' => $student->guardian?->relationship,
                'guardian_phone' => $student->guardian?->phone,
                'guardian_occupation' => $student->guardian?->occupation,
                'guardian_address' => $student->guardian?->address,
                'guardian_username' => $student->guardian?->user?->username,
                'has_guardian_account' => (bool) $student->guardian?->user_id,
            ],
            'options' => $this->formOptions(),
        ]);
    }

    public function update(StudentRequest $request, Student $student): RedirectResponse
    {
        DB::transaction(function () use ($request, $student) {
            $student->fill($request->studentData());
            $student->guardian_id = $this->resolveGuardian($request, $student->guardian)?->id;
            $this->syncPhoto($request, $student);
            $student->save();
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Data santri diperbarui.']);

        return to_route('students.index');
    }

    public function destroy(Student $student): RedirectResponse
    {
        $student->delete();

        if ($student->photo_path) {
            Storage::disk('public')->delete($student->photo_path);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => "Santri {$student->name} dihapus."]);

        return back();
    }

    private function storePhoto(StudentRequest $request): string
    {
        $path = $request->file('photo')?->store('students', 'public');

        if (! is_string($path)) {
            throw ValidationException::withMessages(['photo' => 'Foto gagal disimpan. Silakan coba lagi.']);
        }

        return $path;
    }

    /**
     * Ganti atau hapus foto; file lama dibuang dari penyimpanan.
     */
    private function syncPhoto(StudentRequest $request, Student $student): void
    {
        $old = $student->photo_path;

        if ($request->hasFile('photo')) {
            $student->photo_path = $this->storePhoto($request);
        } elseif ($request->boolean('remove_photo')) {
            $student->photo_path = null;
        }

        if ($old && $old !== $student->photo_path) {
            DB::afterCommit(fn () => Storage::disk('public')->delete($old));
        }
    }

    /**
     * Wali dengan nomor HP yang sama dianggap orang yang sama
     * (misalnya kakak-adik di pondok), jadi data dan akunnya dipakai bersama.
     */
    private function resolveGuardian(StudentRequest $request, ?Guardian $current): ?Guardian
    {
        $data = $request->guardianData();

        if ($data === null) {
            return null;
        }

        $guardian = filled($data['phone'])
            ? Guardian::query()->where('phone', $data['phone'])->first()
            : null;

        $guardian ??= $current ?? new Guardian;
        $guardian->fill($data);

        $account = $this->accounts->handle(
            $guardian->user,
            $guardian->name,
            $request->validated('guardian_username'),
            $request->validated('guardian_password'),
            UserRole::Guardian,
        );

        $guardian->user_id = $account?->id;
        $guardian->save();

        return $guardian;
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(): array
    {
        return [
            'genders' => EnumOptions::for(Gender::class, 'studentLabel'),
            'statuses' => EnumOptions::for(StudentStatus::class),
            'relationships' => collect(Guardian::RELATIONSHIPS)
                ->map(fn (string $label, string $value) => ['value' => $value, 'label' => $label])
                ->values(),
            'classrooms' => Classroom::query()->orderBy('name')->get(['id', 'name']),
            'rooms' => Room::query()->orderBy('name')->get(['id', 'name', 'gender']),
        ];
    }
}
