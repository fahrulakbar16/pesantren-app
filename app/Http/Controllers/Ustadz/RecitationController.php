<?php

namespace App\Http\Controllers\Ustadz;

use App\Enums\RecitationGrade;
use App\Enums\StudyType;
use App\Http\Controllers\Controller;
use App\Models\Recitation;
use App\Models\Student;
use App\Models\StudyCircle;
use App\Support\EnumOptions;
use App\Support\Surah;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class RecitationController extends Controller
{
    public function create(Request $request, StudyCircle $studyCircle): Response
    {
        $this->authorizeCircle($request, $studyCircle);

        $queue = $studyCircle->participants()->get(['id', 'name']);
        $doneToday = Recitation::query()
            ->whereIn('student_id', $queue->pluck('id'))
            ->whereDate('date', today())
            ->pluck('student_id')
            ->map(intval(...))
            ->unique()
            ->all();

        $requested = (int) $request->query('santri');
        $doneToday = array_values($doneToday);
        $current = $queue->firstWhere('id', $requested)
            ?? $queue->first(fn (Student $s) => ! in_array($s->id, $doneToday, true))
            ?? $queue->first();

        $last = $current
            ? Recitation::query()->where('student_id', $current->id)->latest('date')->latest('id')->first()
            : null;

        return Inertia::render('ustadz/Recitation', [
            'circle' => [
                'id' => $studyCircle->id,
                'name' => $studyCircle->name,
                'method' => $studyCircle->method,
                'schedule' => $studyCircle->schedule,
                'audience' => $studyCircle->audienceLabel(),
            ],
            'teacherName' => $request->user()->staff?->name,
            'queue' => $queue->map(fn (Student $s) => [
                'id' => $s->id,
                'name' => $s->name,
                'doneToday' => in_array($s->id, $doneToday, true),
            ])->values(),
            'current' => $current ? [
                'id' => $current->id,
                'name' => $current->name,
                'position' => $queue->search(fn (Student $s) => $s->id === $current->id) + 1,
                'last' => $last ? [
                    'summary' => $last->summary(),
                    'grade' => $last->grade->label(),
                    'date' => $last->date->toDateString(),
                ] : null,
                'defaults' => [
                    'surah' => $last->surah ?? 1,
                    'from_page' => $last ? ($last->grade === RecitationGrade::Fluent ? $last->to_page + 1 : $last->from_page) : 1,
                ],
            ] : null,
            'doneCount' => count($doneToday),
            'options' => [
                'surahs' => Surah::options(),
                'grades' => EnumOptions::for(RecitationGrade::class),
                'tajwid' => RecitationGrade::tajwidNotes(),
            ],
        ]);
    }

    public function store(Request $request, StudyCircle $studyCircle): RedirectResponse
    {
        $this->authorizeCircle($request, $studyCircle);

        $participantIds = $studyCircle->participants()->pluck('id')->all();

        $data = $request->validate([
            'student_id' => ['required', 'integer', Rule::in($participantIds)],
            'surah' => ['required', 'integer', 'between:1,'.Surah::count()],
            'from_page' => ['required', 'integer', 'between:1,604'],
            'to_page' => ['required', 'integer', 'between:1,604', 'gte:from_page'],
            'grade' => ['required', Rule::enum(RecitationGrade::class)],
            'notes' => ['nullable', 'array'],
            'notes.*' => [Rule::in(RecitationGrade::tajwidNotes())],
        ], [
            'student_id.in' => 'Santri ini bukan peserta halaqah Anda.',
        ], [
            'surah' => 'surah',
            'from_page' => 'dari halaman',
            'to_page' => 'sampai halaman',
            'grade' => 'bacaan',
        ]);

        Recitation::create([
            ...$data,
            'notes' => array_values($data['notes'] ?? []),
            'study_circle_id' => $studyCircle->id,
            'recorded_by' => $request->user()->id,
            'date' => today(),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Setoran tersimpan.']);

        // Lanjut ke santri berikutnya yang belum setor hari ini.
        $doneToday = Recitation::query()
            ->whereIn('student_id', $participantIds)
            ->whereDate('date', today())
            ->pluck('student_id')
            ->map(intval(...))
            ->all();
        $ids = array_values(array_map(intval(...), $participantIds));
        $position = array_search((int) $data['student_id'], $ids, true);
        $position = $position === false ? -1 : $position;
        $ordered = [...array_slice($ids, $position + 1), ...array_slice($ids, 0, max($position, 0))];
        $next = collect($ordered)->first(fn (int $id) => ! in_array($id, $doneToday, true));

        return to_route('ustadz.recitations.create', [
            'study_circle' => $studyCircle->id,
            'santri' => $next ?? $data['student_id'],
        ]);
    }

    private function authorizeCircle(Request $request, StudyCircle $circle): void
    {
        abort_unless(
            $circle->type === StudyType::Quran && $circle->staff_id !== null && $circle->staff_id === $request->user()->staff?->id,
            403,
        );
    }
}
