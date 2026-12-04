<?php

namespace Tests\Feature\KepalaSekolah;

use App\Models\CollectionSubmission;
use App\Models\DonationRequest;
use App\Models\Expense;
use App\Models\Fund;
use App\Models\Rombel;
use App\Models\SubmissionFundTotal;
use App\Models\User;
use App\Notifications\ExpenseDecidedNotification;
use App\Notifications\ExpenseSubmittedNotification;
use App\Services\Funds\FundBalanceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Tests\TestCase;

class ExpenseApprovalTest extends TestCase
{
    use RefreshDatabase;

    private function createVerifiedFundWithBalance(string $code, string $name, int $balance, string $type = 'masjid'): Fund
    {
        $fund = Fund::create([
            'code' => $code,
            'name' => $name,
            'type' => $type,
            'status' => 'active',
        ]);

        if ($balance > 0) {
            $rombel = Rombel::firstOrCreate(
                ['name' => 'X RPL 1', 'academic_year' => '2026/2027'],
                ['grade_level' => 10, 'is_active' => true],
            );

            $sekretaris = User::factory()->sekretaris()->create(['must_change_password' => false]);
            $guruPj = User::factory()->guruPj()->create(['must_change_password' => false]);

            $submission = CollectionSubmission::create([
                'rombel_id' => $rombel->id,
                'collection_date' => now()->toDateString(),
                'submitted_by' => $sekretaris->id,
                'status' => 'verified',
                'submitted_at' => now()->subHour(),
                'verified_by' => $guruPj->id,
                'verified_at' => now(),
            ]);

            SubmissionFundTotal::create([
                'submission_id' => $submission->id,
                'fund_id' => $fund->id,
                'digital_amount' => 0,
                'verified_amount' => $balance,
            ]);
        }

        return $fund;
    }

    private function createPendingExpense(Fund $fund, User $creator, int $amount = 200000, array $overrides = []): Expense
    {
        $expense = Expense::create(array_merge([
            'fund_id' => $fund->id,
            'title' => 'Penyaluran Bantuan Siswa',
            'purpose_type' => 'bantuan_siswa',
            'beneficiary_name' => 'Siswa Penerima',
            'expense_date' => now()->toDateString(),
            'total_amount' => $amount,
            'status' => 'pending_approval',
            'is_public' => true,
            'proof_path' => 'expenses/proofs/sample.jpg',
            'created_by' => $creator->id,
        ], $overrides));

        $expense->items()->create([
            'name' => 'Paket Bantuan',
            'quantity' => 1,
            'unit_price' => $amount,
            'subtotal' => $amount,
        ]);

        return $expense;
    }

    public function test_only_kepala_sekolah_can_access_expense_approval_routes(): void
    {
        $fund = $this->createVerifiedFundWithBalance('INF', 'Infak Masjid', 500000);
        $guruPj = User::factory()->guruPj()->create(['must_change_password' => false]);
        $expense = $this->createPendingExpense($fund, $guruPj);

        $siswa = User::factory()->create(['must_change_password' => false]);
        $sekretaris = User::factory()->sekretaris()->create(['must_change_password' => false]);

        foreach ([$siswa, $sekretaris, $guruPj] as $unauthorized) {
            $this->actingAs($unauthorized)->get(route('kepala-sekolah.persetujuan.index', ['tab' => 'pengeluaran']))->assertStatus(403);
            $this->actingAs($unauthorized)->get(route('kepala-sekolah.persetujuan.pengeluaran.show', $expense))->assertStatus(403);
            $this->actingAs($unauthorized)->post(route('kepala-sekolah.persetujuan.pengeluaran.approve', $expense))->assertStatus(403);
            $this->actingAs($unauthorized)->post(route('kepala-sekolah.persetujuan.pengeluaran.reject', $expense), [
                'rejection_note' => 'Alasan penolakan.',
            ])->assertStatus(403);
        }
    }

