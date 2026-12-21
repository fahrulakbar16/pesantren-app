<?php

namespace App\Http\Controllers;

use App\Enums\Gender;
use App\Enums\StaffRole;
use App\Enums\StudyType;
use App\Http\Requests\StudyCircleRequest;
use App\Models\Classroom;
use App\Models\Staff;
use App\Models\StudyCircle;
use App\Support\EnumOptions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class StudyCircleController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = [
            'q' => (string) $request->string('q'),
            'type' => (string) $request->string('type'),
        ];

        $circles = StudyCircle::query()
            ->with(['teacher:id,name', 'classroom:id,name'])
            ->when(trim($filters['q']) !== '', function (Builder $q) use ($filters) {
                $like = '%'.str_replace(['%', '_'], ['\%', '\_'], trim($filters['q'])).'%';
                $q->where(fn (Builder $q) => $q->where('name', 'like', $like)
                    ->orWhereHas('teacher', fn (Builder $t) => $t->where('name', 'like', $like)));
            })
            ->when($filters['type'], fn (Builder $q, string $type) => $q->where('type', $type))
            ->orderBy('type')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (StudyCircle $c) => [
                'id' => $c->id,
                'name' => $c->name,
                'type' => $c->type->value,
                'typeLabel' => $c->type->label(),
                'method' => $c->method,
                'schedule' => $c->schedule,
                'staff_id' => $c->staff_id,
                'teacher' => $c->teacher?->name,
                'classroom_id' => $c->classroom_id,
                'gender' => $c->gender?->value,
                'audience' => $c->audienceLabel(),
                'participantsCount' => $c->participants()->count(),
                'is_active' => $c->is_active,
            ]);

        return Inertia::render('master/StudyCircles', [
            'circles' => $circles,
            'filters' => $filters,
            'options' => [
                'types' => EnumOptions::for(StudyType::class),
                'genders' => EnumOptions::for(Gender::class, 'studentLabel'),
                'teachers' => Staff::query()->active()->where('role', StaffRole::Teacher)->orderBy('name')->get(['id', 'name']),
                'classrooms' => Classroom::query()->orderBy('name')->get(['id', 'name']),
            ],
        ]);
    }

    public function store(StudyCircleRequest $request): RedirectResponse
    {
        StudyCircle::create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Pengajian ditambahkan.']);

        return back();
    }

    public function update(StudyCircleRequest $request, StudyCircle $studyCircle): RedirectResponse
    {
        $studyCircle->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Pengajian diperbarui.']);

        return back();
    }

    public function destroy(StudyCircle $studyCircle): RedirectResponse
    {
        $studyCircle->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Pengajian dihapus.']);

        return back();
    }
}
