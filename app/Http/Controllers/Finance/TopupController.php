<?php

namespace App\Http\Controllers\Finance;

use App\Actions\PocketMoneyLedger;
use App\Enums\TopupStatus;
use App\Http\Controllers\Controller;
use App\Models\PocketMoneyTopup;
use App\Support\EnumOptions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Konfirmasi top up uang saku yang diajukan wali.
 */
class TopupController extends Controller
{
    public function __construct(private readonly PocketMoneyLedger $ledger) {}

    public function index(Request $request): Response
    {
        $status = TopupStatus::tryFrom((string) $request->string('status')) ?? TopupStatus::Pending;
        $q = trim((string) $request->string('q'));

        $topups = PocketMoneyTopup::query()
            ->with(['student:id,name,nis', 'submitter:id,name', 'reviewer:id,name'])
            ->where('status', $status)
            ->when($q !== '', fn (Builder $query) => $query->where(fn (Builder $w) => $w
                ->where('sender_name', 'like', "%{$q}%")
                ->orWhereHas('student', fn (Builder $s) => $s->search($q))))
            ->orderBy($status === TopupStatus::Pending ? 'created_at' : 'reviewed_at', $status === TopupStatus::Pending ? 'asc' : 'desc')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (PocketMoneyTopup $t) => self::row($t));

        return Inertia::render('finance/Topups', [
            'topups' => $topups,
            'filters' => ['status' => $status->value, 'q' => $q],
            'counts' => PocketMoneyTopup::query()
                ->selectRaw('status, count(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status'),
            'options' => ['statuses' => EnumOptions::for(TopupStatus::class)],
        ]);
    }

    public function approve(Request $request, PocketMoneyTopup $topup): RedirectResponse
    {
        $this->ledger->approve($topup, $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Top up diterima, saldo '.$topup->student->name.' bertambah.']);

        return back();
    }

    public function reject(Request $request, PocketMoneyTopup $topup): RedirectResponse
    {
        $data = $request->validate(
            ['reason' => ['required', 'string', 'max:255']],
            attributes: ['reason' => 'alasan'],
        );

        $this->ledger->reject($topup, $request->user(), $data['reason']);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Top up ditolak.']);

        return back();
    }

    /**
     * Bukti transfer disimpan privat: hanya admin dan wali santri tsb.
     */
    public function proof(Request $request, PocketMoneyTopup $topup): StreamedResponse
    {
        $user = $request->user();
        $ownGuardian = $user?->guardian !== null && $topup->student->guardian_id === $user->guardian->id;

        abort_unless($user && ($user->isAdmin() || $ownGuardian), 403);
        abort_unless($topup->proof_path && Storage::disk('local')->exists($topup->proof_path), 404);

        return Storage::disk('local')->response($topup->proof_path);
    }

    /**
     * @return array<string, mixed>
     */
    public static function row(PocketMoneyTopup $t): array
    {
        return [
            'id' => $t->id,
            'studentId' => $t->student_id,
            'student' => $t->student->name,
            'nis' => $t->student->nis,
            'amount' => $t->amount,
            'transferDate' => $t->transfer_date->toDateString(),
            'senderName' => $t->sender_name,
            'note' => $t->note,
            'proofUrl' => $t->proof_path ? route('pocket-money.topups.proof', $t) : null,
            'status' => $t->status->value,
            'statusLabel' => $t->status->label(),
            'submittedBy' => $t->submitter?->name,
            'submittedAt' => $t->created_at->toIso8601String(),
            'reviewedBy' => $t->reviewer?->name,
            'reviewedAt' => $t->reviewed_at?->toIso8601String(),
            'rejectionReason' => $t->rejection_reason,
        ];
    }
}
