<?php

use App\Actions\PocketMoneyLedger;
use App\Enums\PocketTransactionType;
use App\Enums\TopupStatus;
use App\Models\PocketMoneyTopup;
use App\Models\PocketMoneyTransaction;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * @return array{0: User, 1: Student}
 */
function waliWithChild(): array
{
    $user = User::factory()->guardian()->create();
    $student = Student::factory()->create();
    $student->guardian->user()->associate($user)->save();

    return [$user, $student];
}

function topupPayload(Student $student, array $overrides = []): array
{
    return [
        'student_id' => $student->id,
        'amount' => 150000,
        'transfer_date' => today()->toDateString(),
        'sender_name' => 'Mahmud',
        'proof' => UploadedFile::fake()->image('bukti.jpg'),
        ...$overrides,
    ];
}

beforeEach(fn () => Storage::fake('local'));

test('wali can submit a top up with proof', function () {
    [$wali, $student] = waliWithChild();

    $this->actingAs($wali)
        ->post(route('wali.topups.store'), topupPayload($student))
        ->assertRedirect(route('wali.finance'))
        ->assertSessionHasNoErrors();

    $topup = PocketMoneyTopup::firstOrFail();
    expect($topup->status)->toBe(TopupStatus::Pending)
        ->and($topup->amount)->toBe(150000)
        ->and($student->fresh()->pocket_balance)->toBe(0);
    Storage::disk('local')->assertExists($topup->proof_path);
});

test('wali cannot top up another family child', function () {
    [$wali] = waliWithChild();
    $other = Student::factory()->create();

    $this->actingAs($wali)
        ->post(route('wali.topups.store'), topupPayload($other))
        ->assertSessionHasErrors('student_id');
});

test('top up needs proof and a minimum amount', function () {
    [$wali, $student] = waliWithChild();

    $this->actingAs($wali)
        ->post(route('wali.topups.store'), topupPayload($student, ['amount' => 5000, 'proof' => null]))
        ->assertSessionHasErrors(['amount', 'proof']);
});

test('admin approving a top up adds to the balance once', function () {
    [$wali, $student] = waliWithChild();
    $this->actingAs($wali)->post(route('wali.topups.store'), topupPayload($student));
    $topup = PocketMoneyTopup::firstOrFail();

    $admin = User::factory()->create();
    $this->actingAs($admin)->post(route('pocket-money.topups.approve', $topup))->assertSessionHasNoErrors();

    expect($student->fresh()->pocket_balance)->toBe(150000)
        ->and($topup->fresh()->status)->toBe(TopupStatus::Approved)
        ->and(PocketMoneyTransaction::where('topup_id', $topup->id)->value('balance_after'))->toBe(150000);

    // Tidak bisa diterima dua kali.
    $this->post(route('pocket-money.topups.approve', $topup))->assertSessionHasErrors('topup');
    expect($student->fresh()->pocket_balance)->toBe(150000);
});

test('admin can reject a top up with a reason', function () {
    [$wali, $student] = waliWithChild();
    $this->actingAs($wali)->post(route('wali.topups.store'), topupPayload($student));
    $topup = PocketMoneyTopup::firstOrFail();

    $this->actingAs(User::factory()->create())
        ->post(route('pocket-money.topups.reject', $topup), ['reason' => 'Dana belum masuk'])
        ->assertSessionHasNoErrors();

    expect($topup->fresh()->status)->toBe(TopupStatus::Rejected)
        ->and($topup->fresh()->rejection_reason)->toBe('Dana belum masuk')
        ->and($student->fresh()->pocket_balance)->toBe(0);
});

test('withdrawals are recorded and cannot exceed the balance', function () {
    $student = Student::factory()->create();
    app(PocketMoneyLedger::class)->deposit($student, 100000, 'Saldo awal', null);

    $this->actingAs(User::factory()->create());

    $this->post(route('pocket-money.withdraw', $student), ['amount' => 30000, 'description' => 'Jajan'])
        ->assertSessionHasNoErrors();

    $this->post(route('pocket-money.withdraw', $student), ['amount' => 80000, 'description' => 'Beli kitab'])
        ->assertSessionHasErrors('amount');

    expect($student->fresh()->pocket_balance)->toBe(70000);

    $last = PocketMoneyTransaction::latest('id')->firstOrFail();
    expect($last->type)->toBe(PocketTransactionType::Withdrawal)
        ->and($last->amount)->toBe(30000)
        ->and($last->balance_after)->toBe(70000)
        ->and($last->description)->toBe('Jajan');
});

test('admin can record a cash deposit', function () {
    $student = Student::factory()->create();

    $this->actingAs(User::factory()->create())
        ->post(route('pocket-money.deposit', $student), ['amount' => 50000])
        ->assertSessionHasNoErrors();

    expect($student->fresh()->pocket_balance)->toBe(50000)
        ->and(PocketMoneyTransaction::value('description'))->toBe('Setoran tunai di kantor pondok');
});

