<?php

namespace App\Http\Controllers\Guardian;

use App\Enums\AttendanceStatus;
use App\Http\Controllers\Controller;
use App\Models\AttendanceRecord;
use App\Models\Guardian;
use App\Models\Recitation;
use App\Models\Student;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PortalController extends Controller
{
    public function home(Request $request): Response
    {
        $guardian = $request->user()->guardian;

        $children = $guardian
            ? $guardian->students()->with(['classroom:id,name', 'room:id,name'])->orderBy('name')->get()
            : collect();

        return Inertia::render('wali/Home', [
            'guardianName' => $guardian->name ?? $request->user()->name,
            'linked' => (bool) $guardian,
            'children' => $children->map(fn (Student $s) => $this->summary($s))->values(),
        ]);
    }

    public function student(Request $request, Student $student): Response
    {
        $guardian = $request->user()->guardian;
        abort_unless($guardian instanceof Guardian && $student->guardian_id === $guardian->id, 403);

        $student->load(['classroom:id,name', 'room:id,name']);

        $attendance = AttendanceRecord::query()
            ->with('session.circle:id,name')
            ->where('student_id', $student->id)
            ->join('attendance_sessions', 'attendance_sessions.id', '=', 'attendance_records.attendance_session_id')
            ->orderByDesc('attendance_sessions.date')
            ->select('attendance_records.*')
            ->limit(30)
            ->get();

        return Inertia::render('wali/Student', [
            'student' => $this->summary($student),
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