    public function test_show_expense_auto_reads_notification_and_displays_items(): void
    {
        $fund = $this->createVerifiedFundWithBalance('INF', 'Infak Masjid', 500000);
        $guruPj = User::factory()->guruPj()->create(['must_change_password' => false]);
        $kepsek = User::factory()->kepalaSekolah()->create(['must_change_password' => false]);
        $expense = $this->createPendingExpense($fund, $guruPj, 150000);

        $kepsek->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => ExpenseSubmittedNotification::class,
            'data' => [
                'event_key' => "expense.submitted:{$expense->id}:1",
                'category' => 'expense',
                'action' => 'submitted',
                'title' => 'Persetujuan Pengeluaran',
                'message' => 'Menunggu persetujuan',
                'target_url' => "/kepala-sekolah/persetujuan/pengeluaran/{$expense->id}",
                'entity_type' => 'expense',
                'entity_id' => $expense->id,
            ],
        ]);

        $this->actingAs($kepsek)
            ->get(route('kepala-sekolah.persetujuan.index', ['tab' => 'pengeluaran']))
            ->assertOk();

        $this->actingAs($kepsek)
            ->withHeader('X-Requested-With', 'XMLHttpRequest')
            ->getJson(route('kepala-sekolah.persetujuan.index', ['tab' => 'pengeluaran']))
            ->assertOk()
            ->assertSee($expense->title);

        $this->actingAs($kepsek)
            ->get(route('kepala-sekolah.persetujuan.pengeluaran.show', $expense))
            ->assertOk()
            ->assertSee('Paket Bantuan')
            ->assertSee('500.000');

        $this->assertEquals(0, $kepsek->fresh()->unreadNotifications()->count());
    }

    public function test_approve_expense_generates_sequential_receipt_numbers_updates_balance_disburses_request_and_notifies_creator(): void
    {
        Notification::fake();

        $fund = $this->createVerifiedFundWithBalance('PGB', 'Dana Pagi Berbagi', 600000, 'pagi_berbagi');
        $guruPj = User::factory()->guruPj()->create(['must_change_password' => false]);
        $kepsek = User::factory()->kepalaSekolah()->create(['must_change_password' => false]);

        $donationRequest = DonationRequest::create([
            'ticket_code' => 'PB-TIKET-2026-DISB01',
            'requester_name' => 'Siswa Penerima',
            'requester_type' => 'siswa',
            'requester_phone' => '08123456789',
            'title' => 'Bantuan Seragam',
            'reason' => 'Kebutuhan sekolah',
            'amount_requested' => 250000,
            'amount_approved' => 250000,
            'fund_id' => $fund->id,
            'status' => 'approved',
        ]);

        $expense1 = $this->createPendingExpense($fund, $guruPj, 250000, [
            'donation_request_id' => $donationRequest->id,
        ]);
        $expense2 = $this->createPendingExpense($fund, $guruPj, 150000, [
            'title' => 'Operasional Kegiatan',
        ]);

        $year = now()->format('Y');

        $this->actingAs($kepsek)
            ->post(route('kepala-sekolah.persetujuan.pengeluaran.approve', $expense1))
            ->assertRedirect(route('kepala-sekolah.persetujuan.pengeluaran.show', $expense1));

        $this->actingAs($kepsek)
            ->post(route('kepala-sekolah.persetujuan.pengeluaran.approve', $expense2))
            ->assertRedirect(route('kepala-sekolah.persetujuan.pengeluaran.show', $expense2));

        $expense1->refresh();
        $expense2->refresh();

        $this->assertSame('approved', $expense1->status);
        $this->assertSame($kepsek->id, $expense1->approved_by);
        $this->assertNotNull($expense1->approved_at);
        $this->assertSame("NOTA/PB/{$year}/001", $expense1->receipt_number);
        $this->assertSame("NOTA/PB/{$year}/002", $expense2->receipt_number);

        $this->assertSame('disbursed', $donationRequest->fresh()->status);

        $balanceService = app(FundBalanceService::class);
        $this->assertSame(200000, $balanceService->getAvailableBalance($fund->id));

        Notification::assertSentTo($guruPj, ExpenseDecidedNotification::class);
    }

    public function test_approve_rejects_when_balance_becomes_insufficient(): void
    {
        Notification::fake();

        $fund = $this->createVerifiedFundWithBalance('INF', 'Infak Masjid', 300000);
        $guruPj = User::factory()->guruPj()->create(['must_change_password' => false]);
        $kepsek = User::factory()->kepalaSekolah()->create(['must_change_password' => false]);

        $expense1 = $this->createPendingExpense($fund, $guruPj, 200000, ['title' => 'Pengeluaran 1']);
        $expense2 = $this->createPendingExpense($fund, $guruPj, 200000, ['title' => 'Pengeluaran 2']);

        $this->actingAs($kepsek)
            ->post(route('kepala-sekolah.persetujuan.pengeluaran.approve', $expense1))
            ->assertRedirect();

        $this->actingAs($kepsek)
            ->post(route('kepala-sekolah.persetujuan.pengeluaran.approve', $expense2))
            ->assertSessionHasErrors('balance');

        $expense2->refresh();
        $this->assertSame('pending_approval', $expense2->status);
        $this->assertNull($expense2->receipt_number);
    }

    public function test_reject_expense_requires_note_and_notifies_creator(): void
    {
        Notification::fake();

        $fund = $this->createVerifiedFundWithBalance('INF', 'Infak Masjid', 400000);
        $guruPj = User::factory()->guruPj()->create(['must_change_password' => false]);
        $kepsek = User::factory()->kepalaSekolah()->create(['must_change_password' => false]);
        $expense = $this->createPendingExpense($fund, $guruPj, 150000);

        $this->actingAs($kepsek)
            ->post(route('kepala-sekolah.persetujuan.pengeluaran.reject', $expense), [
                'rejection_note' => 'No',
            ])
            ->assertSessionHasErrors('rejection_note');

        $this->actingAs($kepsek)
            ->post(route('kepala-sekolah.persetujuan.pengeluaran.reject', $expense), [
                'rejection_note' => 'Lampiran nota belum mencantumkan tanggal transaksi.',
            ])
            ->assertRedirect(route('kepala-sekolah.persetujuan.pengeluaran.show', $expense));

        $expense->refresh();
        $this->assertSame('rejected', $expense->status);
        $this->assertSame($kepsek->id, $expense->approved_by);
        $this->assertNull($expense->approved_at);
        $this->assertNull($expense->receipt_number);
        $this->assertSame('Lampiran nota belum mencantumkan tanggal transaksi.', $expense->rejection_note);

        $this->assertSame(400000, app(FundBalanceService::class)->getAvailableBalance($fund->id));
        Notification::assertSentTo($guruPj, ExpenseDecidedNotification::class);
    }

    public function test_non_pending_approval_expenses_cannot_be_approved_or_rejected(): void
    {
        $fund = $this->createVerifiedFundWithBalance('INF', 'Infak Masjid', 500000);
        $guruPj = User::factory()->guruPj()->create(['must_change_password' => false]);
        $kepsek = User::factory()->kepalaSekolah()->create(['must_change_password' => false]);

        foreach (['draft', 'approved', 'rejected', 'cancelled'] as $status) {
            $expense = $this->createPendingExpense($fund, $guruPj, 100000, [
                'status' => $status,
                'receipt_number' => $status === 'approved' ? 'NOTA/PB/2026/099' : null,
            ]);

            $this->actingAs($kepsek)
                ->post(route('kepala-sekolah.persetujuan.pengeluaran.approve', $expense))
                ->assertSessionHasErrors('status');

            $this->actingAs($kepsek)
                ->post(route('kepala-sekolah.persetujuan.pengeluaran.reject', $expense), [
                    'rejection_note' => 'Alasan penolakan valid.',
                ])
                ->assertSessionHasErrors('status');

            $this->assertSame($status, $expense->fresh()->status);
        }
    }
}