test('proof of transfer is private', function () {
    [$wali, $student] = waliWithChild();
    $this->actingAs($wali)->post(route('wali.topups.store'), topupPayload($student));
    $topup = PocketMoneyTopup::firstOrFail();

    $this->get(route('pocket-money.topups.proof', $topup))->assertOk();
    $this->actingAs(User::factory()->create())->get(route('pocket-money.topups.proof', $topup))->assertOk();

    [$otherWali] = waliWithChild();
    $this->actingAs($otherWali)->get(route('pocket-money.topups.proof', $topup))->assertForbidden();
    $this->actingAs(User::factory()->ustadz()->create())->get(route('pocket-money.topups.proof', $topup))->assertForbidden();
});

test('admin pages list balances and pending top ups', function () {
    [$wali, $student] = waliWithChild();
    $this->actingAs($wali)->post(route('wali.topups.store'), topupPayload($student));

    $this->actingAs(User::factory()->create());

    $this->get(route('pocket-money.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('finance/PocketMoney')
            ->where('summary.pendingCount', 1)
            ->where('pendingTopups', 1)
        );

    $this->get(route('pocket-money.topups.index'))
        ->assertInertia(fn (Assert $page) => $page->component('finance/Topups')->has('topups.data', 1));

    $this->get(route('pocket-money.show', $student))
        ->assertInertia(fn (Assert $page) => $page->component('finance/PocketMoneyStudent')->has('pendingTopups', 1));
});

test('ustadz and wali cannot open admin finance pages', function () {
    $this->actingAs(User::factory()->ustadz()->create())->get(route('pocket-money.index'))->assertForbidden();
    $this->actingAs(User::factory()->guardian()->create())->get(route('pocket-money.topups.index'))->assertForbidden();
});

test('wali finance page shows balance and history', function () {
    [$wali, $student] = waliWithChild();
    app(PocketMoneyLedger::class)->deposit($student, 75000, 'Setoran tunai', null);

    $this->actingAs($wali)->get(route('wali.finance'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('wali/Finance')
            ->where('children.0.balance', 75000)
            ->has('history', 1)
        );
});

test('wali can open the top up form page', function () {
    [$wali, $student] = waliWithChild();

    $this->actingAs($wali)->get(route('wali.topup', ['santri' => $student->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('wali/Topup')
            ->where('studentId', $student->id)
            ->has('children', 1)
        );
});

test('wali gets a notification when a top up is approved or rejected', function () {
    [$wali, $student] = waliWithChild();
    $this->actingAs($wali)->post(route('wali.topups.store'), topupPayload($student));
    $this->actingAs($wali)->post(route('wali.topups.store'), topupPayload($student, ['amount' => 50000]));
    [$first, $second] = PocketMoneyTopup::orderBy('id')->get();

    $admin = User::factory()->create();
    $this->actingAs($admin)->post(route('pocket-money.topups.approve', $first));
    $this->actingAs($admin)->post(route('pocket-money.topups.reject', $second), ['reason' => 'Dana belum masuk']);

    $titles = $wali->fresh()->notifications->pluck('data.title');
    expect($titles)->toContain("Top up Rp 150.000 untuk {$student->name} diterima")
        ->and($titles)->toContain("Top up Rp 50.000 untuk {$student->name} ditolak");

    // Muncul di beranda dan lonceng menandai belum dibaca.
    $this->actingAs($wali)->get(route('wali.home'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('news', 2)
            ->where('unreadNotifications', 2)
        );

    // Membuka halaman kabar menandai semuanya sudah dibaca.
    $this->get(route('wali.notifications'))
        ->assertInertia(fn (Assert $page) => $page->component('wali/Notifications')->has('notifications.data', 2));
    expect($wali->fresh()->unreadNotifications()->count())->toBe(0);
});

test('finance page shows a summary and the history page paginates', function () {
    [$wali, $student] = waliWithChild();
    $ledger = app(PocketMoneyLedger::class);
    $ledger->deposit($student, 1_000_000, 'Saldo awal', null);
    foreach (range(1, 24) as $i) {
        $ledger->withdraw($student, 1_000, "Jajan {$i}", null);
    }

    $this->actingAs($wali)->get(route('wali.finance'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('history', 5)
            ->where('totals.history', 25)
        );

    $this->get(route('wali.finance-history', ['page' => 2]))
        ->assertInertia(fn (Assert $page) => $page
            ->component('wali/FinanceHistory')
            ->where('tab', 'transaksi')
            ->has('items.data', 5)
            ->where('items.total', 25)
        );

    $this->get(route('wali.finance-history', ['tab' => 'topup']))
        ->assertInertia(fn (Assert $page) => $page->where('tab', 'topup')->where('items.total', 0));

    // Anak orang lain tidak bisa dipilih: filter diabaikan.
    $other = Student::factory()->create();
    $this->get(route('wali.finance-history', ['santri' => $other->id]))
        ->assertInertia(fn (Assert $page) => $page->where('santri', null)->where('items.total', 25));
});
