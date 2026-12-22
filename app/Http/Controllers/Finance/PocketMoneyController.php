<?php

namespace App\Http\Controllers\Finance;

use App\Actions\PocketMoneyLedger;
use App\Enums\PocketTransactionType;
use App\Enums\StudentStatus;
use App\Enums\TopupStatus;
use App\Http\Controllers\Controller;
use App\Models\PocketMoneyTopup;
use App\Models\PocketMoneyTransaction;
use App\Models\Student;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Uang saku santri (admin): daftar saldo, riwayat per santri,
 * pengambilan, dan setoran tunai.
 */
class PocketMoneyController extends Controller
{
    public function __construct(private readonly PocketMoneyLedger $ledger) {}

    public function index(Request $request): Response
    {
        $filters = [
            'q' => (string) $request->string('q'),
            'gender' => (string) $request->string('gender'),
        ];

        $students = Student::query()
            ->with(['classroom:id,name', 'room:id,name'])
            ->where(fn (Builder $q) => $q->where('status', StudentStatus::Active)->orWhere('pocket_balance', '>', 0))
            ->search($filters['q'])
            ->when($filters['gender'], fn (Builder $q, string $g) => $q->where('gender', $g))
            ->withCount(['pocketTopups as pending_topups_count' => fn (Builder $q) => $q->where('status', TopupStatus::Pending)])
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Student $s) => [
                'id' => $s->id,
                'nis' => $s->nis,
                'name' => $s->name,
                'classroom' => $s->classroom?->name,
                'room' => $s->room?->name,
                'balance' => $s->pocket_balance,
                'pendingTopups' => (int) $s->getAttribute('pending_topups_count'),
            ]);

        return Inertia::render('finance/PocketMoney', [
            'students' => $students,
            'filters' => $filters,
            'summary' => [
                'totalBalance' => (int) Student::query()->sum('pocket_balance'),
                'pendingCount' => PocketMoneyTopup::query()->pending()->count(),
                'pendingAmount' => (int) PocketMoneyTopup::query()->pending()->sum('amount'),
                'withdrawnToday' => (int) PocketMoneyTransaction::query()
                    ->where('type', PocketTransactionType::Withdrawal)
                    ->whereDate('created_at', today())
                    ->sum('amount'),
            ],
        ]);
    }

    public function show(Student $student): Response
    {
        $student->load(['classroom:id,name', 'room:id,name', 'guardian:id,name,phone']);

        return Inertia::render('finance/PocketMoneyStudent', [
            'student' => [
                'id' => $student->id,
                'nis' => $student->nis,
                'name' => $student->name,
                'photo_url' => $student->photo_url,
                'classroom' => $student->classroom?->name,
                'room' => $student->room?->name,
                'guardian' => $student->guardian?->name,
                'guardianPhone' => $student->guardian?->phone,
                'balance' => $student->pocket_balance,
            ],
            'pendingTopups' => $student->pocketTopups()->pending()->latest()->get()
                ->map(fn (PocketMoneyTopup $t) => TopupController::row($t)),
            'history' => $student->pocketTransactions()
                ->with('recorder:id,name')
                ->latest('id')
                ->paginate(20)
                ->through(fn (PocketMoneyTransaction $t) => $t->toHistory()),
        ]);
    }

    public function withdraw(Request $request, Student $student): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'integer', 'min:1000', 'max:100000000'],
            'description' => ['required', 'string', 'max:255'],
        ], attributes: ['amount' => 'nominal', 'description' => 'keperluan']);

        $this->ledger->withdraw($student, (int) $data['amount'], $data['description'], $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Pengambilan Rp '.number_format((int) $data['amount'], 0, ',', '.').' dicatat.']);

        return back();
    }

    public function deposit(Request $request, Student $student): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'integer', 'min:1000', 'max:100000000'],
            'description' => ['nullable', 'string', 'max:255'],
        ], attributes: ['amount' => 'nominal', 'description' => 'keterangan']);

        $this->ledger->deposit(
            $student,
            (int) $data['amount'],
            ($data['description'] ?? null) ?: 'Setoran tunai di kantor pondok',
            $request->user(),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Setoran Rp '.number_format((int) $data['amount'], 0, ',', '.').' dicatat.']);

        return back();
    }
}
