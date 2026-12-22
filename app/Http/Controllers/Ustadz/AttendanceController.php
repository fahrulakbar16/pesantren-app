<?php

namespace App\Http\Controllers\Ustadz;

use App\Enums\AttendanceStatus;
use App\Enums\StudyType;
use App\Http\Controllers\Controller;
use App\Models\AttendanceSession;
use App\Models\Student;
use App\Models\StudyCircle;
use Carbon\CarbonInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AttendanceController extends Controller
{
    public function edit(Request $request, StudyCircle $studyCircle): Response
    {
        $this->authorizeCircle($request, $studyCircle, StudyType::Kitab);

        $date = $this->dateFrom($request->query('tanggal'));
        $session = AttendanceSession::query()
            ->with('records')
            ->where('study_circle_id', $studyCircle->id)
            ->whereDate('date', $date)
            ->first();

        $statuses = $session?->records->pluck('status', 'student_id') ?? collect();

        return Inertia::render('ustadz/Attendance', [
            'circle' => [
                'id' => $studyCircle->id,
                'name' => $studyCircle->name,
                'method' => $studyCircle->method,
                'schedule' => $studyCircle->schedule,
                'audience' => $studyCircle->audienceLabel(),
            ],
            'teacherName' => $request->user()->staff?->name,
            'date' => $date->toDateString(),
            'recorded' => (bool) $session,
            'fromPage' => $session?->from_page,
            'toPage' => $session?->to_page,
            'students' => $studyCircle->participants()->get(['id', 'name'])->map(fn (Student $s) => [
                'id' => $s->id,
                'name' => $s->name,
                'status' => ($statuses[$s->id] ?? AttendanceStatus::Present)->value,
            ]),
        ]);
    }

    public function update(Request $request, StudyCircle $studyCircle): RedirectResponse
    {
        $this->authorizeCircle($request, $studyCircle, StudyType::Kitab);

        $participantIds = $studyCircle->participants()->pluck('id')->all();

        $data = $request->validate([
            'date' => ['required', 'date', 'before_or_equal:today'],
            'from_page' => ['nullable', 'integer', 'min:1', 'max:9999'],
            'to_page' => ['nullable', 'integer', 'min:1', 'max:9999', 'gte:from_page'],
            'statuses' => ['required', 'array'],
            'statuses.*' => [Rule::enum(AttendanceStatus::class)],
        ], attributes: [
            'date' => 'tanggal',
            'from_page' => 'dari halaman',
            'to_page' => 'sampai halaman',
            'statuses' => 'kehadiran',
        ]);

        DB::transaction(function () use ($data, $studyCircle, $participantIds, $request) {
            $session = AttendanceSession::query()->updateOrCreate(
                ['study_circle_id' => $studyCircle->id, 'date' => Carbon::parse($data['date'])->toDateString()],
                ['from_page' => $data['from_page'] ?? null, 'to_page' => $data['to_page'] ?? null, 'recorded_by' => $request->user()->id],
            );

            foreach ($data['statuses'] as $studentId => $status) {
                if (! in_array((int) $studentId, $participantIds, true)) {
                    continue;
                }

                $session->records()->updateOrCreate(
                    ['student_id' => (int) $studentId],
                    ['status' => $status],
                );
            }
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Absen tersimpan.']);

        return back();
    }

    private function dateFrom(mixed $value): CarbonInterface
    {
        try {
            $date = is_string($value) ? today()->setDateFrom(Carbon::parse($value)) : today();
        } catch (\Throwable) {
            $date = today();
        }

        return $date->isFuture() ? today() : $date;
    }

    private function authorizeCircle(Request $request, StudyCircle $circle, StudyType $type): void
    {
        abort_unless(
            $circle->type === $type && $circle->staff_id !== null && $circle->staff_id === $request->user()->staff?->id,
            403,
        );
    }
}
