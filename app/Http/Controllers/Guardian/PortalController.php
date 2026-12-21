<?php

namespace App\Http\Controllers\Guardian;

use App\Enums\AttendanceStatus;
use App\Http\Controllers\Controller;
use App\Models\AttendanceRecord;
use App\Models\Recitation;
use App\Models\Student;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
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
            // Data contoh sampai modul keuangan & pengumuman dibuat.
            'news' => [
                ['id' => 1, 'title' => 'Kuitansi syahriyah '.now()->translatedFormat('F').' diterima', 'time' => 'Kemarin, 14.20', 'tone' => 'success'],
                ['id' => 2, 'title' => 'Jadwal sambangan: Ahad, 08.00–12.00', 'time' => '2 hari lalu', 'tone' => 'warning'],
            ],
            'isSampleData' => true,
        ]);
    }

    /**
     * Saldo uang saku & status syahriyah contoh (modul keuangan belum ada).
     *
     * @return array{pocketMoney: int, tuitionMonth: string, tuitionPaid: bool}
     */
    private function sampleFinance(Student $student): array
    {
        return [
            'pocketMoney' => 150_000 + ($student->id % 8) * 5_000,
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
    public function finance(Request $request): Response
    {
        return Inertia::render('wali/Finance', [
            'children' => $this->children($request)->map(fn (Student $s) => ['id' => $s->id, 'name' => $s->name])->values(),
        ]);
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
