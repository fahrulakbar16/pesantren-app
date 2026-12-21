<?php

namespace App\Http\Controllers\Ustadz;

use App\Enums\StudyType;
use App\Http\Controllers\Controller;
use App\Models\AttendanceSession;
use App\Models\Recitation;
use App\Models\StudyCircle;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $staff = $request->user()->staff;
        $today = today();

        $circles = $staff
            ? $staff->studyCircles()->with('classroom:id,name')->where('is_active', true)->orderBy('type')->orderBy('name')->get()
            : collect();

        return Inertia::render('ustadz/Home', [
            'teacherName' => $staff->name ?? $request->user()->name,
            'linked' => (bool) $staff,
            'today' => $today->toDateString(),
            'circles' => $circles->map(function (StudyCircle $c) use ($today) {
                $participants = $c->participants()->count();

                $done = $c->type === StudyType::Kitab
                    ? AttendanceSession::query()->where('study_circle_id', $c->id)->whereDate('date', $today)->exists()
                    : Recitation::query()->where('study_circle_id', $c->id)->whereDate('date', $today)->distinct('student_id')->count('student_id');

                return [
                    'id' => $c->id,
                    'name' => $c->name,
                    'type' => $c->type->value,
                    'method' => $c->method,
                    'schedule' => $c->schedule,
                    'audience' => $c->audienceLabel(),
                    'participants' => $participants,
                    'done' => $done,
                ];
            })->values(),
        ]);
    }
}
