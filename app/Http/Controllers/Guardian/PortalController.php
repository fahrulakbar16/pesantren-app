<?php

namespace App\Http\Controllers\Guardian;

use App\Enums\AttendanceStatus;
use App\Enums\TopupStatus;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Finance\TopupController;
use App\Models\AttendanceRecord;
use App\Models\Guardian;
use App\Models\PocketMoneyTopup;
use App\Models\PocketMoneyTransaction;
use App\Models\PondokProfile;
use App\Models\Recitation;
use App\Models\Student;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class PortalController extends Controller
{
    public function home(Request $request): Response
    {
        $guardian = $request->user()->guardian;
        $children = $this->children($request);

        return Inertia::render('wali/Home', [
            'guardianName' => $guardian->name ?? $request->user()->name,
            'linked' => (bool) $guardian,
            'children' => $children->map(fn (Student $s) => [
                ...$this->summary($s),
                'finance' => $this->sampleFinance($s),
            ])->values(),
            'news' => $request->user()->notifications()->limit(4)->get()
                ->map(fn (DatabaseNotification $n) => $this->newsItem($n)),
            'isSampleData' => true,
        ]);
    }

    /**
     * Profil wali = biodata santri (anak-anaknya) + data wali.
     */
    public function profile(Request $request): Response
    {
        $guardian = $request->user()->guardian;

        return Inertia::render('wali/Profile', [
            'children' => $this->children($request)->map(fn (Student $s) => [
                'id' => $s->id,
                'name' => $s->name,
                'photo_url' => $s->photo_url,
                'nis' => $s->nis,
                'nisn' => $s->nisn,
                'gender' => $s->gender->studentLabel(),
                'birth' => collect([$s->birth_place, $s->birth_date?->translatedFormat('j F Y')])->filter()->implode(', ') ?: null,
                'address' => $s->address,
                'classroom' => $s->classroom?->name,
                'room' => $s->room?->name,
                'entry_date' => $s->entry_date?->translatedFormat('j F Y'),
                'status' => $s->status->label(),
            ])->values(),
            'guardian' => $guardian ? [
                'name' => $guardian->name,
                'relationship' => Guardian::RELATIONSHIPS[$guardian->relationship] ?? $guardian->relationship,
                'phone' => $guardian->phone,
                'address' => $guardian->address,
            ] : null,
            'username' => $request->user()->username,
        ]);
    }

    /**
     * Semua kabar untuk wali; dibuka = ditandai sudah dibaca.
     */
    public function notifications(Request $request): Response
    {
        $user = $request->user();
        $items = $user->notifications()->paginate(20)
            ->through(fn (DatabaseNotification $n) => $this->newsItem($n));

        $user->unreadNotifications()->update(['read_at' => now()]);

        return Inertia::render('wali/Notifications', ['notifications' => $items]);
    }

    /**
     * @return array{id: string, title: string, body: string|null, tone: string, url: string|null, time: string, read: bool}
     */
    private function newsItem(DatabaseNotification $n): array
    {
        /** @var array<string, mixed> $data */
        $data = $n->data;

        return [
            'id' => $n->id,
            'title' => (string) ($data['title'] ?? 'Kabar'),
            'body' => isset($data['body']) ? (string) $data['body'] : null,
            'tone' => (string) ($data['tone'] ?? 'success'),
            'url' => isset($data['url']) ? (string) $data['url'] : null,
            'time' => $n->created_at?->diffForHumans() ?? '',
            'read' => $n->read_at !== null,
        ];
    }

    /**
     * Saldo uang saku (asli) & status syahriyah (masih contoh).
     *
     * @return array{pocketMoney: int, tuitionMonth: string, tuitionPaid: bool}
     */
    private function sampleFinance(Student $student): array
    {
        return [
            'pocketMoney' => $student->pocket_balance,
            'tuitionMonth' => now()->translatedFormat('M'),
            'tuitionPaid' => $student->id % 5 !== 0,
        ];
    }

    /**
     * Halaman diniyah: kelas, wali kelas, kehadiran ngaji, dan setoran
     * satu anak (pilih lewat ?santri= bila anak lebih dari satu).
     */
    public function diniyah(Request $request): Response
    {
        $children = $this->children($request);

        $student = $request->filled('santri')
            ? $children->firstWhere('id', $request->integer('santri'))
            : $children->first();

        abort_if($request->filled('santri') && ! $student, 403);

        if (! $student) {
            return Inertia::render('wali/Diniyah', [
                'children' => [],
                'student' => null,
                'diniyah' => null,
                'attendance' => [],
                'recitations' => [],
            ]);
        }

        $student->loadMissing('classroom.homeroomTeacher:id,name');

        $attendance = AttendanceRecord::query()
            ->with('session.circle:id,name')
            ->where('student_id', $student->id)
            ->join('attendance_sessions', 'attendance_sessions.id', '=', 'attendance_records.attendance_session_id')
            ->orderByDesc('attendance_sessions.date')
            ->select('attendance_records.*')
            ->limit(30)
            ->get();

        return Inertia::render('wali/Diniyah', [
            'children' => $children->map(fn (Student $s) => ['id' => $s->id, 'name' => $s->name])->values(),
            'student' => $this->summary($student),
            'diniyah' => [
                'classroom' => $student->classroom?->name,
                'level' => $student->classroom?->level->label(),
                'homeroomTeacher' => $student->classroom?->homeroomTeacher?->name,
            ],
            'attendance' => $attendance->map(fn (AttendanceRecord $r) => [
                'id' => $r->id,
                'date' => $r->session->date->toDateString(),
                'circle' => $r->session->circle->name,
                'status' => $r->status->value,
                'statusLabel' => $r->status->label(),
            ]),
            'recitations' => Recitation::query()
                ->where('student_id', $student->id)
                ->latest('date')
                ->latest('id')
                ->limit(20)
                ->get()
                ->map(fn (Recitation $r) => [
                    'id' => $r->id,
                    'date' => $r->date->toDateString(),
                    'summary' => $r->summary(),
                    'grade' => $r->grade->value,
                    'gradeLabel' => $r->grade->label(),
                    'notes' => $r->notes ?? [],
                ]),
        ]);
    }

    /**
     * Keuangan belum tersedia: modul keuangan pondok belum dibuat.
     */
    /**
     * Keuangan wali: saldo uang saku tiap anak, pengajuan top up,
     * dan riwayat uang masuk/keluar.
     */
    public function finance(Request $request): Response
    {
        $children = $this->children($request);
        $ids = $children->pluck('id');

        return Inertia::render('wali/Finance', [
            'children' => $children->map(fn (Student $s) => [
                'id' => $s->id,
                'name' => $s->name,
                'classroom' => $s->classroom?->name,
                'balance' => $s->pocket_balance,
            ])->values(),
            // Ringkasan saja; daftar lengkap di halaman riwayat.
            'topups' => $this->topupQuery($ids)
                ->orderByRaw('case when status = ? then 0 else 1 end', [TopupStatus::Pending->value])
                ->latest()
                ->limit(3)
                ->get()
                ->map(fn (PocketMoneyTopup $t) => TopupController::row($t)),
            'history' => $this->historyQuery($ids)->limit(5)->get()
                ->map(fn (PocketMoneyTransaction $t) => [...$t->toHistory(), 'student' => $t->student->name]),
            'totals' => [
                'topups' => $this->topupQuery($ids)->count(),
                'history' => $this->historyQuery($ids)->count(),
            ],
            'bankAccount' => PondokProfile::current()->bankAccount(),
        ]);
    }

    /**
     * Riwayat lengkap uang saku: tab transaksi atau pengajuan top up,
     * bisa disaring per anak, 20 per halaman.
     */
    public function financeHistory(Request $request): Response
    {
        $children = $this->children($request);
        $tab = $request->string('tab')->toString() === 'topup' ? 'topup' : 'transaksi';
        $santri = $children->firstWhere('id', $request->integer('santri'));
        $ids = $santri ? collect([$santri->id]) : $children->pluck('id');

        $items = $tab === 'topup'
            ? $this->topupQuery($ids)->latest()->paginate(20)->withQueryString()
                ->through(fn (PocketMoneyTopup $t) => TopupController::row($t))
            : $this->historyQuery($ids)->paginate(20)->withQueryString()
                ->through(fn (PocketMoneyTransaction $t) => [...$t->toHistory(), 'student' => $t->student->name]);

        return Inertia::render('wali/FinanceHistory', [
            'tab' => $tab,
            'items' => $items,
            'children' => $children->map(fn (Student $s) => ['id' => $s->id, 'name' => $s->name])->values(),
            'santri' => $santri?->id,
        ]);
    }

    /**
     * @param  \Illuminate\Support\Collection<int, int>  $ids
     * @return Builder<PocketMoneyTopup>
     */
    private function topupQuery(\Illuminate\Support\Collection $ids): Builder
    {
        return PocketMoneyTopup::query()->with('student:id,name,nis')->whereIn('student_id', $ids);
    }

    /**
     * @param  \Illuminate\Support\Collection<int, int>  $ids
     * @return Builder<PocketMoneyTransaction>
     */
    private function historyQuery(\Illuminate\Support\Collection $ids): Builder
    {
        return PocketMoneyTransaction::query()->with('student:id,name')->whereIn('student_id', $ids)->latest('id');
    }

    /**
     * Halaman form top up (dipakai di HP; di PC form tampil sebagai modal).
     */
    public function topupForm(Request $request): Response
    {
        $children = $this->children($request);
        $selected = $children->firstWhere('id', $request->integer('santri')) ?? $children->first();

        return Inertia::render('wali/Topup', [
            'children' => $children->map(fn (Student $s) => ['id' => $s->id, 'name' => $s->name])->values(),
            'bankAccount' => PondokProfile::current()->bankAccount(),
            'studentId' => $selected?->id,
        ]);
    }

    public function storeTopup(Request $request): RedirectResponse
    {
        $ids = $this->children($request)->pluck('id')->all();

        $data = $request->validate([
            'student_id' => ['required', 'integer', Rule::in($ids)],
            'amount' => ['required', 'integer', 'min:10000', 'max:10000000'],
            'transfer_date' => ['required', 'date', 'before_or_equal:today', 'after:'.now()->subDays(60)->toDateString()],
            'sender_name' => ['required', 'string', 'max:150'],
            'proof' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'note' => ['nullable', 'string', 'max:255'],
        ], [
            'student_id.in' => 'Santri ini bukan anak Anda.',
            'amount.min' => 'Top up minimal Rp 10.000.',
            'amount.max' => 'Top up maksimal Rp 10.000.000 per pengajuan.',
        ], [
            'student_id' => 'santri',
            'amount' => 'nominal',
            'transfer_date' => 'tanggal transfer',
            'sender_name' => 'nama pengirim',
            'proof' => 'bukti transfer',
            'note' => 'catatan',
        ]);

        $path = $request->file('proof')?->store('topups', 'local');

        if (! is_string($path)) {
            throw ValidationException::withMessages(['proof' => 'Bukti transfer gagal diunggah. Silakan coba lagi.']);
        }

        PocketMoneyTopup::create([
            ...collect($data)->except('proof')->all(),
            'proof_path' => $path,
            'submitted_by' => $request->user()->id,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Top up terkirim. Saldo bertambah setelah dikonfirmasi admin pondok.']);

        return to_route('wali.finance');
    }

    /**
     * Anak-anak milik wali yang sedang login.
     *
     * @return Collection<int, Student>
     */
    private function children(Request $request): Collection
    {
        $guardian = $request->user()->guardian;

        return $guardian
            ? $guardian->students()->with(['classroom:id,name,level,homeroom_staff_id', 'room:id,name'])->orderBy('name')->get()
            : new Collection;
    }

    /**
     * Ringkasan satu anak: kelas, kamar, kehadiran bulan ini, setoran terakhir.
     *
     * @return array<string, mixed>
     */
    private function summary(Student $student): array
    {
        $counts = AttendanceRecord::query()
            ->where('student_id', $student->id)
            ->whereHas('session', fn ($q) => $q->whereBetween('date', [now()->startOfMonth()->toDateString(), now()->toDateString()]))
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $total = (int) $counts->sum();
        $present = (int) ($counts[AttendanceStatus::Present->value] ?? 0);

        $last = Recitation::query()->where('student_id', $student->id)->latest('date')->latest('id')->first();

        return [
            'id' => $student->id,
            'name' => $student->name,
            'photo_url' => $student->photo_url,
            'nis' => $student->nis,
            'classroom' => $student->classroom?->name,
            'room' => $student->room?->name,
            'status' => $student->status->label(),
            'attendance' => [
                'percent' => $total > 0 ? (int) round($present / $total * 100) : null,
                'excused' => (int) ($counts[AttendanceStatus::Excused->value] ?? 0),
                'absent' => (int) ($counts[AttendanceStatus::Absent->value] ?? 0),
                'total' => $total,
            ],
            'lastRecitation' => $last ? [
                'summary' => $last->summary(),
                'grade' => $last->grade->value,
                'gradeLabel' => $last->grade->label(),
                'date' => $last->date->toDateString(),
            ] : null,
        ];
    }
}
